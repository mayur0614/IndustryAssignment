<?php
/**
 * includes/functions.php
 * Shared helper functions used across the application.
 */

/**
 * Sanitize user input to prevent XSS.
 */
function sanitize(string $data): string {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a given URL.
 */
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

/**
 * Check if a student is logged in; redirect to login if not.
 */
function requireStudent(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['student_id'])) {
        redirect('../student/login.php');
    }
}

/**
 * Check if a recruiter is logged in; redirect to login if not.
 */
function requireRecruiter(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['recruiter_id'])) {
        redirect('../recruiter/login.php');
    }
}

/**
 * Handle resume file upload.
 * Returns the relative path on success, or throws Exception on failure.
 */
function uploadResume(array $file): string {
    $allowedTypes = ['application/pdf', 'application/msword',
                     'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $maxSize = 5 * 1024 * 1024; // 5 MB

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('File upload error. Please try again.');
    }
    if ($file['size'] > $maxSize) {
        throw new Exception('File too large. Maximum size is 5 MB.');
    }

    // Validate MIME type using finfo (more reliable than $_FILES['type'])
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedTypes)) {
        throw new Exception('Invalid file type. Only PDF and Word documents are allowed.');
    }

    // Build safe filename: timestamp + random + sanitized original name
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $safeName = time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);

    // Upload directory (relative to project root, writable by PHP)
    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $destPath = $uploadDir . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new Exception('Could not save file. Check folder permissions.');
    }

    return 'uploads/' . $safeName;
}

/**
 * Export all applications as a JSON string.
 */
function exportJSON(mysqli $conn): string {
    $sql  = "SELECT a.id, s.name AS student_name, s.email, s.phone,
                    a.company_name, a.role, a.skills, a.experience,
                    a.status, a.applied_at
             FROM applications a
             JOIN students s ON s.id = a.student_id
             ORDER BY a.applied_at DESC";
    $res  = $conn->query($sql);
    $data = [];
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
    return json_encode(['applications' => $data], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

/**
 * Export all applications as an XML string.
 */
function exportXML(mysqli $conn): string {
    $sql = "SELECT a.id, s.name AS student_name, s.email, s.phone,
                   a.company_name, a.role, a.skills, a.experience,
                   a.status, a.applied_at
            FROM applications a
            JOIN students s ON s.id = a.student_id
            ORDER BY a.applied_at DESC";
    $res = $conn->query($sql);

    $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><applications/>');
    while ($row = $res->fetch_assoc()) {
        $app = $xml->addChild('application');
        foreach ($row as $key => $value) {
            $app->addChild($key, htmlspecialchars((string)$value));
        }
    }
    return $xml->asXML();
}

/**
 * Import applications from a JSON string.
 * Returns [success_count, error_count].
 */
function importJSON(mysqli $conn, string $jsonStr): array {
    $data = json_decode($jsonStr, true);
    if (!isset($data['applications'])) {
        throw new Exception('Invalid JSON format. Expected {"applications": [...]}');
    }

    $success = 0;
    $errors  = 0;

    $stmt = $conn->prepare(
        "INSERT IGNORE INTO applications
         (student_id, company_name, role, resume_path, skills, experience, status, applied_at)
         SELECT s.id, ?, ?, 'uploads/imported.pdf', ?, ?, ?, ?
         FROM students s WHERE s.email = ? LIMIT 1"
    );

    foreach ($data['applications'] as $app) {
        try {
            $company    = sanitize($app['company_name'] ?? '');
            $role       = sanitize($app['role']         ?? '');
            $skills     = sanitize($app['skills']       ?? '');
            $experience = sanitize($app['experience']   ?? '');
            $status     = in_array($app['status'] ?? '', ['Pending','Selected','Rejected'])
                          ? $app['status'] : 'Pending';
            $appliedAt  = sanitize($app['applied_at']   ?? date('Y-m-d H:i:s'));
            $email      = sanitize($app['email']        ?? '');

            if (!$company || !$role || !$email) {
                $errors++;
                continue;
            }

            $stmt->bind_param('sssssss',
                $company, $role, $skills, $experience, $status, $appliedAt, $email);
            $stmt->execute();
            if ($stmt->affected_rows > 0) $success++;
            else $errors++;
        } catch (Exception $e) {
            $errors++;
        }
    }
    $stmt->close();
    return [$success, $errors];
}

/**
 * Import applications from an XML string.
 */
function importXML(mysqli $conn, string $xmlStr): array {
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($xmlStr);
    if ($xml === false) {
        throw new Exception('Invalid XML file.');
    }

    $success = 0;
    $errors  = 0;

    $stmt = $conn->prepare(
        "INSERT IGNORE INTO applications
         (student_id, company_name, role, resume_path, skills, experience, status, applied_at)
         SELECT s.id, ?, ?, 'uploads/imported.pdf', ?, ?, ?, ?
         FROM students s WHERE s.email = ? LIMIT 1"
    );

    foreach ($xml->application as $app) {
        try {
            $company    = sanitize((string)($app->company_name ?? ''));
            $role       = sanitize((string)($app->role         ?? ''));
            $skills     = sanitize((string)($app->skills       ?? ''));
            $experience = sanitize((string)($app->experience   ?? ''));
            $status     = in_array((string)($app->status ?? ''), ['Pending','Selected','Rejected'])
                          ? (string)$app->status : 'Pending';
            $appliedAt  = sanitize((string)($app->applied_at   ?? date('Y-m-d H:i:s')));
            $email      = sanitize((string)($app->email        ?? ''));

            if (!$company || !$role || !$email) { $errors++; continue; }

            $stmt->bind_param('sssssss',
                $company, $role, $skills, $experience, $status, $appliedAt, $email);
            $stmt->execute();
            if ($stmt->affected_rows > 0) $success++;
            else $errors++;
        } catch (Exception $e) {
            $errors++;
        }
    }
    $stmt->close();
    return [$success, $errors];
}

/**
 * Check if an admin is logged in.
 */
function requireAdmin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['admin_id'])) {
        redirect('../admin/login.php');
    }
}

/**
 * Create a notification for a user.
 */
function createNotification(mysqli $conn, int $userId, string $userType, string $message, string $link = ''): void {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, user_type, message, link) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('isss', $userId, $userType, $message, $link);
    $stmt->execute();
    $stmt->close();
}

/**
 * Log an activity.
 */
function logActivity(mysqli $conn, int $actorId, string $actorType, string $action, string $details = ''): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $conn->prepare("INSERT INTO activity_log (actor_id, actor_type, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('issss', $actorId, $actorType, $action, $details, $ip);
    $stmt->execute();
    $stmt->close();
}

/**
 * Get unread notification count for a user.
 */
function getUnreadCount(mysqli $conn, int $userId, string $userType): int {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = ? AND is_read = 0");
    $stmt->bind_param('is', $userId, $userType);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return (int)$count;
}

/**
 * Handle avatar/photo upload.
 */
function uploadPhoto(array $file): string {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 2 * 1024 * 1024;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new Exception('Upload error.');
    if ($file['size'] > $maxSize) throw new Exception('Image too large. Max 2MB.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedTypes)) throw new Exception('Invalid image type. JPG/PNG/GIF/WEBP only.');
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $safeName = 'avatar_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
    $uploadDir = __DIR__ . '/../uploads/avatars/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $destPath = $uploadDir . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) throw new Exception('Could not save image.');
    return 'uploads/avatars/' . $safeName;
}

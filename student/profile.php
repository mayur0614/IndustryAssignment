<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireStudent();

// ✅ Validate session
if (empty($_SESSION['student_id'])) {
    header("Location: ../login.php");
    exit;
}

$studentId = $_SESSION['student_id'];
$success = $error = '';

// ✅ Fetch student data safely
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param('i', $studentId);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

// ✅ Handle missing student
if (!$student) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ================= PROFILE UPDATE =================
    if ($action === 'update_profile') {
        $name       = sanitize($_POST['name'] ?? '');
        $phone      = sanitize($_POST['phone'] ?? '');
        $skills     = sanitize($_POST['skills'] ?? '');
        $bio        = sanitize($_POST['bio'] ?? '');
        $college    = sanitize($_POST['college'] ?? '');
        $graduation = (int)($_POST['graduation'] ?? 0);

        if (!$name || !$phone || !$skills) {
            $error = 'Name, phone and skills are required.';
        } else {
            $photoPath = $student['photo'] ?? '';

            // Handle photo upload
            if (!empty($_FILES['photo']['name'])) {
                try {
                    $photoPath = uploadPhoto($_FILES['photo']);
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }

            if (!$error) {
                $stmt = $conn->prepare("
                    UPDATE students 
                    SET name=?, phone=?, skills=?, bio=?, college=?, graduation=?, photo=? 
                    WHERE id=?
                ");

                $stmt->bind_param(
                    'sssssssi',
                    $name,
                    $phone,
                    $skills,
                    $bio,
                    $college,
                    $graduation,
                    $photoPath,
                    $studentId
                );

                if ($stmt->execute()) {
                    $success = 'Profile updated successfully!';
                    
                    // Update local data (no reload needed)
                    $student['name'] = $name;
                    $student['phone'] = $phone;
                    $student['skills'] = $skills;
                    $student['bio'] = $bio;
                    $student['college'] = $college;
                    $student['graduation'] = $graduation;
                    $student['photo'] = $photoPath;

                    $_SESSION['student_name'] = $name;

                    logActivity($conn, $studentId, 'student', 'Updated profile');
                } else {
                    $error = 'Database update failed.';
                }

                $stmt->close();
            }
        }
    }

    // ================= PASSWORD CHANGE =================
    elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $student['password'] ?? '')) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("UPDATE students SET password=? WHERE id=?");
            $stmt->bind_param('si', $hash, $studentId);

            if ($stmt->execute()) {
                $success = 'Password changed successfully!';
                logActivity($conn, $studentId, 'student', 'Changed password');
            } else {
                $error = 'Password update failed.';
            }

            $stmt->close();
        }
    }
}

// ================= PROFILE COMPLETENESS =================
$fields = [
    $student['name'] ?? '',
    $student['phone'] ?? '',
    $student['skills'] ?? '',
    $student['bio'] ?? '',
    $student['college'] ?? '',
    $student['graduation'] ?? '',
    $student['photo'] ?? ''
];

$filled = count(array_filter($fields, fn($f) => !empty($f)));
$completeness = round(($filled / count($fields)) * 100);

// Notifications
$unread = getUnreadCount($conn, $studentId, 'student');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="../index.php">🎓 InternHub <span class="dot"></span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto gap-1 align-items-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">📊 Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="listings.php">🔍 Browse Internships</a></li>
                <li class="nav-item"><a class="nav-link active" href="profile.php">👤 Profile</a></li>
                <li class="nav-item">
                    <a class="nav-link position-relative" href="notifications.php">
                        🔔 <span class="badge bg-danger" <?= $unread ? '' : 'style="display:none"' ?>><?= $unread ?></span>
                    </a>
                </li>
                <li class="nav-item"><a class="nav-link logout-link" href="logout.php">🚪 Logout</a></li>
                <li class="nav-item">
                    <button class="btn btn-sm btn-outline-secondary ms-2" id="themeToggle" onclick="toggleTheme()">🌙</button>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="me-2">✅</i><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="me-2">❌</i><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Profile Card -->
        <div class="col-md-4">
            <div class="card shadow-sm text-center p-4">
                <?php $avatar = $student['photo'] ? '../' . $student['photo'] : 'https://ui-avatars.com/api/?name=' . urlencode($student['name']) . '&background=6c63ff&color=fff&size=120'; ?>
                <img src="<?= $avatar ?>" class="rounded-circle mb-3" width="120" height="120" style="object-fit:cover;border:4px solid var(--primary);" alt="Avatar">
                <h5 class="fw-bold mb-1"><?= htmlspecialchars($student['name']) ?></h5>
                <p class="text-muted small mb-2"><?= htmlspecialchars($student['email']) ?></p>
                <?php if ($student['college']): ?><p class="text-muted small">🏫 <?= htmlspecialchars($student['college']) ?></p><?php endif; ?>
                <div class="mt-3">
                    <p class="small fw-semibold mb-1">Profile Completeness</p>
                    <div class="progress" style="height:10px;">
                        <div class="progress-bar bg-success" style="width:<?= $completeness ?>%"></div>
                    </div>
                    <small class="text-muted"><?= $completeness ?>% complete</small>
                </div>
            </div>
        </div>

        <!-- Edit Forms -->
        <div class="col-md-8">
            <!-- Profile Edit -->
            <div class="card shadow-sm mb-4">
                <div class="card-header fw-semibold">✏️ Edit Profile</div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($student['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone *</label>
                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($student['phone']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">College</label>
                                <input type="text" name="college" class="form-control" value="<?= htmlspecialchars($student['college'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Graduation Year</label>
                                <input type="number" name="graduation" class="form-control" min="2020" max="2030" value="<?= $student['graduation'] ?? '' ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Skills *</label>
                                <input type="text" name="skills" class="form-control" value="<?= htmlspecialchars($student['skills']) ?>" placeholder="PHP, MySQL, JavaScript" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Bio</label>
                                <textarea name="bio" class="form-control" rows="3" placeholder="Tell recruiters about yourself..."><?= htmlspecialchars($student['bio'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Profile Photo</label>
                                <input type="file" name="photo" class="form-control" accept="image/*" id="photoInput">
                                <small class="text-muted">Max 2MB. JPG/PNG/GIF/WEBP</small>
                                <div id="photoPreview" class="mt-2" style="display:none;">
                                    <img id="previewImg" src="" class="rounded" style="max-height:80px;">
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">💾 Save Profile</button>
                    </form>
                </div>
            </div>

            <!-- Password Change -->
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">🔐 Change Password</div>
                <div class="card-body">
                    <form method="POST" id="pwForm">
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <div class="input-group">
                                <input type="password" name="current_password" class="form-control" id="currentPw" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePw('currentPw')">👁️</button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <div class="input-group">
                                <input type="password" name="new_password" class="form-control" id="newPw" minlength="6" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePw('newPw')">👁️</button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" id="confirmPw" required>
                            <div id="pwMismatch" class="text-danger small mt-1" style="display:none">Passwords do not match.</div>
                        </div>
                        <button type="submit" class="btn btn-warning">🔑 Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
<script>
// Photo preview
document.getElementById('photoInput').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        document.getElementById('photoPreview').style.display = 'block';
        document.getElementById('previewImg').src = URL.createObjectURL(file);
    }
});
// Password match check
document.getElementById('confirmPw').addEventListener('input', function() {
    const match = this.value === document.getElementById('newPw').value;
    document.getElementById('pwMismatch').style.display = match ? 'none' : 'block';
});
function togglePw(id) {
    const el = document.getElementById(id);
    el.type = el.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>

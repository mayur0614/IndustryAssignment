<?php
/**
 * recruiter/application_detail.php — Module 4: Application Detail View
 * Full detail, recruiter notes, interview date picker
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireRecruiter();

$recruiterId = $_SESSION['recruiter_id'];
$appId = (int)($_GET['id'] ?? 0);
$success = $error = '';

// Fetch application
$stmt = $conn->prepare("SELECT a.*, s.name, s.email, s.phone, s.skills AS s_skills, s.college, s.bio FROM applications a JOIN students s ON s.id = a.student_id WHERE a.id = ?");
$stmt->bind_param('i', $appId);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$app) { header('Location: dashboard.php'); exit; }

// Handle notes/interview save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notes    = sanitize($_POST['notes'] ?? '');
    $intDate  = $_POST['interview_date'] ?? null;
    $status   = in_array($_POST['status'] ?? '', ['Pending','Selected','Rejected']) ? $_POST['status'] : $app['status'];

    // Upsert recruiter note
    $stmt = $conn->prepare("INSERT INTO recruiter_notes (application_id, recruiter_id, notes, interview_date) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE notes=VALUES(notes), interview_date=VALUES(interview_date)");
    $stmt->bind_param('iiss', $appId, $recruiterId, $notes, $intDate);
    $stmt->execute();
    $stmt->close();

    // Update status
    $upd = $conn->prepare("UPDATE applications SET status=? WHERE id=?");
    $upd->bind_param('si', $status, $appId);
    $upd->execute();
    $upd->close();

    // Notify student
    if ($status !== $app['status']) {
        createNotification($conn, $app['student_id'], 'student',
            "Your application for {$app['role']} at {$app['company_name']} has been updated to: $status",
            'dashboard.php');
        logActivity($conn, $recruiterId, 'recruiter', "Updated application #{$appId} status to $status");
    }
    $success = 'Application updated.';
    $app['status'] = $status;
}

// Fetch existing note
$noteStmt = $conn->prepare("SELECT * FROM recruiter_notes WHERE application_id = ? AND recruiter_id = ?");
$noteStmt->bind_param('ii', $appId, $recruiterId);
$noteStmt->execute();
$note = $noteStmt->get_result()->fetch_assoc();
$noteStmt->close();

$unread = getUnreadCount($conn, $recruiterId, 'recruiter');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Detail — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
    @media print { nav, .no-print { display:none; } body { margin:0; } }
    .detail-label { font-size:0.75rem; text-transform:uppercase; color: #888; font-weight:600; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg no-print">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="../index.php">🎓 InternHub <span class="dot"></span></a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto gap-1">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">← Back to Dashboard</a></li>
                <li class="nav-item"><button class="btn btn-sm btn-outline-secondary" onclick="window.print()">🖨️ Print</button></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">
    <?php if ($success): ?><div class="alert alert-success no-print">✅ <?= $success ?></div><?php endif; ?>

    <div class="row g-4">
        <!-- Student Info -->
        <div class="col-md-4">
            <div class="card shadow-sm p-4 text-center">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($app['name']) ?>&background=6c63ff&color=fff&size=80" class="rounded-circle mb-3 mx-auto" width="80">
                <h5 class="fw-bold"><?= htmlspecialchars($app['name']) ?></h5>
                <p class="text-muted small mb-1">📧 <?= htmlspecialchars($app['email']) ?></p>
                <p class="text-muted small mb-1">📱 <?= htmlspecialchars($app['phone']) ?></p>
                <?php if ($app['college']): ?><p class="text-muted small">🏫 <?= htmlspecialchars($app['college']) ?></p><?php endif; ?>
                <?php if ($app['bio']): ?><p class="text-muted small mt-2 fst-italic">"<?= htmlspecialchars($app['bio']) ?>"</p><?php endif; ?>
                <hr>
                <p class="detail-label">Student Skills</p>
                <p class="small"><?= htmlspecialchars($app['s_skills']) ?></p>
            </div>
        </div>

        <!-- Application Info -->
        <div class="col-md-8">
            <div class="card shadow-sm p-4 mb-4">
                <h5 class="fw-bold mb-3">📋 Application Details</h5>
                <div class="row g-3">
                    <div class="col-6">
                        <p class="detail-label">Company</p>
                        <p class="fw-semibold"><?= htmlspecialchars($app['company_name']) ?></p>
                    </div>
                    <div class="col-6">
                        <p class="detail-label">Role</p>
                        <p class="fw-semibold"><?= htmlspecialchars($app['role']) ?></p>
                    </div>
                    <div class="col-6">
                        <p class="detail-label">Applied Skills</p>
                        <p><?= htmlspecialchars($app['skills']) ?></p>
                    </div>
                    <div class="col-6">
                        <p class="detail-label">Applied On</p>
                        <p><?= date('d M Y, h:i A', strtotime($app['applied_at'])) ?></p>
                    </div>
                    <div class="col-12">
                        <p class="detail-label">Experience / Note</p>
                        <p><?= nl2br(htmlspecialchars($app['experience'])) ?></p>
                    </div>
                    <div class="col-12">
                        <p class="detail-label">Resume</p>
                        <a href="../<?= htmlspecialchars($app['resume_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">📄 View Resume</a>
                    </div>
                </div>
            </div>

            <!-- Recruiter Panel -->
            <div class="card shadow-sm p-4 no-print">
                <h5 class="fw-bold mb-3">🗒️ Recruiter Notes & Decision</h5>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Application Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['Pending','Selected','Rejected'] as $s): ?>
                                <option value="<?= $s ?>" <?= $app['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">📅 Interview Date & Time</label>
                            <input type="datetime-local" name="interview_date" class="form-control" value="<?= $note['interview_date'] ? date('Y-m-d\TH:i', strtotime($note['interview_date'])) : '' ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Private Notes</label>
                            <textarea name="notes" class="form-control" rows="4" placeholder="Internal notes about this applicant..."><?= htmlspecialchars($note['notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3">💾 Save Decision</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html>

<?php
/**
 * student/notifications.php — Notification Center
 * Module 3: In-app notifications
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireStudent();

$studentId = $_SESSION['student_id'];

// Mark all as read
$conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $studentId AND user_type = 'student'");

// Fetch notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = 'student' ORDER BY created_at DESC LIMIT 50");
$stmt->bind_param('i', $studentId);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="../index.php">🎓 InternHub <span class="dot"></span></a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto gap-1">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">📊 Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="notifications.php">🔔 Notifications</a></li>
                <li class="nav-item"><a class="nav-link logout-link" href="logout.php">🚪 Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
<div class="container py-4" style="max-width:700px">
    <h4 class="fw-bold mb-4">🔔 Notifications</h4>
    <?php if (empty($notifications)): ?>
        <div class="text-center py-5 text-muted">
            <div style="font-size:3rem">🔔</div>
            <p class="mt-2">No notifications yet.</p>
        </div>
    <?php else: ?>
    <div class="list-group shadow-sm">
        <?php foreach ($notifications as $n): ?>
        <div class="list-group-item list-group-item-action d-flex justify-content-between align-items-start <?= !$n['is_read'] ? 'list-group-item-light fw-semibold' : '' ?>">
            <div>
                <p class="mb-1"><?= htmlspecialchars($n['message']) ?></p>
                <?php if ($n['link']): ?>
                    <a href="<?= htmlspecialchars($n['link']) ?>" class="small text-primary">View →</a>
                <?php endif; ?>
            </div>
            <small class="text-muted text-nowrap ms-3"><?= date('d M, h:i A', strtotime($n['created_at'])) ?></small>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html>

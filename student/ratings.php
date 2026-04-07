<?php
/**
 * student/ratings.php — Module 11: Feedback & Rating System
 * Chaudhary Mayur (11)
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireStudent();
$studentId = $_SESSION['student_id'];

// Fetch selected applications (can rate company)
$apps = $conn->prepare("SELECT DISTINCT company_name FROM applications WHERE student_id = ? AND status = 'Selected'");
$apps->bind_param('i', $studentId);
$apps->execute();
$selectedApps = $apps->get_result()->fetch_all(MYSQLI_ASSOC);
$apps->close();

// Fetch existing ratings by this student
$myRatings = $conn->prepare("SELECT * FROM ratings WHERE rater_id = ? AND rater_type = 'student'");
$myRatings->bind_param('i', $studentId);
$myRatings->execute();
$existingRatings = array_column($myRatings->get_result()->fetch_all(MYSQLI_ASSOC), null, 'company_name');
$myRatings->close();

// Company avg ratings
$avgRatings = $conn->query("SELECT company_name, AVG(rating) AS avg, COUNT(*) AS cnt FROM ratings WHERE target_type='company' GROUP BY company_name ORDER BY avg DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company = sanitize($_POST['company_name'] ?? '');
    $rating  = (int)($_POST['rating'] ?? 0);
    $review  = sanitize($_POST['review'] ?? '');
    if (!$company || $rating < 1 || $rating > 5) { $error = 'Invalid data.'; }
    else {
        $stmt = $conn->prepare("INSERT INTO ratings (rater_id, rater_type, target_id, target_type, company_name, rating, review) VALUES (?,?,0,'company',?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), review=VALUES(review)");
        $stmt->bind_param('issis', $studentId, 'student', $company, $rating, $review);
        $stmt->execute();
        $stmt->close();
        $success = "Rating submitted for $company!";
        logActivity($conn, $studentId, 'student', "Rated company: $company ($rating stars)");
    }
}
$unread = getUnreadCount($conn, $studentId, 'student');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rate Companies — InternHub</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../css/style.css">
<style>
.star-group { direction: rtl; display: inline-flex; }
.star-group input { display:none; }
.star-group label { font-size: 2rem; color: #ccc; cursor: pointer; padding: 0 3px; }
.star-group input:checked ~ label,
.star-group label:hover ~ label,
.star-group label:hover { color: #f59e0b; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="../index.php">🎓 InternHub <span class="dot"></span></a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto gap-1 align-items-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">📊 Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="ratings.php">⭐ Ratings</a></li>
                <li class="nav-item"><a class="nav-link" href="notifications.php">🔔 <?php if ($unread): ?><span class="badge bg-danger"><?= $unread ?></span><?php endif; ?></a></li>
                <li class="nav-item"><a class="nav-link logout-link" href="logout.php">🚪 Logout</a></li>
                <li class="nav-item"><button class="btn btn-sm btn-outline-secondary ms-2" onclick="toggleTheme()">🌙</button></li>
            </ul>
        </div>
    </div>
</nav>
<div class="container py-4">
    <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>
    <div class="row g-4">
        <!-- Rate a company -->
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">⭐ Rate a Company</div>
                <div class="card-body">
                    <?php if (empty($selectedApps)): ?>
                    <p class="text-muted">You can rate companies once you are Selected for their internship.</p>
                    <?php else: ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Company</label>
                            <select name="company_name" class="form-select" required>
                                <option value="">-- Select Company --</option>
                                <?php foreach ($selectedApps as $a): ?>
                                <option value="<?= htmlspecialchars($a['company_name']) ?>"><?= htmlspecialchars($a['company_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Your Rating</label><br>
                            <div class="star-group">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="rating" id="s<?= $i ?>" value="<?= $i ?>">
                                <label for="s<?= $i ?>">★</label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Review (optional)</label>
                            <textarea name="review" class="form-control" rows="3" placeholder="Share your experience..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">⭐ Submit Rating</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- Company ratings leaderboard -->
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">🏆 Company Ratings</div>
                <div class="card-body p-0">
                    <?php if (empty($avgRatings)): ?>
                    <p class="text-muted p-3">No ratings yet.</p>
                    <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($avgRatings as $r): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= htmlspecialchars($r['company_name']) ?></strong>
                                <small class="text-muted ms-2">(<?= $r['cnt'] ?> review<?= $r['cnt'] > 1 ? 's' : '' ?>)</small>
                            </div>
                            <span class="text-warning fw-bold">
                                <?= str_repeat('★', round($r['avg'])) ?><?= str_repeat('☆', 5 - round($r['avg'])) ?>
                                <small class="text-muted"> <?= number_format($r['avg'],1) ?></small>
                            </span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body></html>

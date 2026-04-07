<?php
/**
 * student/listings.php — Browse & Apply to Internship Listings
 * Module 2: Internship Listings Board
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireStudent();

$studentId = $_SESSION['student_id'];
$success = $error = '';

// Handle application from listing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_listing') {
    $listingId   = (int)($_POST['listing_id'] ?? 0);
    $skills      = sanitize($_POST['skills'] ?? '');
    $experience  = sanitize($_POST['experience'] ?? '');

    if (!$listingId || !$skills || !$experience) {
        $error = 'All fields are required.';
    } elseif (empty($_FILES['resume']['name'])) {
        $error = 'Please upload your resume.';
    } else {
        // Get listing details
        $ls = $conn->prepare("SELECT title, company FROM internship_listings WHERE id = ?");
        $ls->bind_param('i', $listingId);
        $ls->execute();
        $listing = $ls->get_result()->fetch_assoc();
        $ls->close();

        if (!$listing) {
            $error = 'Internship not found.';
        } else {
            try {
                $resumePath = uploadResume($_FILES['resume']);
                $stmt = $conn->prepare("INSERT INTO applications (student_id, listing_id, company_name, role, resume_path, skills, experience) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('iisssss', $studentId, $listingId, $listing['company'], $listing['title'], $resumePath, $skills, $experience);
                $stmt->execute();
                $stmt->close();

                // Get recruiter for this listing
                $rq = $conn->prepare("SELECT recruiter_id FROM internship_listings WHERE id = ?");
                $rq->bind_param('i', $listingId);
                $rq->execute();
                $rData = $rq->get_result()->fetch_assoc();
                $rq->close();

                // Notify recruiter
                if ($rData) {
                    createNotification($conn, $rData['recruiter_id'], 'recruiter',
                        "New application received for {$listing['title']} at {$listing['company']}",
                        '../recruiter/dashboard.php');
                }
                logActivity($conn, $studentId, 'student', "Applied to {$listing['title']} at {$listing['company']}");
                $success = "Applied to <strong>{$listing['title']}</strong> at <strong>{$listing['company']}</strong> successfully!";
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
    }
}

// Fetch listings with search/filter
$search   = sanitize($_GET['q'] ?? '');
$location = sanitize($_GET['location'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 9;
$offset   = ($page - 1) * $perPage;

$where = "WHERE il.is_active = 1 AND il.deadline >= CURDATE()";
$params = [];
$types  = '';
if ($search) {
    $where .= " AND (il.title LIKE ? OR il.company LIKE ? OR il.skills_req LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like]);
    $types .= 'sss';
}
if ($location) {
    $where .= " AND il.location LIKE ?";
    $params[] = "%$location%";
    $types .= 's';
}

// Count total
$countSql = "SELECT COUNT(*) FROM internship_listings il $where";
$countStmt = $conn->prepare($countSql);
if ($params) { $countStmt->bind_param($types, ...$params); }
$countStmt->execute();
$countStmt->bind_result($totalListings);
$countStmt->fetch();
$countStmt->close();
$totalPages = ceil($totalListings / $perPage);

$sql = "SELECT il.*, r.name AS recruiter_name,
        (SELECT AVG(rating) FROM ratings WHERE company_name = il.company AND target_type='company') AS avg_rating
        FROM internship_listings il
        JOIN recruiters r ON r.id = il.recruiter_id
        $where ORDER BY il.created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$params[] = $perPage; $params[] = $offset; $types .= 'ii';
$stmt->bind_param($types, ...$params);
$stmt->execute();
$listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get applied listing IDs
$applied = $conn->prepare("SELECT listing_id FROM applications WHERE student_id = ? AND listing_id IS NOT NULL");
$applied->bind_param('i', $studentId);
$applied->execute();
$appliedIds = array_column($applied->get_result()->fetch_all(MYSQLI_ASSOC), 'listing_id');
$applied->close();

$unread = getUnreadCount($conn, $studentId, 'student');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Internships — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .listing-card { transition: transform 0.2s, box-shadow 0.2s; }
    .listing-card:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
    .skill-badge { font-size:0.75rem; background: var(--primary-light); color: var(--primary); padding:3px 10px; border-radius:20px; display:inline-block; margin:2px; }
    .stars { color: #f59e0b; }
    </style>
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
                <li class="nav-item"><a class="nav-link active" href="listings.php">🔍 Browse</a></li>
                <li class="nav-item"><a class="nav-link" href="profile.php">👤 Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="resume_builder.php">📄 Resume Builder</a></li>
                <li class="nav-item">
                    <a class="nav-link position-relative" href="notifications.php">
                        🔔 <?php if ($unread): ?><span class="badge bg-danger"><?= $unread ?></span><?php endif; ?>
                    </a>
                </li>
                <li class="nav-item"><a class="nav-link logout-link" href="logout.php">🚪 Logout</a></li>
                <li class="nav-item"><button class="btn btn-sm btn-outline-secondary ms-2" onclick="toggleTheme()">🌙</button></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">
    <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">🔍 Browse Internships</h4>
        <span class="badge bg-primary fs-6"><?= $totalListings ?> listings</span>
    </div>

    <!-- Search/Filter -->
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6">
            <input type="text" name="q" class="form-control" placeholder="🔍 Search by title, company, skills..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-4">
            <input type="text" name="location" class="form-control" placeholder="📍 Location (e.g. Remote, Mumbai)" value="<?= htmlspecialchars($location) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Search</button>
        </div>
    </form>

    <?php if (empty($listings)): ?>
        <div class="text-center py-5">
            <div style="font-size:3rem">🔍</div>
            <p class="text-muted mt-2">No internships found. Try different keywords.</p>
        </div>
    <?php else: ?>
    <div class="row g-4">
        <?php foreach ($listings as $l): $alreadyApplied = in_array($l['id'], $appliedIds); ?>
        <div class="col-md-4">
            <div class="card listing-card h-100 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($l['title']) ?></h6>
                        <?php if ($l['avg_rating']): ?>
                        <span class="stars small">★ <?= number_format($l['avg_rating'],1) ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="text-primary fw-semibold mb-1">🏢 <?= htmlspecialchars($l['company']) ?></p>
                    <p class="text-muted small mb-2">
                        📍 <?= htmlspecialchars($l['location']) ?> &nbsp;|&nbsp;
                        ⏱️ <?= htmlspecialchars($l['duration']) ?> &nbsp;|&nbsp;
                        💰 ₹<?= htmlspecialchars($l['stipend']) ?>
                    </p>
                    <p class="small text-muted mb-2"><?= nl2br(htmlspecialchars(substr($l['description'], 0, 120))) ?>...</p>
                    <div class="mb-3">
                        <?php foreach (explode(',', $l['skills_req']) as $sk): ?>
                            <span class="skill-badge"><?= htmlspecialchars(trim($sk)) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <p class="small text-danger mb-3">⏰ Deadline: <?= date('d M Y', strtotime($l['deadline'])) ?></p>

                    <?php if ($alreadyApplied): ?>
                        <span class="badge bg-success w-100 py-2">✅ Already Applied</span>
                    <?php else: ?>
                        <button class="btn btn-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#applyModal"
                            onclick="setListing(<?= $l['id'] ?>, '<?= addslashes($l['title']) ?>', '<?= addslashes($l['company']) ?>', '<?= addslashes($l['skills_req']) ?>')">
                            📩 Quick Apply
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="?q=<?= urlencode($search) ?>&location=<?= urlencode($location) ?>&page=<?= $i ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Apply Modal -->
<div class="modal fade" id="applyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">📩 Apply for <span id="modalTitle"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="apply_listing">
                    <input type="hidden" name="listing_id" id="modalListingId">
                    <div class="mb-3">
                        <label class="form-label">Company</label>
                        <input type="text" class="form-control" id="modalCompany" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Your Relevant Skills *</label>
                        <input type="text" name="skills" class="form-control" id="modalSkills" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Experience / Cover Note *</label>
                        <textarea name="experience" class="form-control" rows="3" required placeholder="Briefly describe your experience..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Resume (PDF/DOCX) *</label>
                        <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">🚀 Submit Application</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
<script>
function setListing(id, title, company, skills) {
    document.getElementById('modalListingId').value = id;
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalCompany').value = company;
    document.getElementById('modalSkills').value = skills;
}
</script>
</body>
</html>

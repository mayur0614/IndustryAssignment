<?php
/**
 * recruiter/listings.php — Post & Manage Internship Listings
 * Module 2: Recruiter side of Internship Listings Board
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireRecruiter();

$recruiterId = $_SESSION['recruiter_id'];
$success = $error = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $title    = sanitize($_POST['title'] ?? '');
        $company  = sanitize($_POST['company'] ?? '');
        $location = sanitize($_POST['location'] ?? 'Remote');
        $desc     = sanitize($_POST['description'] ?? '');
        $skills   = sanitize($_POST['skills_req'] ?? '');
        $stipend  = sanitize($_POST['stipend'] ?? 'Unpaid');
        $duration = sanitize($_POST['duration'] ?? '3 months');
        $deadline = $_POST['deadline'] ?? '';

        if (!$title || !$company || !$desc || !$skills || !$deadline) {
            $error = 'All fields are required.';
        } else {
            if ($action === 'add') {
                $stmt = $conn->prepare("INSERT INTO internship_listings (recruiter_id, title, company, location, description, skills_req, stipend, duration, deadline) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param('issssssss', $recruiterId, $title, $company, $location, $desc, $skills, $stipend, $duration, $deadline);
                $stmt->execute();
                $stmt->close();
                $success = "Listing '$title' posted!";
                logActivity($conn, $recruiterId, 'recruiter', "Posted listing: $title at $company");
            } else {
                $id = (int)$_POST['id'];
                $stmt = $conn->prepare("UPDATE internship_listings SET title=?, company=?, location=?, description=?, skills_req=?, stipend=?, duration=?, deadline=? WHERE id=? AND recruiter_id=?");
                $stmt->bind_param('ssssssssii', $title, $company, $location, $desc, $skills, $stipend, $duration, $deadline, $id, $recruiterId);
                $stmt->execute();
                $stmt->close();
                $success = 'Listing updated!';
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $conn->query("UPDATE internship_listings SET is_active = NOT is_active WHERE id = $id AND recruiter_id = $recruiterId");
        $success = 'Listing status updated.';
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM internship_listings WHERE id = $id AND recruiter_id = $recruiterId");
        $success = 'Listing deleted.';
    }
}

// Fetch listings
$stmt = $conn->prepare("SELECT il.*, (SELECT COUNT(*) FROM applications WHERE listing_id = il.id) AS app_count FROM internship_listings il WHERE il.recruiter_id = ? ORDER BY il.created_at DESC");
$stmt->bind_param('i', $recruiterId);
$stmt->execute();
$listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$unread = getUnreadCount($conn, $recruiterId, 'recruiter');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Listings — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="../index.php">🎓 InternHub <span class="dot"></span></a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto gap-1 align-items-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">📊 Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="listings.php">📋 Listings</a></li>
                <li class="nav-item"><a class="nav-link" href="analytics.php">📈 Analytics</a></li>
                <li class="nav-item"><a class="nav-link position-relative" href="notifications.php">🔔 <?php if ($unread): ?><span class="badge bg-danger"><?= $unread ?></span><?php endif; ?></a></li>
                <li class="nav-item"><a class="nav-link logout-link" href="logout.php">🚪 Logout</a></li>
                <li class="nav-item"><button class="btn btn-sm btn-outline-secondary ms-2" onclick="toggleTheme()">🌙</button></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">
    <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">📋 Internship Listings</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#listingModal" onclick="resetModal()">+ Post New Listing</button>
    </div>

    <?php if (empty($listings)): ?>
        <div class="text-center py-5 text-muted"><div style="font-size:3rem">📋</div><p>No listings yet. Post your first internship!</p></div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($listings as $l): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-1">
                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($l['title']) ?></h6>
                        <span class="badge <?= $l['is_active'] ? 'bg-success' : 'bg-secondary' ?>"><?= $l['is_active'] ? 'Active' : 'Paused' ?></span>
                    </div>
                    <p class="text-primary mb-1 small">🏢 <?= htmlspecialchars($l['company']) ?> | 📍 <?= htmlspecialchars($l['location']) ?></p>
                    <p class="small text-muted mb-2">💰 ₹<?= htmlspecialchars($l['stipend']) ?> | ⏱️ <?= htmlspecialchars($l['duration']) ?></p>
                    <p class="small text-danger mb-3">⏰ Deadline: <?= date('d M Y', strtotime($l['deadline'])) ?></p>
                    <p class="badge bg-info text-dark">📨 <?= $l['app_count'] ?> Applications</p>
                </div>
                <div class="card-footer d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary flex-fill" onclick="editListing(<?= htmlspecialchars(json_encode($l)) ?>)" data-bs-toggle="modal" data-bs-target="#listingModal">Edit</button>
                    <form method="POST" class="flex-fill">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $l['id'] ?>">
                        <button class="btn btn-sm btn-outline-warning w-100"><?= $l['is_active'] ? 'Pause' : 'Activate' ?></button>
                    </form>
                    <form method="POST" onsubmit="return confirm('Delete this listing?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $l['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">🗑️</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Listing Modal -->
<div class="modal fade" id="listingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">📋 Post New Listing</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="formId" value="">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Job Title *</label><input type="text" name="title" id="f_title" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Company *</label><input type="text" name="company" id="f_company" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Location</label><input type="text" name="location" id="f_location" class="form-control" value="Remote"></div>
                        <div class="col-md-6"><label class="form-label">Stipend</label><input type="text" name="stipend" id="f_stipend" class="form-control" placeholder="e.g. 10000/month"></div>
                        <div class="col-md-6"><label class="form-label">Duration</label><input type="text" name="duration" id="f_duration" class="form-control" value="3 months"></div>
                        <div class="col-md-6"><label class="form-label">Deadline *</label><input type="date" name="deadline" id="f_deadline" class="form-control" required></div>
                        <div class="col-12"><label class="form-label">Required Skills *</label><input type="text" name="skills_req" id="f_skills" class="form-control" required placeholder="PHP, MySQL, JavaScript"></div>
                        <div class="col-12"><label class="form-label">Description *</label><textarea name="description" id="f_desc" class="form-control" rows="4" required></textarea></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">📤 Save Listing</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
<script>
function resetModal() {
    document.getElementById('formAction').value = 'add';
    document.getElementById('modalTitle').textContent = '📋 Post New Listing';
    ['f_title','f_company','f_location','f_skills','f_desc','f_stipend','f_duration'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
    });
    document.getElementById('f_location').value = 'Remote';
    document.getElementById('f_duration').value = '3 months';
}
function editListing(l) {
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formId').value = l.id;
    document.getElementById('modalTitle').textContent = '✏️ Edit Listing';
    document.getElementById('f_title').value = l.title;
    document.getElementById('f_company').value = l.company;
    document.getElementById('f_location').value = l.location;
    document.getElementById('f_skills').value = l.skills_req;
    document.getElementById('f_desc').value = l.description;
    document.getElementById('f_stipend').value = l.stipend;
    document.getElementById('f_duration').value = l.duration;
    document.getElementById('f_deadline').value = l.deadline;
}
</script>
</body>
</html>

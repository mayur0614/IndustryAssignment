<?php
/**
 * admin/dashboard.php — Module 7: Admin Panel
 * Chaudhari Kamlesh (10)
 * Manage students, recruiters, activity log, site stats
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();

$adminName = $_SESSION['admin_name'];
$success = $error = '';

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete_student') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM students WHERE id = $id");
        $success = 'Student deleted.';
        logActivity($conn, $_SESSION['admin_id'], 'admin', "Deleted student ID $id");
    } elseif ($action === 'delete_recruiter') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM recruiters WHERE id = $id");
        $success = 'Recruiter deleted.';
        logActivity($conn, $_SESSION['admin_id'], 'admin', "Deleted recruiter ID $id");
    } elseif ($action === 'add_recruiter') {
        $name  = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $pw    = $_POST['password'] ?? '';
        $company = sanitize($_POST['company'] ?? '');
        if ($name && $email && $pw) {
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO recruiters (name, email, password, company) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $name, $email, $hash, $company);
            $stmt->execute();
            $stmt->close();
            $success = 'Recruiter account created.';
            logActivity($conn, $_SESSION['admin_id'], 'admin', "Created recruiter: $email");
        } else { $error = 'Name, email and password are required.'; }
    }
}

// Fetch data
$stats = $conn->query("SELECT
    (SELECT COUNT(*) FROM students) AS students,
    (SELECT COUNT(*) FROM recruiters) AS recruiters,
    (SELECT COUNT(*) FROM applications) AS applications,
    (SELECT COUNT(*) FROM internship_listings) AS listings")->fetch_assoc();

$students   = $conn->query("SELECT id, name, email, phone, skills, created_at FROM students ORDER BY created_at DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
$recruiters = $conn->query("SELECT id, name, email, company, created_at FROM recruiters ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$actLog     = $conn->query("SELECT * FROM activity_log ORDER BY created_at DESC LIMIT 25")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg" style="background: linear-gradient(90deg, #1e1e2e, #2d2b55);">
    <div class="container-fluid px-4">
        <a class="navbar-brand text-white" href="../index.php">🛡️ InternHub Admin</a>
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="text-white-50 small">👤 <?= htmlspecialchars($adminName) ?></span>
            <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
            <button class="btn btn-sm btn-outline-light" onclick="toggleTheme()">🌙</button>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">
    <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

    <h4 class="fw-bold mb-4">🛡️ Admin Control Panel</h4>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card stat-card text-center p-3"><div class="stat-number"><?= $stats['students'] ?></div><div class="stat-label">Students</div></div></div>
        <div class="col-6 col-md-3"><div class="card stat-card text-center p-3"><div class="stat-number"><?= $stats['recruiters'] ?></div><div class="stat-label">Recruiters</div></div></div>
        <div class="col-6 col-md-3"><div class="card stat-card text-center p-3"><div class="stat-number"><?= $stats['applications'] ?></div><div class="stat-label">Applications</div></div></div>
        <div class="col-6 col-md-3"><div class="card stat-card text-center p-3"><div class="stat-number"><?= $stats['listings'] ?></div><div class="stat-label">Listings</div></div></div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" id="adminTabs">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#studentsTab">👨‍🎓 Students (<?= $stats['students'] ?>)</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#recruitersTab">🧑‍💼 Recruiters (<?= $stats['recruiters'] ?>)</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#activityTab">📋 Activity Log</button></li>
    </ul>
    <div class="tab-content">
        <!-- Students Tab -->
        <div class="tab-pane fade show active" id="studentsTab">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Skills</th><th>Joined</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $s): ?>
                                <tr>
                                    <td><?= $s['id'] ?></td>
                                    <td><?= htmlspecialchars($s['name']) ?></td>
                                    <td><?= htmlspecialchars($s['email']) ?></td>
                                    <td><?= htmlspecialchars($s['phone']) ?></td>
                                    <td><span class="badge bg-light text-dark"><?= htmlspecialchars(substr($s['skills'],0,40)) ?></span></td>
                                    <td class="small text-muted"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Delete student?')">
                                            <input type="hidden" name="action" value="delete_student">
                                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                            <button class="btn btn-xs btn-outline-danger btn-sm">🗑️</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($students)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">No students registered yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recruiters Tab -->
        <div class="tab-pane fade" id="recruitersTab">
            <div class="d-flex justify-content-end mb-3">
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addRecruiterModal">+ Add Recruiter</button>
            </div>
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>#</th><th>Name</th><th>Email</th><th>Company</th><th>Joined</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recruiters as $r): ?>
                                <tr>
                                    <td><?= $r['id'] ?></td>
                                    <td><?= htmlspecialchars($r['name']) ?></td>
                                    <td><?= htmlspecialchars($r['email']) ?></td>
                                    <td><?= htmlspecialchars($r['company'] ?? '—') ?></td>
                                    <td class="small text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Delete recruiter?')">
                                            <input type="hidden" name="action" value="delete_recruiter">
                                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger">🗑️</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity Log -->
        <div class="tab-pane fade" id="activityTab">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="table-light">
                                <tr><th>Time</th><th>Actor</th><th>Type</th><th>Action</th><th>IP</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($actLog as $log): ?>
                                <tr>
                                    <td class="small text-muted"><?= date('d M H:i', strtotime($log['created_at'])) ?></td>
                                    <td>#<?= $log['actor_id'] ?></td>
                                    <td><span class="badge bg-secondary"><?= $log['actor_type'] ?></span></td>
                                    <td><?= htmlspecialchars($log['action']) ?></td>
                                    <td class="small text-muted"><?= htmlspecialchars($log['ip_address']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($actLog)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No activity recorded yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Recruiter Modal -->
<div class="modal fade" id="addRecruiterModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">➕ Add Recruiter</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_recruiter">
                    <div class="mb-3"><label class="form-label">Name *</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Company</label><input type="text" name="company" class="form-control"></div>
                    <div class="mb-3"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" required minlength="6"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">✅ Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html>

<?php
/**
 * recruiter/dashboard.php — Recruiter / Admin Dashboard
 * Features: View all applications, search/filter, update status,
 *           export to JSON/XML, import from JSON/XML.
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireRecruiter();

$recruiterName = $_SESSION['recruiter_name'];
$importMsg     = '';
$importType    = 'info';

// ---- Handle JSON/XML Export ----
if (isset($_GET['export'])) {
    $type = strtolower(trim($_GET['export']));
    if ($type === 'json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="applications_' . date('Ymd') . '.json"');
        echo exportJSON($conn);
        exit;
    } elseif ($type === 'xml') {
        header('Content-Type: application/xml');
        header('Content-Disposition: attachment; filename="applications_' . date('Ymd') . '.xml"');
        echo exportXML($conn);
        exit;
    }
}

// ---- Handle JSON/XML Import ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    if (!empty($_FILES['import_file']['tmp_name'])) {
        $fileContent = file_get_contents($_FILES['import_file']['tmp_name']);
        $ext         = strtolower(pathinfo($_FILES['import_file']['name'], PATHINFO_EXTENSION));

        try {
            if ($ext === 'json') {
                [$success, $errors] = importJSON($conn, $fileContent);
            } elseif ($ext === 'xml') {
                [$success, $errors] = importXML($conn, $fileContent);
            } else {
                throw new Exception('Unsupported file type. Please upload a .json or .xml file.');
            }
            $importMsg  = "Import complete: <strong>$success</strong> inserted, <strong>$errors</strong> skipped/errored.";
            $importType = 'success';
        } catch (Exception $e) {
            $importMsg  = $e->getMessage();
            $importType = 'danger';
        }
    } else {
        $importMsg  = 'No file was uploaded.';
        $importType = 'danger';
    }
}

// ---- Fetch applications with student info ----
$sql = "SELECT a.id, s.name AS student_name, s.email, s.phone,
               a.company_name, a.role, a.skills, a.experience,
               a.resume_path, a.status, a.applied_at
        FROM applications a
        JOIN students s ON s.id = a.student_id
        ORDER BY a.applied_at DESC";
$result       = $conn->query($sql);
$applications = $result->fetch_all(MYSQLI_ASSOC);

// Counts
$total    = count($applications);
$pending  = count(array_filter($applications, fn($a) => $a['status'] === 'Pending'));
$selected = count(array_filter($applications, fn($a) => $a['status'] === 'Selected'));
$rejected = count(array_filter($applications, fn($a) => $a['status'] === 'Rejected'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recruiter Dashboard — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<!-- ===== Navbar ===== -->
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="../index.php">🎓 InternHub <span class="dot"></span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto gap-1">
                <li class="nav-item"><a class="nav-link active" href="dashboard.php">📊 Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="listings.php">📋 Listings</a></li>
                <li class="nav-item"><a class="nav-link" href="analytics.php">📈 Analytics</a></li>
                <li class="nav-item"><a class="nav-link" href="notifications.php">🔔 Notifications</a></li>
                <li class="nav-item"><a class="nav-link" href="?export=json">⬇ JSON</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="?export=xml">⬇ Export XML</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link logout-link" href="logout.php">🚪 Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== Page Header ===== -->
<div class="page-header">
    <div class="container-fluid px-4">
        <h1>Recruiter Panel 🧑‍💼</h1>
        <p>Welcome, <?= htmlspecialchars($recruiterName) ?>. Review, filter, and manage all student applications.</p>
    </div>
</div>

<div class="container-fluid px-4 pb-5">

    <!-- ===== Import message ===== -->
    <?php if ($importMsg): ?>
        <div class="alert alert-<?= $importType ?> fade-in-up">
            <?= $importMsg ?>
        </div>
    <?php endif; ?>

    <!-- ===== Stats ===== -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3 fade-in-up">
            <div class="stat-card">
                <div class="stat-icon blue">📋</div>
                <div><div class="stat-value"><?= $total ?></div><div class="stat-label">Total Applications</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3 fade-in-up">
            <div class="stat-card">
                <div class="stat-icon purple">⏳</div>
                <div><div class="stat-value"><?= $pending ?></div><div class="stat-label">Pending</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3 fade-in-up">
            <div class="stat-card">
                <div class="stat-icon green">✅</div>
                <div><div class="stat-value"><?= $selected ?></div><div class="stat-label">Selected</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3 fade-in-up">
            <div class="stat-card">
                <div class="stat-icon red">❌</div>
                <div><div class="stat-value"><?= $rejected ?></div><div class="stat-label">Rejected</div></div>
            </div>
        </div>
    </div>

    <!-- ===== Controls: Search + Filter + Import ===== -->
    <div class="card mb-4">
        <div class="card-body p-3">
            <div class="row g-3 align-items-end">

                <!-- Search -->
                <div class="col-md-4">
                    <label class="form-label small fw-bold">🔍 Search (name / email / skills)</label>
                    <input type="text" id="searchInput" class="form-control"
                           placeholder="e.g. Aarav or PHP…">
                </div>

                <!-- Filter by role -->
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Filter by Role</label>
                    <input type="text" id="filterRole" class="form-control"
                           placeholder="e.g. Developer…">
                </div>

                <!-- Filter by status -->
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Filter by Status</label>
                    <select id="filterStatus" class="form-select">
                        <option value="">All</option>
                        <option value="pending">Pending</option>
                        <option value="selected">Selected</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>

                <!-- Export buttons -->
                <div class="col-md-3 d-flex gap-2">
                    <a href="?export=json" class="btn btn-outline-primary btn-sm flex-fill">
                        ⬇ JSON
                    </a>
                    <a href="?export=xml" class="btn btn-outline-primary btn-sm flex-fill">
                        ⬇ XML
                    </a>
                    <button class="btn btn-outline-secondary btn-sm flex-fill"
                            data-bs-toggle="modal" data-bs-target="#importModal">
                        ⬆ Import
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- ===== Applications Table ===== -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>📁 All Student Applications</span>
            <span class="badge bg-primary rounded-pill"><?= $total ?></span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($applications)): ?>
                <div class="text-center text-muted py-5">
                    <div style="font-size:3rem;">📭</div>
                    <p class="mt-2">No applications submitted yet.</p>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th>Contact</th>
                            <th>Company</th>
                            <th>Role</th>
                            <th>Skills</th>
                            <th>Resume</th>
                            <th>Status</th>
                            <th>Applied</th>
                        </tr>
                    </thead>
                    <tbody id="appTableBody">
                        <?php foreach ($applications as $i => $app): ?>
                        <?php
                            $badgeClass = [
                                'Pending'  => 'badge-pending',
                                'Selected' => 'badge-selected',
                                'Rejected' => 'badge-rejected',
                            ][$app['status']] ?? 'badge-pending';
                        ?>
                        <tr class="app-row fade-in-up"
                            data-role="<?= htmlspecialchars(strtolower($app['role'])) ?>"
                            data-status="<?= strtolower($app['status']) ?>">
                            <td class="text-muted small"><?= $i + 1 ?></td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($app['student_name']) ?></div>
                            </td>
                            <td>
                                <small class="text-muted d-block"><?= htmlspecialchars($app['email']) ?></small>
                                <small class="text-muted"><?= htmlspecialchars($app['phone']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($app['company_name']) ?></td>
                            <td><?= htmlspecialchars($app['role']) ?></td>
                            <td>
                                <small class="text-muted">
                                    <?= htmlspecialchars(substr($app['skills'], 0, 35)) ?>
                                    <?= strlen($app['skills']) > 35 ? '…' : '' ?>
                                </small>
                            </td>
                            <td>
                                <?php if ($app['resume_path']): ?>
                                    <a href="../<?= htmlspecialchars($app['resume_path']) ?>"
                                       class="btn btn-outline-secondary btn-sm"
                                       target="_blank" rel="noopener">📄 View</a>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span id="badge_<?= $app['id'] ?>"
                                      class="status-badge <?= $badgeClass ?>">
                                    <?= htmlspecialchars($app['status']) ?>
                                </span>
                                <br>
                                <!-- Inline status changer (AJAX) -->
                                <select class="form-select form-select-sm mt-1 status-select"
                                        style="min-width:110px;"
                                        data-app-id="<?= $app['id'] ?>">
                                    <option value="Pending"  <?= $app['status']==='Pending'  ? 'selected':'' ?>>Pending</option>
                                    <option value="Selected" <?= $app['status']==='Selected' ? 'selected':'' ?>>Selected</option>
                                    <option value="Rejected" <?= $app['status']==='Rejected' ? 'selected':'' ?>>Rejected</option>
                                </select>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?= date('d M Y', strtotime($app['applied_at'])) ?>
                                </small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /container -->

<!-- ===== Import Modal ===== -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:14px;">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">⬆ Import Applications</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 pb-4">
                <p class="text-muted small mb-3">
                    Upload a <code>.json</code> or <code>.xml</code> file previously exported from InternHub.
                    Records are matched by student email — duplicates are skipped.
                </p>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="import">
                    <div class="mb-3">
                        <label class="file-upload-label">
                            <input type="file" name="import_file" accept=".json,.xml" required>
                            <span>📎 Click to choose JSON or XML file…</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        Import Now →
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<footer class="site-footer">© <?= date('Y') ?> InternHub</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html>

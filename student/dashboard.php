<?php
/**
 * student/dashboard.php — Student Dashboard
 * Shows apply form and list of submitted applications.
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireStudent();

$studentId   = $_SESSION['student_id'];
$studentName = $_SESSION['student_name'];
$applyError  = '';
$applySuccess = '';

// ---- Handle application submission ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply') {
    $company    = sanitize($_POST['company_name'] ?? '');
    $role       = sanitize($_POST['role']         ?? '');
    $skills     = sanitize($_POST['skills']       ?? '');
    $experience = sanitize($_POST['experience']   ?? '');

    if (!$company || !$role || !$skills || !$experience) {
        $applyError = 'All fields are required.';
    } elseif (empty($_FILES['resume']['name'])) {
        $applyError = 'Please upload your resume.';
    } else {
        try {
            $resumePath = uploadResume($_FILES['resume']);

            $stmt = $conn->prepare(
                "INSERT INTO applications
                 (student_id, company_name, role, resume_path, skills, experience)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param('isssss',
                $studentId, $company, $role, $resumePath, $skills, $experience);

            if ($stmt->execute()) {
                $applySuccess = "Application submitted successfully to <strong>$company</strong>!";
            } else {
                $applyError = 'Could not save application. Please try again.';
            }
            $stmt->close();
        } catch (Exception $e) {
            $applyError = $e->getMessage();
        }
    }
}

// ---- Fetch all applications for this student ----
$stmt = $conn->prepare(
    "SELECT id, company_name, role, skills, status, applied_at
     FROM applications
     WHERE student_id = ?
     ORDER BY applied_at DESC"
);
$stmt->bind_param('i', $studentId);
$stmt->execute();
$applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ---- Counts for stat cards ----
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
    <title>My Dashboard — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<!-- ===== Navbar ===== -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="../index.php">🎓 InternHub <span class="dot"></span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto gap-1">
                <li class="nav-item"><a class="nav-link active" href="dashboard.php">📊 Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="listings.php">🔍 Browse</a></li>
                <li class="nav-item"><a class="nav-link" href="profile.php">👤 Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="resume_builder.php">📄 Resume</a></li>
                <li class="nav-item"><a class="nav-link" href="notifications.php">🔔 Notifications</a></li>
                <li class="nav-item"><a class="nav-link logout-link" href="logout.php">🚪 Logout</a></li>
                <li class="nav-item"><button class="btn btn-sm btn-outline-secondary ms-2" onclick="toggleTheme()">🌙</button></li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== Page Header ===== -->
<div class="page-header">
    <div class="container">
        <h1>Welcome back, <?= htmlspecialchars($studentName) ?>! 👋</h1>
        <p>Manage your internship applications from your personal dashboard.</p>
    </div>
</div>

<div class="container pb-5">

    <!-- ===== Stat Cards ===== -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3 fade-in-up">
            <div class="stat-card">
                <div class="stat-icon blue">📋</div>
                <div>
                    <div class="stat-value"><?= $total ?></div>
                    <div class="stat-label">Total Applied</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 fade-in-up">
            <div class="stat-card">
                <div class="stat-icon purple">⏳</div>
                <div>
                    <div class="stat-value"><?= $pending ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 fade-in-up">
            <div class="stat-card">
                <div class="stat-icon green">✅</div>
                <div>
                    <div class="stat-value"><?= $selected ?></div>
                    <div class="stat-label">Selected</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 fade-in-up">
            <div class="stat-card">
                <div class="stat-icon red">❌</div>
                <div>
                    <div class="stat-value"><?= $rejected ?></div>
                    <div class="stat-label">Rejected</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <!-- ===== Apply Form ===== -->
        <div class="col-lg-5" id="applySection">
            <div class="card">
                <div class="card-header">📤 Apply for Internship</div>
                <div class="card-body p-4">

                    <?php if ($applyError): ?>
                        <div class="alert alert-danger">❌ <?= htmlspecialchars($applyError) ?></div>
                    <?php endif; ?>
                    <?php if ($applySuccess): ?>
                        <div class="alert alert-success">✅ <?= $applySuccess ?></div>
                    <?php endif; ?>
                    <div id="formAlert"></div>

                    <form id="applyForm" method="POST" action="dashboard.php"
                          enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="action" value="apply">

                        <div class="mb-3">
                            <label for="company_name" class="form-label">Company Name</label>
                            <input type="text" id="company_name" name="company_name"
                                   class="form-control" placeholder="e.g. Google, Infosys" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="mb-3">
                            <label for="role" class="form-label">Role / Position</label>
                            <input type="text" id="role" name="role"
                                   class="form-control" placeholder="e.g. Web Developer Intern" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="mb-3">
                            <label for="skills" class="form-label">Relevant Skills</label>
                            <input type="text" id="skills" name="skills"
                                   class="form-control" placeholder="PHP, MySQL, React…" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="mb-3">
                            <label for="experience" class="form-label">Experience / Cover Note</label>
                            <textarea id="experience" name="experience"
                                      class="form-control" rows="3"
                                      placeholder="Briefly describe your background and why you're a fit…" required></textarea>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Resume (PDF or Word, max 5 MB)</label>
                            <label class="file-upload-label">
                                <input type="file" id="resume" name="resume"
                                       accept=".pdf,.doc,.docx" required>
                                <span id="fileLabel">📎 Click to choose file…</span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Submit Application →
                        </button>
                    </form>

                </div>
            </div>
        </div>

        <!-- ===== Applications List ===== -->
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>📁 My Applications</span>
                    <span class="badge bg-primary rounded-pill"><?= $total ?></span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($applications)): ?>
                        <div class="text-center text-muted py-5">
                            <div style="font-size:3rem;">📭</div>
                            <p class="mt-2">No applications yet. Apply above!</p>
                        </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th>Role</th>
                                    <th>Skills</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applications as $app): ?>
                                <?php
                                    $badgeClass = [
                                        'Pending'  => 'badge-pending',
                                        'Selected' => 'badge-selected',
                                        'Rejected' => 'badge-rejected',
                                    ][$app['status']] ?? 'badge-pending';
                                ?>
                                <tr class="app-row fade-in-up">
                                    <td><?= htmlspecialchars($app['company_name']) ?></td>
                                    <td><?= htmlspecialchars($app['role']) ?></td>
                                    <td>
                                        <small class="text-muted">
                                            <?= htmlspecialchars(substr($app['skills'], 0, 30)) ?>
                                            <?= strlen($app['skills']) > 30 ? '…' : '' ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= $badgeClass ?>">
                                            <?= htmlspecialchars($app['status']) ?>
                                        </span>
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
        </div>

    </div><!-- /row -->
</div><!-- /container -->

<footer class="site-footer">© <?= date('Y') ?> InternHub</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html>

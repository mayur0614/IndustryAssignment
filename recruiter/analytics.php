<?php
/**
 * recruiter/analytics.php — Module 5: Analytics Dashboard
 * Chart.js powered charts for application data
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireRecruiter();

$recruiterId = $_SESSION['recruiter_id'];

// Status distribution
$statusData = $conn->query("SELECT status, COUNT(*) AS cnt FROM applications GROUP BY status")->fetch_all(MYSQLI_ASSOC);

// Top skills (from applications)
$skillsRaw = $conn->query("SELECT skills FROM applications")->fetch_all(MYSQLI_ASSOC);
$skillCount = [];
foreach ($skillsRaw as $row) {
    foreach (explode(',', $row['skills']) as $sk) {
        $sk = trim($sk);
        if ($sk) $skillCount[$sk] = ($skillCount[$sk] ?? 0) + 1;
    }
}
arsort($skillCount);
$topSkills = array_slice($skillCount, 0, 8, true);

// Applications per day (last 14 days)
$timeline = $conn->query("SELECT DATE(applied_at) AS day, COUNT(*) AS cnt FROM applications WHERE applied_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) GROUP BY day ORDER BY day")->fetch_all(MYSQLI_ASSOC);

// Top companies
$topCompanies = $conn->query("SELECT company_name, COUNT(*) AS cnt FROM applications GROUP BY company_name ORDER BY cnt DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

// Summary stats
$stats = $conn->query("SELECT COUNT(*) AS total, SUM(status='Pending') AS pending, SUM(status='Selected') AS selected, SUM(status='Rejected') AS rejected FROM applications")->fetch_assoc();

$unread = getUnreadCount($conn, $recruiterId, 'recruiter');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="../index.php">🎓 InternHub <span class="dot"></span></a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto gap-1 align-items-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">📊 Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="listings.php">📋 Listings</a></li>
                <li class="nav-item"><a class="nav-link active" href="analytics.php">📈 Analytics</a></li>
                <li class="nav-item"><a class="nav-link" href="notifications.php">🔔 <?php if ($unread): ?><span class="badge bg-danger"><?= $unread ?></span><?php endif; ?></a></li>
                <li class="nav-item"><a class="nav-link logout-link" href="logout.php">🚪 Logout</a></li>
                <li class="nav-item"><button class="btn btn-sm btn-outline-secondary ms-2" onclick="toggleTheme()">🌙</button></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">
    <h4 class="fw-bold mb-4">📈 Analytics Dashboard</h4>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card stat-card text-center p-3"><div class="stat-number"><?= $stats['total'] ?></div><div class="stat-label">Total Applications</div></div></div>
        <div class="col-6 col-md-3"><div class="card stat-card stat-pending text-center p-3"><div class="stat-number"><?= $stats['pending'] ?></div><div class="stat-label">Pending</div></div></div>
        <div class="col-6 col-md-3"><div class="card stat-card stat-selected text-center p-3"><div class="stat-number"><?= $stats['selected'] ?></div><div class="stat-label">Selected</div></div></div>
        <div class="col-6 col-md-3"><div class="card stat-card stat-rejected text-center p-3"><div class="stat-number"><?= $stats['rejected'] ?></div><div class="stat-label">Rejected</div></div></div>
    </div>

    <div class="row g-4">
        <!-- Doughnut: Status -->
        <div class="col-md-4">
            <div class="card shadow-sm p-3 h-100">
                <h6 class="fw-semibold mb-3">Application Status</h6>
                <canvas id="statusChart"></canvas>
            </div>
        </div>
        <!-- Bar: Top Skills -->
        <div class="col-md-8">
            <div class="card shadow-sm p-3 h-100">
                <h6 class="fw-semibold mb-3">Top Skills in Applications</h6>
                <canvas id="skillsChart"></canvas>
            </div>
        </div>
        <!-- Line: Timeline -->
        <div class="col-md-8">
            <div class="card shadow-sm p-3 h-100">
                <h6 class="fw-semibold mb-3">Applications — Last 14 Days</h6>
                <canvas id="timelineChart"></canvas>
            </div>
        </div>
        <!-- Bar: Top Companies -->
        <div class="col-md-4">
            <div class="card shadow-sm p-3 h-100">
                <h6 class="fw-semibold mb-3">Applications by Company</h6>
                <canvas id="companiesChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
<script>
const statusData = <?= json_encode($statusData) ?>;
const topSkills  = <?= json_encode($topSkills) ?>;
const timeline   = <?= json_encode($timeline) ?>;
const topCompanies = <?= json_encode($topCompanies) ?>;

// Status Doughnut
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: statusData.map(d => d.status),
        datasets: [{ data: statusData.map(d => d.cnt), backgroundColor: ['#f59e0b','#10b981','#ef4444'], borderWidth: 0 }]
    },
    options: { cutout: '65%', plugins: { legend: { position: 'bottom' } } }
});

// Skills Bar
new Chart(document.getElementById('skillsChart'), {
    type: 'bar',
    data: {
        labels: Object.keys(topSkills),
        datasets: [{ label: 'Applications', data: Object.values(topSkills), backgroundColor: '#6c63ff' }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});

// Timeline Line
new Chart(document.getElementById('timelineChart'), {
    type: 'line',
    data: {
        labels: timeline.map(d => d.day),
        datasets: [{ label: 'Applications', data: timeline.map(d => d.cnt), borderColor: '#6c63ff', fill: true, backgroundColor: 'rgba(108,99,255,0.1)', tension: 0.4 }]
    },
    options: { scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});

// Companies
new Chart(document.getElementById('companiesChart'), {
    type: 'bar',
    data: {
        labels: topCompanies.map(d => d.company_name),
        datasets: [{ label: 'Apps', data: topCompanies.map(d => d.cnt), backgroundColor: '#10b981' }]
    },
    options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } }
});
</script>
</body>
</html>

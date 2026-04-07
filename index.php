<?php
/**
 * index.php — Landing / Home Page
 */
session_start();

// Redirect logged-in users to their dashboards
if (!empty($_SESSION['student_id'])) {
    header('Location: student/dashboard.php');
    exit;
}
if (!empty($_SESSION['recruiter_id'])) {
    header('Location: recruiter/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InternHub — Smart Student Internship Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ===== Navbar ===== -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            🎓 InternHub <span class="dot"></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto gap-1">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">🏠 Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="student/login.php">👨‍🎓 Student Login</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="recruiter/login.php">🧑‍💼 Recruiter Login</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== Hero ===== -->
<section style="background:linear-gradient(135deg,#2563EB 0%,#7C3AED 100%);
                color:#fff;padding:5rem 1.5rem;text-align:center;">
    <div class="container">
        <h1 style="font-size:clamp(2rem,5vw,3.2rem);font-weight:800;margin-bottom:1rem;">
            Land Your Dream Internship 🚀
        </h1>
        <p style="font-size:1.15rem;opacity:.9;max-width:580px;margin:0 auto 2rem;">
            InternHub connects college students with top companies. Apply, track, and get selected — all in one place.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="student/register.php" class="btn btn-light btn-lg" style="color:#2563EB;font-weight:700;">
                👨‍🎓 Register as Student
            </a>
            <a href="recruiter/login.php" class="btn btn-outline-light btn-lg">
                🧑‍💼 Recruiter Login
            </a>
        </div>
    </div>
</section>

<!-- ===== Features ===== -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center fw-bold mb-4" style="font-size:1.8rem;">Why InternHub?</h2>
        <div class="row g-4">
            <div class="col-md-4 fade-in-up">
                <div class="card h-100 p-4 text-center">
                    <div style="font-size:2.5rem;margin-bottom:.75rem;">📋</div>
                    <h5 class="fw-bold">Easy Applications</h5>
                    <p class="text-muted small">Fill a simple form, upload your resume, and apply to multiple companies instantly.</p>
                </div>
            </div>
            <div class="col-md-4 fade-in-up">
                <div class="card h-100 p-4 text-center">
                    <div style="font-size:2.5rem;margin-bottom:.75rem;">📊</div>
                    <h5 class="fw-bold">Live Status Tracking</h5>
                    <p class="text-muted small">Know exactly where you stand — Pending, Selected, or Rejected — in real time.</p>
                </div>
            </div>
            <div class="col-md-4 fade-in-up">
                <div class="card h-100 p-4 text-center">
                    <div style="font-size:2.5rem;margin-bottom:.75rem;">🔍</div>
                    <h5 class="fw-bold">Smart Recruiter Tools</h5>
                    <p class="text-muted small">Recruiters can filter candidates by skills, role, and status with one click.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== How it works ===== -->
<section class="py-5" style="background:#F1F5F9;">
    <div class="container">
        <h2 class="text-center fw-bold mb-4" style="font-size:1.8rem;">How It Works</h2>
        <div class="row g-3 text-center">
            <?php
            $steps = [
                ['1','Register','Create your student profile with your skills and contact info.'],
                ['2','Apply','Submit applications with your resume to any company listing.'],
                ['3','Track','Monitor your application status from your dashboard.'],
                ['4','Get Selected','Recruiters review and update your status. Get hired! 🎉'],
            ];
            foreach ($steps as $s):
            ?>
            <div class="col-6 col-md-3 fade-in-up">
                <div class="card p-3 h-100">
                    <div style="width:40px;height:40px;background:#2563EB;color:#fff;border-radius:50%;
                                display:inline-flex;align-items:center;justify-content:center;
                                font-weight:800;font-size:1.1rem;margin:0 auto .75rem;">
                        <?= $s[0] ?>
                    </div>
                    <h6 class="fw-bold"><?= $s[1] ?></h6>
                    <p class="text-muted small mb-0"><?= $s[2] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== CTA ===== -->
<section class="py-5 text-center">
    <div class="container">
        <h2 class="fw-bold mb-2">Ready to get started?</h2>
        <p class="text-muted mb-4">Join hundreds of students already using InternHub.</p>
        <a href="student/register.php" class="btn btn-primary btn-lg">Create Free Account →</a>
    </div>
</section>

<footer class="site-footer">
    © <?= date('Y') ?> InternHub — Smart Student Internship Portal
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/main.js"></script>
</body>
</html>

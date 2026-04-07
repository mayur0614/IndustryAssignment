<?php
/**
 * student/login.php — Student Login Page
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!empty($_SESSION['student_id'])) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email']    ?? '');
    $password = $_POST['password']          ?? '';

    // echo password_hash($password, PASSWORD_DEFAULT);

    if (!$email || !$password) {
        $error = 'Email and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        $stmt = $conn->prepare(
            "SELECT id, name, password FROM students WHERE email = ? LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);
                $_SESSION['student_id']   = $row['id'];
                $_SESSION['student_name'] = $row['name'];
                redirect('dashboard.php');
            } else {
                $error = 'Incorrect password.';
            }
        } else {
            $error = 'No account found with that email.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card fade-in-up">

        <div class="auth-logo">
            <div class="icon">👨‍🎓</div>
            <h2>Student Login</h2>
            <p>Welcome back! Sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <div id="formAlert"></div>

        <form id="loginForm" method="POST" action="login.php" novalidate>

            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="you@example.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" id="password" name="password"
                           class="form-control" placeholder="Your password" required>
                    <button type="button" class="btn btn-outline-secondary toggle-password"
                            data-target="#password">👁️</button>
                </div>
                <div class="invalid-feedback"></div>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Log In →
            </button>

        </form>

        <!-- Quick login hint for demo -->
        <div class="alert alert-info mt-3 small">
            <strong>Demo credentials:</strong><br>
            Email: <code>aarav@example.com</code><br>
            Password: <code>password123</code>
        </div>

        <div class="auth-divider mt-3">Don't have an account?</div>
        <a href="register.php" class="btn btn-outline-primary w-100">Create Account</a>

        <div class="text-center mt-3 d-flex justify-content-between small">
            <a href="../index.php" class="text-muted">← Home</a>
            <a href="../recruiter/login.php" class="text-muted">Recruiter Login →</a>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html>

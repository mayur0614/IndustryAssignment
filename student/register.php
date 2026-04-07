<?php
/**
 * student/register.php — Student Registration Page
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Already logged in? Go to dashboard
if (!empty($_SESSION['student_id'])) {
    redirect('dashboard.php');
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize inputs
    $name     = sanitize($_POST['name']             ?? '');
    $email    = sanitize($_POST['email']            ?? '');
    $password = $_POST['password']                  ?? '';
    $confirm  = $_POST['confirm_password']          ?? '';
    $phone    = sanitize($_POST['phone']            ?? '');
    $skills   = sanitize($_POST['skills']           ?? '');

    // Server-side validation
    if (!$name || !$email || !$password || !$phone || !$skills) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM students WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            // Hash password and insert
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt->close();

            $insert = $conn->prepare(
                "INSERT INTO students (name, email, password, phone, skills)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $insert->bind_param('sssss', $name, $email, $hashedPassword, $phone, $skills);

            if ($insert->execute()) {
                $success = 'Registration successful! You can now log in.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
            $insert->close();
        }
        if (isset($stmt) && $stmt instanceof mysqli_stmt) {
            // already closed above
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card fade-in-up">

        <div class="auth-logo">
            <div class="icon">🎓</div>
            <h2>Create Account</h2>
            <p>Join InternHub as a student</p>
        </div>

        <!-- Server messages -->
        <?php if ($error): ?>
            <div class="alert alert-danger">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">
                ✅ <?= htmlspecialchars($success) ?>
                <a href="login.php" class="fw-bold">Login now →</a>
            </div>
        <?php endif; ?>

        <!-- Client-side alert container -->
        <div id="formAlert"></div>

        <form id="registerForm" method="POST" action="register.php" novalidate>

            <div class="mb-3">
                <label for="name" class="form-label">Full Name</label>
                <input type="text" id="name" name="name" class="form-control"
                       placeholder="Aarav Sharma"
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="you@example.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password"
                               class="form-control" placeholder="Min 6 chars" required>
                        <button type="button" class="btn btn-outline-secondary toggle-password"
                                data-target="#password">👁️</button>
                    </div>
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-6">
                    <label for="confirm_password" class="form-label">Confirm</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           class="form-control" placeholder="Repeat password" required>
                    <div class="invalid-feedback"></div>
                </div>
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control"
                       placeholder="9876543210"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="mb-4">
                <label for="skills" class="form-label">Skills
                    <span class="text-muted fw-normal">(comma-separated)</span>
                </label>
                <input type="text" id="skills" name="skills" class="form-control"
                       placeholder="PHP, MySQL, JavaScript, React…"
                       value="<?= htmlspecialchars($_POST['skills'] ?? '') ?>" required>
                <div class="invalid-feedback"></div>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Create Account →
            </button>

        </form>

        <div class="auth-divider mt-4">Already have an account?</div>
        <a href="login.php" class="btn btn-outline-primary w-100">Log In</a>

        <div class="text-center mt-3">
            <a href="../index.php" class="text-muted small">← Back to Home</a>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html>

<?php
/**
 * admin/login.php — Module 7: Admin Panel Login
 * Bagate Chetan / Chaudhari Kamlesh
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!empty($_SESSION['admin_id'])) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$email || !$password) {
        $error = 'All fields are required.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            logActivity($conn, $admin['id'], 'admin', 'Admin logged in');
            redirect('dashboard.php');
        } else {
            $error = 'Invalid credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh; background: linear-gradient(135deg,#1e1e2e,#2d2b55);">
<div class="card shadow-lg p-4" style="width:100%;max-width:400px;">
    <div class="text-center mb-4">
        <div style="font-size:2.5rem;">🛡️</div>
        <h4 class="fw-bold mt-2">Admin Panel</h4>
        <p class="text-muted small">InternHub — Super Admin Access</p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger py-2 small">❌ <?= $error ?></div><?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" placeholder="superadmin@portal.com" required>
        </div>
        <div class="mb-4">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">🔐 Login</button>
    </form>
    <p class="text-center mt-3 small text-muted">Demo: superadmin@portal.com / password123</p>
</div>
</body>
</html>

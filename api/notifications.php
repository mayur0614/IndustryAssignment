<?php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');
$userId = $_SESSION['student_id'] ?? $_SESSION['recruiter_id'] ?? null;
$userType = isset($_SESSION['student_id']) ? 'student' : (isset($_SESSION['recruiter_id']) ? 'recruiter' : null);
if (!$userId) { echo json_encode(['count' => 0]); exit; }
$stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = ? AND is_read = 0");
$stmt->bind_param('is', $userId, $userType);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();
echo json_encode(['count' => (int)$count]);

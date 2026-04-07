<?php
/**
 * recruiter/update_status.php
 * AJAX endpoint — Updates application status.
 * Expects JSON body: { "app_id": 5, "status": "Selected" }
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Must be logged in as recruiter
if (empty($_SESSION['recruiter_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Accept JSON body
$body = file_get_contents('php://input');
$data = json_decode($body, true);

$appId  = intval($data['app_id']  ?? 0);
$status = trim($data['status']    ?? '');

$allowed = ['Pending', 'Selected', 'Rejected'];
if (!$appId || !in_array($status, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

$stmt = $conn->prepare("UPDATE applications SET status = ? WHERE id = ?");
$stmt->bind_param('si', $status, $appId);

if ($stmt->execute() && $stmt->affected_rows >= 0) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database update failed.']);
}
$stmt->close();

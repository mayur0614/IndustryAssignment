<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit; }
$raterId   = $_SESSION['student_id'] ?? null;
$raterType = 'student';
if (!$raterId) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }
$targetType  = sanitize($_POST['target_type'] ?? '');
$targetId    = (int)($_POST['target_id'] ?? 0);
$rating      = (int)($_POST['rating'] ?? 0);
$review      = sanitize($_POST['review'] ?? '');
$companyName = sanitize($_POST['company_name'] ?? '');
if (!in_array($targetType, ['student','company']) || $rating < 1 || $rating > 5) {
    echo json_encode(['success'=>false,'message'=>'Invalid data']); exit;
}
$stmt = $conn->prepare("INSERT INTO ratings (rater_id, rater_type, target_id, target_type, company_name, rating, review) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), review=VALUES(review)");
$stmt->bind_param('isissis', $raterId, $raterType, $targetId, $targetType, $companyName, $rating, $review);
$stmt->execute();
$stmt->close();
echo json_encode(['success'=>true]);

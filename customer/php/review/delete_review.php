<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$review_id = $_POST['review_id'] ?? $_POST['id'] ?? null;
if (!$review_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing Review ID.']);
    exit;
}

try {
    $stmt = $conn->prepare("DELETE FROM tb_review WHERE review_id = ?");
    $stmt->execute([$review_id]);
    echo json_encode(['status' => 'success', 'message' => 'Review deleted.']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


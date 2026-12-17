<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$order_id = $_POST['order_id'] ?? null;
$rating = trim($_POST['rating'] ?? '5');
$comment = trim($_POST['comment'] ?? '');

if (!$order_id || empty($comment)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide Order and your review comment.']);
    exit;
}

try {
    // Look up customer_id and store_id from order
    $chk = $conn->prepare("SELECT customer_id, store_id FROM tb_order WHERE order_id = ?");
    $chk->execute([$order_id]);
    $order = $chk->fetch();

    if (!$order) {
        echo json_encode(['status' => 'error', 'message' => 'Order not found.']);
        exit;
    }

    $customer_id = $_POST['customer_id'] ?? $order['customer_id'];
    $store_id = $_POST['store_id'] ?? $order['store_id'];
    $review_date = date('Y-m-d');

    $stmt = $conn->prepare("
        INSERT INTO tb_review (customer_id, strore_id, order_id, rating, comment, review_date)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$customer_id, $store_id, $order_id, $rating, $comment, $review_date]);

    echo json_encode(['status' => 'success', 'message' => 'Thank you! Your review has been submitted.']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


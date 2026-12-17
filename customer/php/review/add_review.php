<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$order_id = intval($_POST['order_id'] ?? 0);
$rating   = intval($_POST['rating'] ?? 5);
if ($rating < 1) $rating = 1;
if ($rating > 5) $rating = 5;
$comment  = trim($_POST['comment'] ?? '');

if (!$order_id) {
    echo json_encode(['status' => 'error', 'message' => 'Please select an order to review.']);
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

    // Prevent duplicate reviews: update if already rated
    $chkExisting = $conn->prepare("SELECT review_id FROM tb_review WHERE order_id = ?");
    $chkExisting->execute([$order_id]);
    $existing = $chkExisting->fetch();

    if ($existing) {
        $upd = $conn->prepare("UPDATE tb_review SET rating = ?, comment = ?, review_date = ? WHERE review_id = ?");
        $upd->execute([(string)$rating, $comment, $review_date, $existing['review_id']]);
        echo json_encode(['status' => 'success', 'message' => 'Your rating has been updated successfully!']);
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO tb_review (customer_id, strore_id, order_id, rating, comment, review_date)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$customer_id, $store_id, $order_id, (string)$rating, $comment, $review_date]);

    echo json_encode(['status' => 'success', 'message' => 'Thank you! Your rating has been submitted.']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
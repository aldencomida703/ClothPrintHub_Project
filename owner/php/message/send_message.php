<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$store_id        = intval($_POST['store_id'] ?? 0);
$customer_id     = intval($_POST['customer_id'] ?? 0);
$message_content = trim($_POST['message_content'] ?? '');

if (!$store_id || !$customer_id) {
    echo json_encode(['status' => 'error', 'message' => 'Store ID and Customer ID are required.']);
    exit;
}

if ($message_content === '') {
    echo json_encode(['status' => 'error', 'message' => 'Please type a message.']);
    exit;
}

$ownerSession = $_SESSION['user']['details']['owner'] ?? null;
$owner_id     = intval($ownerSession['owner_id'] ?? 0);
if (!$owner_id) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit;
}

try {
    $orderStmt = $conn->prepare("
        SELECT order_id FROM tb_order
        WHERE customer_id = ? AND store_id = ?
        ORDER BY order_id DESC
        LIMIT 1
    ");
    $orderStmt->execute([$customer_id, $store_id]);
    $orderRow = $orderStmt->fetch();
    $order_id = !empty($orderRow['order_id']) ? intval($orderRow['order_id']) : null;

    $sent_at = date('Y-m-d H:i:s');

    $stmt = $conn->prepare("
        INSERT INTO tb_messege (order_id, store_id, customer_id, owner_id, sender_type, message_content, sent_at)
        VALUES (?, ?, ?, ?, 'owner', ?, ?)
    ");
    $stmt->execute([$order_id, $store_id, $customer_id, $owner_id, $message_content, $sent_at]);

    echo json_encode(['status' => 'success', 'message' => 'Message sent!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

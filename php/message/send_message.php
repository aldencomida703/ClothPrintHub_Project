<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$order_id = $_POST['order_id'] ?? null;
$message_content = trim($_POST['message_content'] ?? '');
$sender_type = trim($_POST['sender_type'] ?? 'customer');

if (!$order_id || empty($message_content)) {
    echo json_encode(['status' => 'error', 'message' => 'Order ID and message content are required.']);
    exit;
}

try {
    // Look up customer_id and owner_id from order
    $orderStmt = $conn->prepare("
        SELECT o.customer_id, s.owner_id 
        FROM tb_order o
        LEFT JOIN tb_store s ON o.store_id = s.store_id
        WHERE o.order_id = ?
    ");
    $orderStmt->execute([$order_id]);
    $info = $orderStmt->fetch();

    if (!$info) {
        echo json_encode(['status' => 'error', 'message' => 'Order not found.']);
        exit;
    }

    $customer_id = $_POST['customer_id'] ?? $info['customer_id'];
    $owner_id = $_POST['owner_id'] ?? $info['owner_id'];
    $sent_at = date('Y-m-d H:i:s');

    $stmt = $conn->prepare("
        INSERT INTO tb_messege (order_id, customer_id, owner_id, sender_type, message_content, sent_at)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$order_id, $customer_id, $owner_id, $sender_type, $message_content, $sent_at]);

    echo json_encode(['status' => 'success', 'message' => 'Message sent successfully!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


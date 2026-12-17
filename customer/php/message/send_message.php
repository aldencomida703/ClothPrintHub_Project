<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$store_id        = intval($_POST['store_id'] ?? 0);
$message_content = trim($_POST['message_content'] ?? '');

if (!$store_id) {
    echo json_encode(['status' => 'error', 'message' => 'Store ID is required.']);
    exit;
}

if ($message_content === '') {
    echo json_encode(['status' => 'error', 'message' => 'Please type a message before sending.']);
    exit;
}

// Resolve customer_id from session or database
$cust   = $_SESSION['user']['details']['customer'] ?? null;
$custId = intval($cust['customer_id'] ?? 0);
if (!$custId && isset($_SESSION['user']['user_id'])) {
    $cStmt = $conn->prepare("SELECT customer_id FROM tb_customer WHERE user_id = ?");
    $cStmt->execute([$_SESSION['user']['user_id']]);
    $custId = intval($cStmt->fetchColumn() ?: 0);
}

if (!$custId) {
    echo json_encode(['status' => 'error', 'message' => 'You must be logged in as a customer to send messages.']);
    exit;
}

try {
    // 1. Get owner_id from tb_store
    $storeStmt = $conn->prepare("SELECT owner_id FROM tb_store WHERE store_id = ?");
    $storeStmt->execute([$store_id]);
    $storeRow = $storeStmt->fetch();
    if (!$storeRow) {
        echo json_encode(['status' => 'error', 'message' => 'Store not found.']);
        exit;
    }
    $owner_id = intval($storeRow['owner_id']);

    // 2. Pick latest order_id for this customer and store (if any)
    $orderStmt = $conn->prepare("
        SELECT order_id FROM tb_order
        WHERE customer_id = ? AND store_id = ?
        ORDER BY order_id DESC
        LIMIT 1
    ");
    $orderStmt->execute([$custId, $store_id]);
    $orderRow = $orderStmt->fetch();
    $order_id = !empty($orderRow['order_id']) ? intval($orderRow['order_id']) : null;

    $sent_at = date('Y-m-d H:i:s');

    $stmt = $conn->prepare("
        INSERT INTO tb_messege (order_id, store_id, customer_id, owner_id, sender_type, message_content, sent_at)
        VALUES (?, ?, ?, ?, 'customer', ?, ?)
    ");
    $stmt->execute([$order_id, $store_id, $custId, $owner_id, $message_content, $sent_at]);

    echo json_encode(['status' => 'success', 'message' => 'Message sent!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

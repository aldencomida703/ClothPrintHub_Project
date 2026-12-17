<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$order_id = $_GET['order_id'] ?? null;
if (!$order_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing Order ID.']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT m.*, 
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
               CONCAT(o.first_name, ' ', o.last_name) AS owner_name,
               s.store_name
        FROM tb_messege m
        LEFT JOIN tb_customer c ON m.customer_id = c.customer_id
        LEFT JOIN tb_owner o ON m.owner_id = o.owner_id
        LEFT JOIN tb_order ord ON m.order_id = ord.order_id
        LEFT JOIN tb_store s ON ord.store_id = s.store_id
        WHERE m.order_id = ?
        ORDER BY m.message_id ASC
    ");
    $stmt->execute([$order_id]);
    $messages = $stmt->fetchAll();

    echo json_encode(['status' => 'success', 'data' => $messages]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


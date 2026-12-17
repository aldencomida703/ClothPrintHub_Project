<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$store_id    = intval($_GET['store_id'] ?? 0);
$customer_id = intval($_GET['customer_id'] ?? 0);

if (!$store_id || !$customer_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing store_id or customer_id.']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT m.message_id, m.order_id, m.customer_id, m.owner_id,
               m.sender_type, m.message_content, m.sent_at,
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
               CONCAT(ow.first_name, ' ', ow.last_name) AS owner_name,
               s.store_name
        FROM tb_messege m
        LEFT JOIN tb_order o     ON o.order_id    = m.order_id
        LEFT JOIN tb_customer c  ON c.customer_id = m.customer_id
        LEFT JOIN tb_owner ow    ON ow.owner_id   = m.owner_id
        LEFT JOIN tb_store s     ON s.store_id    = COALESCE(m.store_id, o.store_id)
        WHERE (m.store_id = ? OR o.store_id = ?) AND m.customer_id = ?
        ORDER BY m.message_id ASC
    ");
    $stmt->execute([$store_id, $store_id, $customer_id]);
    $messages = $stmt->fetchAll();
    echo json_encode(['status' => 'success', 'data' => $messages]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$order_id = $_POST['order_id'] ?? $_POST['id'] ?? null;
if (!$order_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing Order ID.']);
    exit;
}

try {
    $conn->beginTransaction();

    $conn->prepare("DELETE FROM tb_design WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_details WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_tracking WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_messege WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_review WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_order WHERE order_id = ?")->execute([$order_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => "Order #$order_id deleted successfully."]);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


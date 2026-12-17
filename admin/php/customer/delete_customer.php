<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$id = $_POST['id'] ?? $_POST['customer_id'] ?? null;

if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing customer ID.']);
    exit;
}

try {
    $conn->beginTransaction();

    // Find customer and user_id
    $stmt = $conn->prepare("SELECT user_id FROM tb_customer WHERE customer_id = ?");
    $stmt->execute([$id]);
    $user_id = $stmt->fetchColumn();

    if (!$user_id) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Customer does not exist.']);
        exit;
    }

    // Delete customer reviews
    $conn->prepare("DELETE FROM tb_review WHERE customer_id = ?")->execute([$id]);

    // Delete customer messages
    $conn->prepare("DELETE FROM tb_messege WHERE customer_id = ?")->execute([$id]);

    // Delete customer orders (details, tracking, order)
    $ordersStmt = $conn->prepare("SELECT order_id FROM tb_order WHERE customer_id = ?");
    $ordersStmt->execute([$id]);
    $orderIds = $ordersStmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($orderIds as $oId) {
        $conn->prepare("DELETE FROM tb_design WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_details WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_tracking WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_messege WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_review WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_order WHERE order_id = ?")->execute([$oId]);
    }

    // Delete customer
    $conn->prepare("DELETE FROM tb_customer WHERE customer_id = ?")->execute([$id]);

    // Delete user
    $conn->prepare("DELETE FROM tb_user WHERE user_id = ?")->execute([$user_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Customer deleted successfully.']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


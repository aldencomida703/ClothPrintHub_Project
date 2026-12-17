<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$order_id = intval($_POST['order_id'] ?? $_POST['id'] ?? 0);
if (!$order_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing Order ID.']);
    exit;
}

try {
    // ── RULE: Only Pending orders may be deleted by the customer ────────────
    $checkStmt = $conn->prepare("SELECT customer_id, order_status FROM tb_order WHERE order_id = ?");
    $checkStmt->execute([$order_id]);
    $orderRow = $checkStmt->fetch();

    if (!$orderRow) {
        echo json_encode(['status' => 'error', 'message' => 'Order not found.']);
        exit;
    }

    if (getRole() === 'customer') {
        $myCustomerId = getCustomerId($conn);
        if ($orderRow['customer_id'] != $myCustomerId) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied: This order does not belong to your account.']);
            exit;
        }
    }

    $orderStatus = $orderRow['order_status'];
    if ($orderStatus !== 'Pending') {
        echo json_encode(['status' => 'error', 'message' => "This order cannot be deleted — it is currently \"$orderStatus\". Only Pending orders can be cancelled."]);
        exit;
    }

    $conn->beginTransaction();

    $conn->prepare("DELETE FROM tb_design  WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_details WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_tracking WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_messege WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_review  WHERE order_id = ?")->execute([$order_id]);
    $conn->prepare("DELETE FROM tb_order   WHERE order_id = ?")->execute([$order_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => "Order #$order_id cancelled and deleted successfully."]);
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

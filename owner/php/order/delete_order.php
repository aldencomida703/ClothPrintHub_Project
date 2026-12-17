<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$role = getRole();
if ($role !== 'owner' && $role !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized action.']);
    exit;
}

$order_id = intval($_POST['order_id'] ?? $_POST['id'] ?? 0);
if (!$order_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing Order ID.']);
    exit;
}

try {
    $chk = $conn->prepare("SELECT store_id FROM tb_order WHERE order_id = ?");
    $chk->execute([$order_id]);
    $orderStoreId = $chk->fetchColumn();

    if ($orderStoreId === false) {
        echo json_encode(['status' => 'error', 'message' => 'Order not found.']);
        exit;
    }

    if ($role === 'owner') {
        $ownerInfo = getOwnerInfo($conn);
        $myStoreId = $ownerInfo['store_id'] ?? 0;
        if ($orderStoreId != $myStoreId) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied: This order belongs to another store.']);
            exit;
        }
    }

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

<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$user = getCurrentUser();
$role = getRole();

$order_id = $_POST['order_id'] ?? null;
$status = trim($_POST['status'] ?? '');

if (!$order_id || empty($status)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing Order ID or Status.']);
    exit;
}

try {
    // If owner, verify this order is for their store
    if ($role === 'owner') {
        $ownerInfo = getOwnerInfo($conn);
        $myStoreId = $ownerInfo['store_id'] ?? 0;
        $chk = $conn->prepare("SELECT store_id FROM tb_order WHERE order_id = ?");
        $chk->execute([$order_id]);
        $orderStoreId = $chk->fetchColumn();

        if ($orderStoreId != $myStoreId) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied: This order belongs to another store.']);
            exit;
        }
    }

    $conn->beginTransaction();

    // 1. Update tb_order
    $stmt = $conn->prepare("UPDATE tb_order SET order_status = ? WHERE order_id = ?");
    $stmt->execute([$status, $order_id]);

    // 2. Add tracking milestone
    $trackStmt = $conn->prepare("INSERT INTO tb_tracking (order_id, status) VALUES (?, ?)");
    $trackStmt->execute([$order_id, $status]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => "Order #$order_id status updated to '$status'."]);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

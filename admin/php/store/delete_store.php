<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$store_id = $_POST['store_id'] ?? $_POST['id'] ?? null;
if (!$store_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing store ID.']);
    exit;
}

try {
    $conn->beginTransaction();

    // Delete reviews for this store
    $conn->prepare("DELETE FROM tb_review WHERE strore_id = ?")->execute([$store_id]);

    // Find orders for this store
    $ordersStmt = $conn->prepare("SELECT order_id FROM tb_order WHERE store_id = ?");
    $ordersStmt->execute([$store_id]);
    $orderIds = $ordersStmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($orderIds as $oId) {
        $conn->prepare("DELETE FROM tb_design WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_details WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_tracking WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_messege WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_review WHERE order_id = ?")->execute([$oId]);
        $conn->prepare("DELETE FROM tb_order WHERE order_id = ?")->execute([$oId]);
    }

    // Delete details referencing products of this store
    $conn->prepare("
        DELETE d FROM tb_details d
        INNER JOIN tb_product p ON d.product_id = p.product_id
        WHERE p.store_id = ?
    ")->execute([$store_id]);

    // Delete products
    $conn->prepare("DELETE FROM tb_product WHERE store_id = ?")->execute([$store_id]);

    // Delete store
    $conn->prepare("DELETE FROM tb_store WHERE store_id = ?")->execute([$store_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Store and related data deleted successfully.']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

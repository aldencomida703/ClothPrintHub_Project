<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$owner_id = $_POST['owner_id'] ?? $_POST['id'] ?? null;
if (!$owner_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing owner ID.']);
    exit;
}

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare("SELECT user_id FROM tb_owner WHERE owner_id = ?");
    $stmt->execute([$owner_id]);
    $user_id = $stmt->fetchColumn();

    if (!$user_id) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Owner not found.']);
        exit;
    }

    // Delete messages linked to owner
    $conn->prepare("DELETE FROM tb_messege WHERE owner_id = ?")->execute([$owner_id]);

    // Find stores owned by this owner
    $stores = $conn->prepare("SELECT store_id FROM tb_store WHERE owner_id = ?");
    $stores->execute([$owner_id]);
    $storeIds = $stores->fetchAll(PDO::FETCH_COLUMN);

    foreach ($storeIds as $sId) {
        // delete reviews, orders, products, services
        $conn->prepare("DELETE FROM tb_review WHERE strore_id = ?")->execute([$sId]);
        $orders = $conn->prepare("SELECT order_id FROM tb_order WHERE store_id = ?");
        $orders->execute([$sId]);
        $oIds = $orders->fetchAll(PDO::FETCH_COLUMN);
        foreach ($oIds as $oid) {
            $conn->prepare("DELETE FROM tb_design WHERE order_id = ?")->execute([$oid]);
            $conn->prepare("DELETE FROM tb_details WHERE order_id = ?")->execute([$oid]);
            $conn->prepare("DELETE FROM tb_tracking WHERE order_id = ?")->execute([$oid]);
            $conn->prepare("DELETE FROM tb_messege WHERE order_id = ?")->execute([$oid]);
            $conn->prepare("DELETE FROM tb_review WHERE order_id = ?")->execute([$oid]);
            $conn->prepare("DELETE FROM tb_order WHERE order_id = ?")->execute([$oid]);
        }
        $conn->prepare("
            DELETE d FROM tb_details d
            INNER JOIN tb_product p ON d.product_id = p.product_id
            WHERE p.store_id = ?
        ")->execute([$sId]);
        $conn->prepare("DELETE FROM tb_product WHERE store_id = ?")->execute([$sId]);
        $conn->prepare("DELETE FROM tb_store WHERE store_id = ?")->execute([$sId]);
    }

    $conn->prepare("DELETE FROM tb_owner WHERE owner_id = ?")->execute([$owner_id]);
    $conn->prepare("DELETE FROM tb_user WHERE user_id = ?")->execute([$user_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Store Owner and associated data deleted successfully.']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$user = getCurrentUser();
$role = getRole();
$store_id = $_GET['store_id'] ?? null;

// If logged in as store owner and no specific store_id was passed, default to their store
if ($role === 'owner' && empty($store_id)) {
    $ownerInfo = getOwnerInfo($conn);
    $store_id = $ownerInfo['store_id'] ?? 0;
}

try {
    if ($store_id) {
        $stmt = $conn->prepare("
            SELECT p.*, s.store_name 
            FROM tb_product p
            LEFT JOIN tb_store s ON p.store_id = s.store_id
            WHERE p.store_id = ?
            ORDER BY p.product_id DESC
        ");
        $stmt->execute([$store_id]);
    } else {
        $stmt = $conn->query("
            SELECT p.*, s.store_name 
            FROM tb_product p
            LEFT JOIN tb_store s ON p.store_id = s.store_id
            ORDER BY p.product_id DESC
        ");
    }
    $products = $stmt->fetchAll();
    echo json_encode(['status' => 'success', 'data' => $products]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

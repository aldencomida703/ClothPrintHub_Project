<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$id = $_GET['id'] ?? $_POST['id'] ?? null;
if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing product ID']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT p.*, s.store_name 
        FROM tb_product p
        LEFT JOIN tb_store s ON p.store_id = s.store_id
        WHERE p.product_id = ?
    ");
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    if ($product) {
        echo json_encode(['status' => 'success', 'data' => $product]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Product not found']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


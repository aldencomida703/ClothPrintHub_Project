<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$user = getCurrentUser();
$role = getRole();

if ($role === 'admin') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Admins have read-only monitoring access. Products are managed directly by store owners.'
    ]);
    exit;
}

if ($role !== 'owner') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized action.']);
    exit;
}

$product_id = $_POST['product_id'] ?? $_POST['id'] ?? null;
$product_name = trim($_POST['product_name'] ?? '');
$garment_type = trim($_POST['garment_type'] ?? 'T-Shirt');
$printing_method = trim($_POST['printing_method'] ?? 'Direct-to-Film (DTF)');
$description = trim($_POST['description'] ?? '');
$base_price = floatval($_POST['base_price'] ?? 0);

if (!$product_id || empty($product_name) || $base_price <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide Product ID, Product Name, and valid Base Price.']);
    exit;
}

try {
    $ownerInfo = getOwnerInfo($conn);
    $myStoreId = $ownerInfo['store_id'] ?? 0;
    $chk = $conn->prepare("SELECT store_id FROM tb_product WHERE product_id = ?");
    $chk->execute([$product_id]);
    $prodStoreId = $chk->fetchColumn();

    if ($prodStoreId != $myStoreId) {
        echo json_encode(['status' => 'error', 'message' => 'Permission denied: This product does not belong to your store.']);
        exit;
    }

    $stmt = $conn->prepare("
        UPDATE tb_product
        SET product_name = ?, garment_type = ?, printing_method = ?, description = ?, base_price = ?
        WHERE product_id = ? AND store_id = ?
    ");
    $stmt->execute([$product_name, $garment_type, $printing_method, $description, $base_price, $product_id, $myStoreId]);

    echo json_encode(['status' => 'success', 'message' => 'Product updated successfully!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

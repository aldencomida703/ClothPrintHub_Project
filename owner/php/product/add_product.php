<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$user = getCurrentUser();
$role = getRole();

// Admins have read-only visibility over catalogs; only store owners manage their products
if ($role === 'admin') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Admins have read-only monitoring access. Products are managed directly by store owners.'
    ]);
    exit;
}

if ($role !== 'owner') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$ownerInfo = getOwnerInfo($conn);
$store_id = $ownerInfo['store_id'] ?? null;
if (!$store_id) {
    echo json_encode(['status' => 'error', 'message' => 'No store registered for this owner account.']);
    exit;
}

$product_name = trim($_POST['product_name'] ?? '');
$garment_type = trim($_POST['garment_type'] ?? 'T-Shirt');
$printing_method = trim($_POST['printing_method'] ?? 'Direct-to-Film (DTF)');
$description = trim($_POST['description'] ?? '');
$base_price = floatval($_POST['base_price'] ?? 0);

if (!$store_id || empty($product_name) || $base_price <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide Product Name and valid Base Price.']);
    exit;
}

try {
    $stmt = $conn->prepare("
        INSERT INTO tb_product (store_id, product_name, garment_type, printing_method, description, base_price)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$store_id, $product_name, $garment_type, $printing_method, $description, $base_price]);
    echo json_encode(['status' => 'success', 'message' => 'Product offering added to your store successfully!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

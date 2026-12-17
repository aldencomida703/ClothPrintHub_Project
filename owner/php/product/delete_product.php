<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$user = getCurrentUser();
$role = getRole();

if ($role === 'admin') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Admins have read-only monitoring access. Garments are managed directly by store owners.'
    ]);
    exit;
}

if ($role !== 'owner') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized action.']);
    exit;
}

$product_id = $_POST['product_id'] ?? $_POST['id'] ?? null;

if (!$product_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing product ID.']);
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

    $conn->beginTransaction();

    $chkDetails = $conn->prepare("SELECT COUNT(*) FROM tb_details WHERE product_id = ?");
    $chkDetails->execute([$product_id]);
    if ($chkDetails->fetchColumn() > 0) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete product because it has existing order records.']);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM tb_product WHERE product_id = ?");
    $stmt->execute([$product_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Product deleted successfully!']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

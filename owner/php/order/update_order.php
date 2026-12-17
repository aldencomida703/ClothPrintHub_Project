<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$user = getCurrentUser();
$owner = getOwnerInfo($conn);
$store_id = $owner['store_id'] ?? 0;

$order_id   = intval($_POST['order_id'] ?? 0);
$product_id = intval($_POST['product_id'] ?? 0);
$placement  = trim($_POST['placement'] ?? 'Center Chest');

// Sizes arrays
$sizeQtys   = $_POST['sizes']       ?? [];
$sizeLabels = $_POST['size_labels'] ?? [];

$sizeRows = [];
for ($i = 0; $i < count($sizeLabels); $i++) {
    $qty = (int)($sizeQtys[$i] ?? 0);
    if ($qty > 0) {
        $sizeRows[] = [
            'size'     => trim($sizeLabels[$i]),
            'quantity' => $qty,
        ];
    }
}

if (!$order_id || !$product_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing order ID or product selection.']);
    exit;
}

if (empty($sizeRows)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a quantity for at least one size.']);
    exit;
}

try {
    // 1. Verify order belongs to this store
    $stmt = $conn->prepare("SELECT * FROM tb_order WHERE order_id = ? AND store_id = ?");
    $stmt->execute([$order_id, $store_id]);
    $order = $stmt->fetch();

    if (!$order) {
        echo json_encode(['status' => 'error', 'message' => 'Order not found or does not belong to your store.']);
        exit;
    }

    // 2. Rule: Shop can only edit UNTIL BEFORE start of production
    $lockedProductionStatuses = [
        'In Production',
        'Printing',
        'Quality Checked',
        'Ready for Pickup / Shipping',
        'Completed',
        'Delivered',
        'Cancelled'
    ];

    if (in_array($order['order_status'], $lockedProductionStatuses, true)) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'This order cannot be edited once production has started. Current status: ' . $order['order_status']
        ]);
        exit;
    }

    $conn->beginTransaction();

    // 3. Replace tb_details rows
    $conn->prepare("DELETE FROM tb_details WHERE order_id = ?")->execute([$order_id]);
    $insStmt = $conn->prepare("INSERT INTO tb_details (order_id, product_id, size, quantity) VALUES (?, ?, ?, ?)");
    foreach ($sizeRows as $row) {
        $insStmt->execute([$order_id, $product_id, $row['size'], (string)$row['quantity']]);
    }

    // 4. Handle Design Proof Update if provided
    if (isset($_FILES['design_file']) && $_FILES['design_file']['error'] === UPLOAD_ERR_OK) {
        $rootUploadDir = __DIR__ . '/../../../uploads/designs/';
        if (!is_dir($rootUploadDir)) {
            mkdir($rootUploadDir, 0775, true);
        }
        $ext = strtolower(pathinfo($_FILES['design_file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp','pdf','ai','psd'];
        if (in_array($ext, $allowed)) {
            $filename   = 'design_order' . $order_id . '_' . time() . '.' . $ext;
            $targetPath = $rootUploadDir . $filename;
            if (move_uploaded_file($_FILES['design_file']['tmp_name'], $targetPath)) {
                $relPath = 'uploads/designs/' . $filename;
                $chkDesign = $conn->prepare("SELECT design_id FROM tb_design WHERE order_id = ?");
                $chkDesign->execute([$order_id]);
                if ($chkDesign->fetch()) {
                    $upDesign = $conn->prepare("UPDATE tb_design SET file_path = ?, placement = ?, submitted_date = NOW() WHERE order_id = ?");
                    $upDesign->execute([$relPath, $placement, $order_id]);
                } else {
                    $insDesign = $conn->prepare("INSERT INTO tb_design (order_id, file_path, approval_status, submitted_date, placement) VALUES (?, ?, 'Pending', NOW(), ?)");
                    $insDesign->execute([$order_id, $relPath, $placement]);
                }
            }
        }
    } else {
        // Just update placement on existing design record if present
        $conn->prepare("UPDATE tb_design SET placement = ? WHERE order_id = ?")->execute([$placement, $order_id]);
    }

    // 5. Add milestone tracking note
    $trackStmt = $conn->prepare("INSERT INTO tb_tracking (order_id, status) VALUES (?, 'Order specifications updated by print shop')");
    $trackStmt->execute([$order_id]);

    $conn->commit();

    $sizeSummary = implode(', ', array_map(fn($r) => "{$r['size']}×{$r['quantity']}", $sizeRows));
    echo json_encode([
        'status'  => 'success',
        'message' => "Order #$order_id updated successfully! ($sizeSummary)"
    ]);
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

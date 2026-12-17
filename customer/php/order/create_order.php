<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$user = getCurrentUser();
$role = getRole();

$customer_id = $_POST['customer_id'] ?? null;
if ($role === 'customer') {
    $cust = getCustomerInfo($conn);
    if ($cust) {
        $customer_id = $cust['customer_id'];
    }
}

$store_id   = $_POST['store_id']   ?? null;
$product_id = $_POST['product_id'] ?? null;

// Multi-size input: sizes[] = qty values, size_labels[] = size names (XS,S,M,L,XL,2XL,3XL)
$sizeQtys   = $_POST['sizes']       ?? [];   // array of qty values (may be 0)
$sizeLabels = $_POST['size_labels'] ?? [];   // array of size names matching order

// Build only the rows where qty > 0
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

if (!$customer_id || !$store_id || !$product_id) {
    echo json_encode(['status' => 'error', 'message' => 'Please select store and product offering.']);
    exit;
}

if (empty($sizeRows)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a quantity for at least one size.']);
    exit;
}

try {
    $conn->beginTransaction();

    // Verify store is Active
    $checkStore = $conn->prepare("SELECT status FROM tb_store WHERE store_id = ?");
    $checkStore->execute([$store_id]);
    $storeStatus = $checkStore->fetchColumn();

    if ($storeStatus !== 'Active') {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'This store is currently not accepting orders.']);
        exit;
    }

    // 1. Insert into tb_order
    $orderDate   = date('Y-m-d H:i:s');
    $orderStatus = 'Pending';
    $orderStmt   = $conn->prepare("INSERT INTO tb_order (customer_id, store_id, order_date, order_status) VALUES (?, ?, ?, ?)");
    $orderStmt->execute([$customer_id, $store_id, $orderDate, $orderStatus]);
    $order_id = $conn->lastInsertId();

    // 2. Insert one tb_details row per size that has qty > 0
    $detailStmt = $conn->prepare("INSERT INTO tb_details (order_id, product_id, size, quantity) VALUES (?, ?, ?, ?)");
    foreach ($sizeRows as $row) {
        $detailStmt->execute([$order_id, $product_id, $row['size'], (string)$row['quantity']]);
    }

    // 3. Insert initial tracking record
    $trackStmt = $conn->prepare("INSERT INTO tb_tracking (order_id, status) VALUES (?, ?)");
    $trackStmt->execute([$order_id, 'Order Placed - Pending Review']);

    // 4. Handle Design Upload if present
    if (isset($_FILES['design_file']) && $_FILES['design_file']['error'] === UPLOAD_ERR_OK) {
        $rootUploadDir = __DIR__ . '/../../../uploads/designs/';
        if (!is_dir($rootUploadDir)) {
            mkdir($rootUploadDir, 0777, true);
        }
        $fileName   = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', basename($_FILES['design_file']['name']));
        $targetPath = $rootUploadDir . $fileName;

        if (move_uploaded_file($_FILES['design_file']['tmp_name'], $targetPath)) {
            $relPath   = 'uploads/designs/' . $fileName;
            $placement = trim($_POST['placement'] ?? 'Center Chest');
            $designStmt = $conn->prepare("INSERT INTO tb_design (order_id, file_path, approval_status, submitted_date, placement) VALUES (?, ?, ?, ?, ?)");
            $designStmt->execute([$order_id, $relPath, 'Pending', date('Y-m-d H:i:s'), $placement]);
        }
    }

    $conn->commit();

    // Build a summary of sizes ordered
    $sizeSummary = implode(', ', array_map(fn($r) => "{$r['size']}×{$r['quantity']}", $sizeRows));
    echo json_encode([
        'status'   => 'success',
        'message'  => "Order #$order_id placed successfully! Sizes: $sizeSummary",
        'order_id' => $order_id
    ]);

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

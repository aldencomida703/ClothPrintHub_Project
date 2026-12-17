<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$store_id = intval($_GET['store_id'] ?? 0);
if (!$store_id) {
    echo json_encode(['status' => 'error', 'orders' => []]);
    exit;
}

$cust   = $_SESSION['user']['details']['customer'] ?? null;
$custId = intval($cust['customer_id'] ?? 0);
if (!$custId && isset($_SESSION['user']['user_id'])) {
    $cStmt = $conn->prepare("SELECT customer_id FROM tb_customer WHERE user_id = ?");
    $cStmt->execute([$_SESSION['user']['user_id']]);
    $custId = intval($cStmt->fetchColumn() ?: 0);
}

if (!$custId) {
    echo json_encode(['status' => 'error', 'orders' => []]);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT o.order_id, o.order_date, o.order_status,
               GROUP_CONCAT(DISTINCT p.product_name ORDER BY p.product_name SEPARATOR ', ') AS products,
               d.file_path AS design_file, d.approval_status, d.submitted_date
        FROM tb_order o
        LEFT JOIN tb_details dt ON dt.order_id = o.order_id
        LEFT JOIN tb_product p  ON p.product_id = dt.product_id
        LEFT JOIN tb_design  d  ON d.order_id   = o.order_id
        WHERE o.customer_id = ? AND o.store_id = ?
        GROUP BY o.order_id
        ORDER BY o.order_id DESC
    ");
    $stmt->execute([$custId, $store_id]);
    $orders = $stmt->fetchAll();
    echo json_encode(['status' => 'success', 'orders' => $orders]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage(), 'orders' => []]);
}
?>

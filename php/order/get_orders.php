<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$user = getCurrentUser();
$role = getRole();

$customer_id = $_GET['customer_id'] ?? null;
$store_id = $_GET['store_id'] ?? null;
$status = $_GET['status'] ?? null;

// Enforce role isolation
if ($role === 'owner') {
    $ownerInfo = getOwnerInfo($conn);
    $store_id = $ownerInfo['store_id'] ?? 0;
} elseif ($role === 'customer') {
    $custInfo = getCustomerInfo($conn);
    $customer_id = $custInfo['customer_id'] ?? 0;
}

try {
    $sql = "
        SELECT o.*, 
               DATE_FORMAT(o.estimated_date, '%b %d, %Y') AS formatted_estimated_date,
               c.first_name AS customer_fname, 
               c.last_name AS customer_lname, 
               c.email AS customer_email,
               c.contact_no AS customer_contact,
               c.address AS customer_address,
               s.store_name,
               s.status AS store_status,
               s.location AS store_location,
               s.latitude AS store_lat,
               s.longitude AS store_lng,
               d.order_details_id,
               d.product_id,
               d.size,
               d.quantity,
               p.product_name,
               p.base_price,
               p.garment_type,
               COALESCE(p.printing_method, 'Direct-to-Film (DTF)') AS printing_method,
               (SELECT status FROM tb_tracking WHERE order_id = o.order_id ORDER BY tracking_id DESC LIMIT 1) AS current_tracking,
               ds.design_id,
               ds.file_path AS design_file,
               ds.approval_status AS design_status,
               ds.placement AS design_placement,
               ds.submitted_date AS design_date
        FROM tb_order o
        LEFT JOIN tb_customer c ON o.customer_id = c.customer_id
        LEFT JOIN tb_store s ON o.store_id = s.store_id
        LEFT JOIN tb_details d ON o.order_id = d.order_id
        LEFT JOIN tb_product p ON d.product_id = p.product_id
        LEFT JOIN tb_design ds ON ds.order_id = o.order_id
        WHERE 1=1
    ";

    $params = [];
    if ($customer_id) {
        $sql .= " AND o.customer_id = ?";
        $params[] = $customer_id;
    }
    if ($store_id) {
        $sql .= " AND o.store_id = ?";
        $params[] = $store_id;
    }
    if ($status) {
        $sql .= " AND o.order_status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY o.order_id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rawRows = $stmt->fetchAll();

    // Group rows by order_id so each order number appears once with all items
    $grouped = [];
    foreach ($rawRows as $row) {
        $oid = $row['order_id'];
        if (!isset($grouped[$oid])) {
            if (!empty($row['store_status']) && $row['store_status'] === 'Suspended') {
                if ($row['order_status'] !== 'Completed' && $row['order_status'] !== 'Delivered') {
                    $row['order_status'] = 'Suspended';
                }
            }

            $grouped[$oid] = $row;
            $grouped[$oid]['items'] = [];
            $grouped[$oid]['total_estimated_cost'] = 0;
            $grouped[$oid]['total_quantity'] = 0;
            $grouped[$oid]['size_summary_list'] = [];
        }

        if (!empty($row['product_id']) || !empty($row['size'])) {
            $qty = intval($row['quantity'] ?? 0);
            $price = floatval($row['base_price'] ?? 0);
            $subtotal = $price * $qty;
            $grouped[$oid]['total_estimated_cost'] += $subtotal;
            $grouped[$oid]['total_quantity'] += $qty;
            if ($qty > 0) {
                $grouped[$oid]['size_summary_list'][] = ($row['size'] ?? 'Standard') . ' (' . $qty . ' pcs)';
            }
            $grouped[$oid]['items'][] = [
                'order_details_id' => $row['order_details_id'] ?? null,
                'product_id' => $row['product_id'] ?? null,
                'product_name' => $row['product_name'] ?? '',
                'garment_type' => $row['garment_type'] ?? '',
                'printing_method' => $row['printing_method'] ?? '',
                'size' => $row['size'] ?? '',
                'quantity' => $qty,
                'base_price' => $price,
                'subtotal' => $subtotal
            ];
        }
    }

    $orders = array_values(array_map(function($o) {
        $o['size_summary'] = !empty($o['size_summary_list']) ? implode(', ', $o['size_summary_list']) : ($o['size'] ?? 'Standard');
        if (empty($o['product_name']) && !empty($o['items'][0]['product_name'])) {
            $o['product_name'] = $o['items'][0]['product_name'];
            $o['garment_type'] = $o['items'][0]['garment_type'] ?? 'Custom';
            $o['printing_method'] = $o['items'][0]['printing_method'] ?? 'Direct-to-Film (DTF)';
        }
        return $o;
    }, $grouped));

    echo json_encode(['status' => 'success', 'data' => $orders, 'role' => $role]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

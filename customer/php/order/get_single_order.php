<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$order_id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
if (!$order_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing order ID']);
    exit;
}

try {
    // 1. Order Header and Customer / Store Details
    $stmt = $conn->prepare("
        SELECT o.*, 
               DATE_FORMAT(o.estimated_date, '%M %d, %Y') AS formatted_estimated_date,
               c.first_name AS customer_fname, 
               c.last_name AS customer_lname, 
               c.email AS customer_email,
               c.contact_no AS customer_contact,
               c.address AS customer_address,
               s.store_name,
               s.status AS store_status,
               s.contact_information AS store_contact,
               s.location AS store_location,
               s.latitude AS store_lat,
               s.longitude AS store_lng,
               p.product_id,
               p.product_name,
               p.base_price,
               p.garment_type,
               COALESCE(p.printing_method, 'Direct-to-Film (DTF)') AS printing_method,
               (SELECT SUM(CAST(p2.base_price AS DECIMAL(10,2)) * CAST(dt.quantity AS UNSIGNED))
                FROM tb_details dt
                JOIN tb_product p2 ON p2.product_id = dt.product_id
                WHERE dt.order_id = o.order_id) AS total_estimated_cost
        FROM tb_order o
        LEFT JOIN tb_customer c ON o.customer_id = c.customer_id
        LEFT JOIN tb_store s ON o.store_id = s.store_id
        LEFT JOIN tb_details d ON o.order_id = d.order_id
        LEFT JOIN tb_product p ON d.product_id = p.product_id
        WHERE o.order_id = ?
        LIMIT 1
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        echo json_encode(['status' => 'error', 'message' => 'Order not found']);
        exit;
    }

    // 2. All tb_details rows (sizes & quantities)
    $itemStmt = $conn->prepare("
        SELECT dt.*, p.product_name, p.base_price, p.garment_type, p.printing_method
        FROM tb_details dt
        LEFT JOIN tb_product p ON p.product_id = dt.product_id
        WHERE dt.order_id = ?
        ORDER BY dt.order_details_id ASC
    ");
    $itemStmt->execute([$order_id]);
    $items = $itemStmt->fetchAll();

    // Compute summarized item details
    $totalQty = 0;
    $sizesList = [];
    foreach ($items as $it) {
        $q = intval($it['quantity']);
        $totalQty += $q;
        if ($q > 0) {
            $sizesList[] = $it['size'] . ' (' . $q . ' pcs)';
        }
    }
    $order['total_quantity'] = $totalQty;
    $order['size_summary'] = !empty($sizesList) ? implode(', ', $sizesList) : ($order['size'] ?? 'Standard');
    if (empty($order['product_name']) && !empty($items[0]['product_name'])) {
        $order['product_name'] = $items[0]['product_name'];
        $order['garment_type'] = $items[0]['garment_type'] ?? 'Custom';
        $order['printing_method'] = $items[0]['printing_method'] ?? 'Direct-to-Film (DTF)';
    }

    // Check store suspension status
    if (!empty($order['store_status']) && $order['store_status'] === 'Suspended') {
        if ($order['order_status'] !== 'Completed' && $order['order_status'] !== 'Delivered') {
            $order['order_status'] = 'Suspended';
        }
    }

    // 3. Available products for this store
    $prodStmt = $conn->prepare("
        SELECT product_id, product_name, garment_type, printing_method, base_price
        FROM tb_product
        WHERE store_id = ?
        ORDER BY product_name ASC
    ");
    $prodStmt->execute([$order['store_id']]);
    $products = $prodStmt->fetchAll();

    // 4. Tracking milestones with update timestamp
    $trackStmt = $conn->prepare("
        SELECT tracking_id, order_id, status, updated_at,
               DATE_FORMAT(updated_at, '%b %d, %Y • %h:%i %p') AS formatted_date
        FROM tb_tracking
        WHERE order_id = ?
        ORDER BY tracking_id ASC
    ");
    $trackStmt->execute([$order_id]);
    $tracking = $trackStmt->fetchAll();

    // 5. Messages
    $msgStmt = $conn->prepare("
        SELECT m.*, 
               c.first_name AS cust_fname, c.last_name AS cust_lname,
               o.first_name AS owner_fname, o.last_name AS owner_lname
        FROM tb_messege m
        LEFT JOIN tb_customer c ON m.customer_id = c.customer_id
        LEFT JOIN tb_owner o ON m.owner_id = o.owner_id
        WHERE m.order_id = ?
        ORDER BY m.message_id ASC
    ");
    $msgStmt->execute([$order_id]);
    $messages = $msgStmt->fetchAll();

    // 6. Design Artwork
    $designStmt = $conn->prepare("SELECT design_id, order_id, file_path, approval_status, submitted_date, placement FROM tb_design WHERE order_id = ? ORDER BY design_id DESC LIMIT 1");
    $designStmt->execute([$order_id]);
    $design = $designStmt->fetch();

    echo json_encode([
        'status' => 'success',
        'data' => [
            'order' => $order,
            'items' => $items,
            'products' => $products,
            'tracking' => $tracking,
            'messages' => $messages,
            'design' => $design
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

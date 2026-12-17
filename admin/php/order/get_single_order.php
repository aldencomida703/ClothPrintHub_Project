<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$order_id = $_GET['id'] ?? $_POST['id'] ?? null;
if (!$order_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing order ID']);
    exit;
}

try {
    // 1. Order and Details
    $stmt = $conn->prepare("
        SELECT o.*, 
               c.first_name AS customer_fname, 
               c.last_name AS customer_lname, 
               c.email AS customer_email,
               c.contact_no AS customer_contact,
               c.address AS customer_address,
               s.store_name,
               s.contact_information AS store_contact,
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
               (CAST(p.base_price AS DECIMAL(10,2)) * CAST(d.quantity AS UNSIGNED)) AS total_estimated_cost
        FROM tb_order o
        LEFT JOIN tb_customer c ON o.customer_id = c.customer_id
        LEFT JOIN tb_store s ON o.store_id = s.store_id
        LEFT JOIN tb_details d ON o.order_id = d.order_id
        LEFT JOIN tb_product p ON d.product_id = p.product_id
        WHERE o.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        echo json_encode(['status' => 'error', 'message' => 'Order not found']);
        exit;
    }

    // 2. Tracking milestones
    $trackStmt = $conn->prepare("SELECT * FROM tb_tracking WHERE order_id = ? ORDER BY tracking_id ASC");
    $trackStmt->execute([$order_id]);
    $tracking = $trackStmt->fetchAll();

    // 3. Messages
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

    // 4. Design Artwork
    $designStmt = $conn->prepare("SELECT design_id, order_id, file_path, approval_status, submitted_date, placement FROM tb_design WHERE order_id = ? ORDER BY design_id DESC LIMIT 1");
    $designStmt->execute([$order_id]);
    $design = $designStmt->fetch();

    echo json_encode([
        'status' => 'success',
        'data' => [
            'order' => $order,
            'tracking' => $tracking,
            'messages' => $messages,
            'design' => $design
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

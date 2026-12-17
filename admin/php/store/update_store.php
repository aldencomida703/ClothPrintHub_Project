<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$store_id = $_POST['store_id'] ?? null;
$owner_id = $_POST['owner_id'] ?? null;
$store_name = trim($_POST['store_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$location = trim($_POST['location'] ?? '');
$latitude = isset($_POST['latitude']) && is_numeric($_POST['latitude']) ? (float)$_POST['latitude'] : 11.0553;
$longitude = isset($_POST['longitude']) && is_numeric($_POST['longitude']) ? (float)$_POST['longitude'] : 122.4820;
$contact_information = trim($_POST['contact_information'] ?? '');
$status = trim($_POST['status'] ?? 'Active');

if (!$store_id || !$owner_id || empty($store_name)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide store ID, Owner, and Store Name.']);
    exit;
}

try {
    $stmt = $conn->prepare("
        UPDATE tb_store
        SET owner_id = ?, store_name = ?, description = ?, location = ?, latitude = ?, longitude = ?, contact_information = ?, status = ?
        WHERE store_id = ?
    ");
    $stmt->execute([$owner_id, $store_name, $description, $location, $latitude, $longitude, $contact_information, $status, $store_id]);

    if ($status === 'Suspended') {
        // Automatically suspend active orders for this store
        $activeOrdersStmt = $conn->prepare("
            SELECT order_id FROM tb_order 
            WHERE store_id = ? AND order_status NOT IN ('Completed', 'Delivered', 'Cancelled')
        ");
        $activeOrdersStmt->execute([$store_id]);
        $affectedOrderIds = $activeOrdersStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($affectedOrderIds)) {
            $updOrders = $conn->prepare("
                UPDATE tb_order 
                SET order_status = 'Suspended' 
                WHERE store_id = ? AND order_status NOT IN ('Completed', 'Delivered', 'Cancelled')
            ");
            $updOrders->execute([$store_id]);

            $trkStmt = $conn->prepare("INSERT INTO tb_tracking (order_id, status, updated_at) VALUES (?, 'Suspended - Print Shop Suspended by Administration', NOW())");
            foreach ($affectedOrderIds as $aId) {
                $trkStmt->execute([$aId]);
            }
        }
    }

    echo json_encode(['status' => 'success', 'message' => 'Store profile and location coordinates updated successfully!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

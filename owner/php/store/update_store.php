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
    echo json_encode(['status' => 'success', 'message' => 'Store profile and location coordinates updated successfully!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

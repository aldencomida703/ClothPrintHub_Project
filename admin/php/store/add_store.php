<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$owner_id = $_POST['owner_id'] ?? null;
$store_name = trim($_POST['store_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$location = trim($_POST['location'] ?? '');
$latitude = isset($_POST['latitude']) && is_numeric($_POST['latitude']) ? (float)$_POST['latitude'] : 11.0553;
$longitude = isset($_POST['longitude']) && is_numeric($_POST['longitude']) ? (float)$_POST['longitude'] : 122.4820;
$contact_information = trim($_POST['contact_information'] ?? '');
$status = trim($_POST['status'] ?? 'Active');

if (!$owner_id || empty($store_name)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide Owner and Store Name.']);
    exit;
}

try {
    $stmt = $conn->prepare("
        INSERT INTO tb_store (owner_id, store_name, description, location, latitude, longitude, contact_information, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$owner_id, $store_name, $description, $location, $latitude, $longitude, $contact_information, $status]);
    echo json_encode(['status' => 'success', 'message' => 'Store added successfully!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


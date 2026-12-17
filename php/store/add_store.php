<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$owner_id = $_POST['owner_id'] ?? null;
$store_name = trim($_POST['store_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$location = trim($_POST['location'] ?? '');
$contact_information = trim($_POST['contact_information'] ?? '');
$status = trim($_POST['status'] ?? 'Active');

if (!$owner_id || empty($store_name)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide Owner and Store Name.']);
    exit;
}

try {
    $stmt = $conn->prepare("
        INSERT INTO tb_store (owner_id, store_name, description, location, contact_information, status)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$owner_id, $store_name, $description, $location, $contact_information, $status]);
    echo json_encode(['status' => 'success', 'message' => 'Store added successfully!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


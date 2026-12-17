<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$id = $_GET['id'] ?? $_POST['id'] ?? null;
if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing store ID']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT s.*, o.first_name AS owner_fname, o.last_name AS owner_lname, o.email AS owner_email
        FROM tb_store s
        LEFT JOIN tb_owner o ON s.owner_id = o.owner_id
        WHERE s.store_id = ?
    ");
    $stmt->execute([$id]);
    $store = $stmt->fetch();

    if ($store) {
        echo json_encode(['status' => 'success', 'data' => $store]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Store not found']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


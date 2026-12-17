<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$id = $_GET['id'] ?? $_POST['id'] ?? null;

if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing customer ID']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT c.*, u.username
        FROM tb_customer c
        LEFT JOIN tb_user u ON c.user_id = u.user_id
        WHERE c.customer_id = ?
    ");
    $stmt->execute([$id]);
    $customer = $stmt->fetch();

    if ($customer) {
        echo json_encode(['status' => 'success', 'data' => $customer]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Customer not found']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


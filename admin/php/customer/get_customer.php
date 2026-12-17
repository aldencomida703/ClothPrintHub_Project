<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

try {
    $stmt = $conn->query("
        SELECT c.*, u.username, u.role
        FROM tb_customer c
        LEFT JOIN tb_user u ON c.user_id = u.user_id
        ORDER BY c.customer_id DESC
    ");
    $customers = $stmt->fetchAll();
    echo json_encode(['status' => 'success', 'data' => $customers]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


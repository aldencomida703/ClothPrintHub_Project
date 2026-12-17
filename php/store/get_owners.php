<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

try {
    $stmt = $conn->query("
        SELECT o.*, u.username,
               (SELECT COUNT(*) FROM tb_store WHERE owner_id = o.owner_id) AS total_stores
        FROM tb_owner o
        LEFT JOIN tb_user u ON o.user_id = u.user_id
        ORDER BY o.owner_id DESC
    ");
    $owners = $stmt->fetchAll();
    echo json_encode(['status' => 'success', 'data' => $owners]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


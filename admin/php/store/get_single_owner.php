<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$id = $_GET['id'] ?? $_POST['id'] ?? null;
if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing owner ID']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT o.*, u.username
        FROM tb_owner o
        LEFT JOIN tb_user u ON o.user_id = u.user_id
        WHERE o.owner_id = ?
    ");
    $stmt->execute([$id]);
    $owner = $stmt->fetch();

    if ($owner) {
        echo json_encode(['status' => 'success', 'data' => $owner]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Owner not found']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


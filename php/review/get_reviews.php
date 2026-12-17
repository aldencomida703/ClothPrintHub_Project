<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$store_id = $_GET['store_id'] ?? null;
$customer_id = $_GET['customer_id'] ?? null;

try {
    $sql = "
        SELECT r.*, 
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
               c.email AS customer_email,
               s.store_name
        FROM tb_review r
        LEFT JOIN tb_customer c ON r.customer_id = c.customer_id
        LEFT JOIN tb_store s ON r.strore_id = s.store_id
        WHERE 1=1
    ";
    $params = [];
    if ($store_id) {
        $sql .= " AND r.strore_id = ?";
        $params[] = $store_id;
    }
    if ($customer_id) {
        $sql .= " AND r.customer_id = ?";
        $params[] = $customer_id;
    }
    $sql .= " ORDER BY r.review_id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $reviews = $stmt->fetchAll();

    echo json_encode(['status' => 'success', 'data' => $reviews]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


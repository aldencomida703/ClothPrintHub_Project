<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$role = getRole();
$onlyActive = ($role !== 'admin' && $role !== 'owner');

try {
    $whereClause = $onlyActive ? "WHERE s.status = 'Active'" : "";
    $stmt = $conn->query("
        SELECT s.*, 
               o.first_name AS owner_fname, 
               o.last_name AS owner_lname, 
               o.email AS owner_email,
               (SELECT COUNT(*) FROM tb_product WHERE store_id = s.store_id) AS total_products,
               (SELECT COUNT(*) FROM tb_order WHERE store_id = s.store_id) AS total_orders,
               (SELECT ROUND(AVG(CAST(rating AS DECIMAL(3,1))), 1) FROM tb_review WHERE strore_id = s.store_id) AS avg_rating
        FROM tb_store s
        LEFT JOIN tb_owner o ON s.owner_id = o.owner_id
        $whereClause
        ORDER BY s.store_id DESC
    ");
    $stores = $stmt->fetchAll();
    echo json_encode(['status' => 'success', 'data' => $stores]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

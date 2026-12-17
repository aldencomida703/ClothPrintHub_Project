<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/php/auth/auth_helper.php';

$owner = getOwnerInfo($conn);
$storeId = $owner['store_id'] ?? 0;
$storeName = $owner['store_name'] ?? 'My Print Shop';

// Stats for this store
$totalOrders = $conn->prepare("SELECT COUNT(*) FROM tb_order WHERE store_id = ?");
$totalOrders->execute([$storeId]);
$totalOrdersCount = $totalOrders->fetchColumn();

$pendingOrders = $conn->prepare("SELECT COUNT(*) FROM tb_order WHERE store_id = ? AND order_status LIKE '%Pending%'");
$pendingOrders->execute([$storeId]);
$pendingOrdersCount = $pendingOrders->fetchColumn();

$prodOrders = $conn->prepare("SELECT COUNT(*) FROM tb_order WHERE store_id = ? AND (order_status LIKE '%Production%' OR order_status LIKE '%Printing%')");
$prodOrders->execute([$storeId]);
$prodOrdersCount = $prodOrders->fetchColumn();

$completedOrders = $conn->prepare("SELECT COUNT(*) FROM tb_order WHERE store_id = ? AND (order_status LIKE '%Completed%' OR order_status LIKE '%Delivered%')");
$completedOrders->execute([$storeId]);
$completedOrdersCount = $completedOrders->fetchColumn();

$totalProducts = $conn->prepare("SELECT COUNT(*) FROM tb_product WHERE store_id = ?");
$totalProducts->execute([$storeId]);
$totalProductsCount = $totalProducts->fetchColumn();

// Recent orders for this store (grouped by order_id)
$recentStmt = $conn->prepare("
    SELECT o.*, 
           CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
           c.contact_no AS customer_contact,
           GROUP_CONCAT(DISTINCT p.product_name SEPARATOR ', ') AS product_name,
           GROUP_CONCAT(DISTINCT p.printing_method SEPARATOR ', ') AS printing_method,
           SUM(d.quantity) AS total_quantity,
           GROUP_CONCAT(CONCAT(d.size, ' (', d.quantity, ')') SEPARATOR ', ') AS size_summary
    FROM tb_order o
    LEFT JOIN tb_customer c ON o.customer_id = c.customer_id
    LEFT JOIN tb_details d ON o.order_id = d.order_id
    LEFT JOIN tb_product p ON d.product_id = p.product_id
    WHERE o.store_id = ?
    GROUP BY o.order_id
    ORDER BY o.order_id DESC LIMIT 6
");
$recentStmt->execute([$storeId]);
$recentOrders = $recentStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($storeName) ?> - Store Dashboard</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Header -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-speedometer2 text-primary me-2"></i><?= htmlspecialchars($storeName) ?></h2>
            <p class="text-muted mb-0">Merchant store metrics, incoming orders, and quick management links.</p>
        </div>
        <div>
            <span class="badge <?= (($owner['store_status'] ?? '') === 'Active') ? 'bg-success' : 'bg-warning text-dark' ?> px-3 py-2">
                <i class="bi bi-patch-check me-1"></i> Store Status: <?= htmlspecialchars($owner['store_status'] ?? 'Active') ?>
            </span>
        </div>
    </div>

    <?php if (($owner['store_status'] ?? '') === 'Pending Verification'): ?>
        <div class="alert alert-warning d-flex align-items-center mb-4">
            <i class="bi bi-hourglass-split fs-4 me-3"></i>
            <div>
                <strong>Pending Admin Verification:</strong> Your print shop is currently under review by the administrator. It will remain hidden from customers and cannot receive orders until verified.
            </div>
        </div>
    <?php elseif (($owner['store_status'] ?? '') === 'Suspended'): ?>
        <div class="alert alert-danger d-flex align-items-center mb-4">
            <i class="bi bi-slash-circle-fill fs-4 me-3"></i>
            <div>
                <strong>Shop Suspended:</strong> Your print shop is currently suspended and hidden from customers. Please contact the administrator.
            </div>
        </div>
    <?php endif; ?>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small">Total Orders</span>
                        <h3 class="fw-bold mb-0 text-dark"><?= $totalOrdersCount ?></h3>
                        <small class="text-muted"><?= $completedOrdersCount ?> completed</small>
                    </div>
                    <div class="bg-primary-subtle text-primary p-3 rounded-circle fs-3">
                        <i class="bi bi-cart-check"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small">Pending Confirmation</span>
                        <h3 class="fw-bold mb-0 text-warning"><?= $pendingOrdersCount ?></h3>
                        <small class="text-muted">Awaiting review</small>
                    </div>
                    <div class="bg-warning-subtle text-warning p-3 rounded-circle fs-3">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small">In Production</span>
                        <h3 class="fw-bold mb-0 text-info"><?= $prodOrdersCount ?></h3>
                        <small class="text-muted">Printing / Processing</small>
                    </div>
                    <div class="bg-info-subtle text-info p-3 rounded-circle fs-3">
                        <i class="bi bi-gear-wide-connected"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small">Store Catalog</span>
                        <h3 class="fw-bold mb-0 text-success"><?= $totalProductsCount ?> Garments</h3>
                        <small class="text-muted">with printing methods</small>
                    </div>
                    <div class="bg-success-subtle text-success p-3 rounded-circle fs-3">
                        <i class="bi bi-tag-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders Table -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-dark mb-0"><i class="bi bi-cart-check-fill text-primary me-2"></i>Recent Orders</h5>
            <a href="order.php" class="btn btn-sm btn-outline-primary">View All Orders</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Garment Item</th>
                        <th>Print Technique</th>
                        <th>Quantity</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No orders received yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $ro): ?>
                            <tr>
                                <td><span class="badge bg-primary">Order #<?= $ro['order_id'] ?></span></td>
                                <td>
                                    <strong><?= htmlspecialchars($ro['customer_name'] ?? 'Guest Customer') ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars($ro['customer_contact'] ?? '') ?></div>
                                </td>
                                <td><?= htmlspecialchars($ro['product_name'] ?? 'Blank Apparel') ?></td>
                                <td><span class="badge bg-primary-subtle text-primary border"><?= htmlspecialchars($ro['printing_method'] ?? 'Custom Technique') ?></span></td>
                                <td><?= (int)($ro['total_quantity'] ?? 1) ?> pcs <small class="text-muted">(<?= htmlspecialchars($ro['size_summary'] ?: 'M') ?>)</small></td>
                                <td><span class="badge bg-secondary-subtle text-dark border"><?= htmlspecialchars($ro['order_status']) ?></span></td>
                                <td class="text-end">
                                    <a href="order.php" class="btn btn-sm btn-primary">Update Status</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
</body>
</html>

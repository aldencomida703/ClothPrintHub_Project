<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../conn.php';

// Fetch Platform Metrics for Admin Monitoring
$totalStores = $conn->query("SELECT COUNT(*) FROM tb_store")->fetchColumn();
$activeStores = $conn->query("SELECT COUNT(*) FROM tb_store WHERE status = 'Active'")->fetchColumn();
$pendingStores = $conn->query("SELECT COUNT(*) FROM tb_store WHERE status = 'Pending Verification'")->fetchColumn();
$totalOwners = $conn->query("SELECT COUNT(*) FROM tb_owner")->fetchColumn();
$totalCustomers = $conn->query("SELECT COUNT(*) FROM tb_customer")->fetchColumn();
$totalOrders = $conn->query("SELECT COUNT(*) FROM tb_order")->fetchColumn();
$pendingOrders = $conn->query("SELECT COUNT(*) FROM tb_order WHERE order_status LIKE '%Pending%' OR order_status LIKE '%Production%'")->fetchColumn();

// Recent Stores Awaiting Verification
$recentPendingStores = $conn->query("
    SELECT s.*, o.first_name, o.last_name, o.email
    FROM tb_store s
    LEFT JOIN tb_owner o ON s.owner_id = o.owner_id
    WHERE s.status = 'Pending Verification'
    ORDER BY s.store_id DESC
    LIMIT 5
")->fetchAll();

// Recent Platform Orders for Monitoring (grouped by order_id)
$recentOrders = $conn->query("
    SELECT o.order_id, o.order_date, o.order_status,
           c.first_name, c.last_name, s.store_name,
           GROUP_CONCAT(DISTINCT p.product_name SEPARATOR ', ') AS product_name
    FROM tb_order o
    LEFT JOIN tb_customer c ON o.customer_id = c.customer_id
    LEFT JOIN tb_details d ON o.order_id = d.order_id
    LEFT JOIN tb_product p ON d.product_id = p.product_id
    LEFT JOIN tb_store s ON COALESCE(o.store_id, p.store_id) = s.store_id
    GROUP BY o.order_id
    ORDER BY o.order_id DESC
    LIMIT 6
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ClothPrintHub</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-speedometer2 text-primary me-2"></i>Admin Dashboard</h2>
            <p class="text-muted mb-0">Shop verification auditing and system-wide order monitoring.</p>
        </div>
        <div>
            <a href="store.php" class="btn btn-primary shadow-sm"><i class="bi bi-shield-check me-1"></i> Verify Shops</a>
            <a href="order.php" class="btn btn-outline-primary ms-1"><i class="bi bi-cart-check me-1"></i> Monitor Orders</a>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small">Registered Shops</span>
                        <h3 class="fw-bold mb-0 text-dark"><?= $totalStores ?></h3>
                        <small class="text-success"><i class="bi bi-patch-check-fill me-1"></i><?= $activeStores ?> Verified Active</small>
                    </div>
                    <div class="bg-primary-subtle text-primary p-3 rounded-circle fs-3">
                        <i class="bi bi-shop"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small">Pending Verification</span>
                        <h3 class="fw-bold mb-0 text-warning"><?= $pendingStores ?></h3>
                        <small class="text-muted">Awaiting admin review</small>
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
                        <span class="text-muted small">Customers & Merchants</span>
                        <h3 class="fw-bold mb-0 text-info"><?= $totalCustomers ?></h3>
                        <small class="text-muted"><?= $totalOwners ?> Shop Owners</small>
                    </div>
                    <div class="bg-info-subtle text-info p-3 rounded-circle fs-3">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small">Platform Orders</span>
                        <h3 class="fw-bold mb-0 text-success"><?= $totalOrders ?></h3>
                        <small class="text-muted"><?= $pendingOrders ?> In Production</small>
                    </div>
                    <div class="bg-success-subtle text-success p-3 rounded-circle fs-3">
                        <i class="bi bi-cart-check-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Shop Verifications Section -->
    <?php if (!empty($recentPendingStores)): ?>
        <div class="table-card mb-4 border-start border-4 border-warning">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-hourglass-split text-warning me-2"></i>Shops Awaiting Verification</h5>
                    <small class="text-muted">New print shops awaiting administrator audit before opening to customers.</small>
                </div>
                <a href="store.php" class="btn btn-sm btn-warning fw-semibold">Audit All Shops</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Store Name</th>
                            <th>Owner Contact</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th class="text-end">Verification Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentPendingStores as $st): ?>
                            <tr>
                                <td><strong class="text-dark"><?= htmlspecialchars($st['store_name']) ?></strong></td>
                                <td><?= htmlspecialchars($st['first_name'] . ' ' . $st['last_name']) ?> (<?= htmlspecialchars($st['email']) ?>)</td>
                                <td><?= htmlspecialchars($st['location']) ?></td>
                                <td><span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending Verification</span></td>
                                <td class="text-end">
                                    <a href="store.php" class="btn btn-sm btn-primary"><i class="bi bi-shield-check me-1"></i> Review & Approve</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Platform Orders Activity -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-dark mb-0"><i class="bi bi-activity text-primary me-2"></i>Recent Platform Orders</h5>
            <a href="order.php" class="btn btn-sm btn-outline-primary">View Full Orders Audit</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Target Print Shop</th>
                        <th>Apparel Item</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No platform orders recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $ro): ?>
                            <tr>
                                <td><span class="badge bg-primary">Order #<?= $ro['order_id'] ?></span></td>
                                <td><?= htmlspecialchars(($ro['first_name'] ?? '') . ' ' . ($ro['last_name'] ?? 'Guest')) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($ro['store_name'] ?? 'N/A') ?></span></td>
                                <td><?= htmlspecialchars($ro['product_name'] ?? 'Custom Apparel') ?></td>
                                <td><span class="badge bg-secondary-subtle text-dark border"><?= htmlspecialchars($ro['order_status']) ?></span></td>
                                <td class="text-end">
                                    <a href="order.php" class="btn btn-sm btn-outline-info">
                                        <i class="bi bi-eye"></i> View
                                    </a>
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


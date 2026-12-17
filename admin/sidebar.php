<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$adminUser = $_SESSION['user']['username'] ?? 'Administrator';

$badgeAdminOrders = 0;
if (isset($conn)) {
    try {
        $aSt = $conn->query("SELECT COUNT(*) FROM tb_order WHERE order_status = 'Pending'");
        $badgeAdminOrders = (int)$aSt->fetchColumn();
    } catch (Exception $e) {}
}
?>
<div class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="bi bi-printer-fill fs-3"></i>
        </div>
        <h4>Cloth<span class="text-primary">Print</span>Hub</h4>
        <div class="user-info">
            <span class="badge bg-primary text-uppercase px-2 py-1">Admin</span>
            <div class="text-white small fw-bold mt-1"><?= htmlspecialchars($adminUser) ?></div>
            <div style="font-size: 0.72rem; color: #94a3b8;">Verification & Monitoring</div>
        </div>
    </div>

    <div class="flex-grow-1 py-2">
        <div class="sidebar-heading">Overview</div>
        <ul>
            <li>
                <a href="dashboard.php" class="<?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-heading">Shop Verification & Audit</div>
        <ul>
            <li>
                <a href="store.php" class="<?= ($currentPage === 'store.php') ? 'active' : '' ?>">
                    <i class="bi bi-shield-check"></i> <span>Verify & Monitor Shops</span>
                </a>
            </li>
            <li>
                <a href="owner.php" class="<?= ($currentPage === 'owner.php') ? 'active' : '' ?>">
                    <i class="bi bi-person-badge"></i> <span>Shop Owners</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-heading">Orders &amp; Customers</div>
        <ul>
            <li>
                <a href="order.php" class="<?= ($currentPage === 'order.php') ? 'active' : '' ?>">
                    <i class="bi bi-cart-check"></i> <span>Orders Monitoring</span>
                    <?php if ($badgeAdminOrders > 0): ?>
                        <span class="badge bg-warning text-dark rounded-pill ms-auto" style="font-size: 0.72rem;"><?= $badgeAdminOrders ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="customer.php" class="<?= ($currentPage === 'customer.php') ? 'active' : '' ?>">
                    <i class="bi bi-people"></i> <span>Customers Directory</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-heading">Shop Catalogs</div>
        <ul>
            <li>
                <a href="product.php" class="<?= ($currentPage === 'product.php') ? 'active' : '' ?>">
                    <i class="bi bi-tag"></i> <span>Products & Printing Offered</span>
                </a>
            </li>
            <li>
                <a href="review.php" class="<?= ($currentPage === 'review.php') ? 'active' : '' ?>">
                    <i class="bi bi-star"></i> <span>Reviews & Ratings</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-footer">
        <div class="d-flex justify-content-between align-items-center">
            <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-light" title="View Public Storefront">
                <i class="bi bi-box-arrow-up-right me-1"></i> Storefront
            </a>
            <a href="../logout.php" class="btn btn-sm btn-outline-danger" title="Sign Out">
                <i class="bi bi-box-arrow-right me-1"></i> Sign Out
            </a>
        </div>
    </div>
</div>


<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$ownerUser = $_SESSION['user']['username'] ?? 'Store Owner';
$storeName = $_SESSION['user']['details']['store']['store_name'] ?? 'My Print Shop';
$ownerStoreId = $_SESSION['user']['details']['store']['store_id'] ?? 0;

$badgeOwnerOrders = 0;
$badgeOwnerMessages = 0;
$unseenOwnerOrders = 0;
$unseenOwnerMessages = 0;

if ($ownerStoreId && isset($conn)) {
    try {
        $oSt = $conn->prepare("SELECT COUNT(*) FROM tb_order WHERE store_id = ? AND order_status NOT IN ('Completed', 'Delivered', 'Cancelled')");
        $oSt->execute([$ownerStoreId]);
        $badgeOwnerOrders = (int)$oSt->fetchColumn();

        $mSt = $conn->prepare("SELECT COUNT(*) FROM tb_messege WHERE store_id = ? AND sender_type = 'customer'");
        $mSt->execute([$ownerStoreId]);
        $badgeOwnerMessages = (int)$mSt->fetchColumn();

        // If currently viewing orders or messages, mark as seen
        if ($currentPage === 'order.php') {
            $_SESSION['owner_seen_orders_count'] = $badgeOwnerOrders;
        }
        if ($currentPage === 'message.php') {
            $_SESSION['owner_seen_messages_count'] = $badgeOwnerMessages;
        }

        $unseenOwnerOrders = max(0, $badgeOwnerOrders - (int)($_SESSION['owner_seen_orders_count'] ?? 0));
        $unseenOwnerMessages = max(0, $badgeOwnerMessages - (int)($_SESSION['owner_seen_messages_count'] ?? 0));
    } catch (Exception $e) {}
}
?>
<div class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="bi bi-shop fs-3"></i>
        </div>
        <h4>Cloth<span class="text-primary">Print</span>Hub</h4>
        <div class="user-info">
            <span class="badge bg-success text-uppercase px-2 py-1">Store Merchant</span>
            <div class="text-white small fw-bold mt-1 text-truncate" style="max-width: 220px;"><?= htmlspecialchars($storeName) ?></div>
            <div style="font-size: 0.72rem; color: #94a3b8;"><?= htmlspecialchars($ownerUser) ?></div>
        </div>
    </div>

    <div class="flex-grow-1 py-2">
        <div class="sidebar-heading">Store Management</div>
        <ul>
            <li>
                <a href="dashboard.php" class="<?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="store.php" class="<?= ($currentPage === 'store.php') ? 'active' : '' ?>">
                    <i class="bi bi-shop-window"></i> <span>Store Profile</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-heading">Product Catalog</div>
        <ul>
            <li>
                <a href="product.php" class="<?= ($currentPage === 'product.php') ? 'active' : '' ?>">
                    <i class="bi bi-tag"></i> <span>Products & Printing</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-heading">Orders & Clients</div>
        <ul>
            <li>
                <a href="order.php" class="<?= ($currentPage === 'order.php') ? 'active' : '' ?>">
                    <i class="bi bi-cart-check"></i> <span>Orders</span>
                    <?php if ($unseenOwnerOrders > 0): ?>
                        <span class="badge bg-warning text-dark rounded-pill ms-auto" style="font-size: 0.72rem;"><?= $unseenOwnerOrders ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="message.php" class="<?= ($currentPage === 'message.php') ? 'active' : '' ?>">
                    <i class="bi bi-chat-dots"></i> <span>Messages</span>
                    <?php if ($unseenOwnerMessages > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-auto" style="font-size: 0.72rem;"><?= $unseenOwnerMessages ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="review.php" class="<?= ($currentPage === 'review.php') ? 'active' : '' ?>">
                    <i class="bi bi-star"></i> <span>Store Reviews</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-footer">
        <div class="d-flex justify-content-between align-items-center">
            <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-light" title="View Storefront">
                <i class="bi bi-box-arrow-up-right me-1"></i> Storefront
            </a>
            <a href="../logout.php" class="btn btn-sm btn-outline-danger" title="Sign Out">
                <i class="bi bi-box-arrow-right me-1"></i> Sign Out
            </a>
        </div>
    </div>
</div>


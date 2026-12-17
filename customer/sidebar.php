<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$custUser = $_SESSION['user']['username'] ?? 'Customer';
$custName = $_SESSION['user']['details']['customer']['first_name'] ?? $custUser;
$custId = $_SESSION['user']['details']['customer']['customer_id'] ?? 0;

$badgeOrders = 0;
$badgeMessages = 0;
if ($custId && isset($conn)) {
    try {
        $oSt = $conn->prepare("SELECT COUNT(*) FROM tb_order WHERE customer_id = ? AND order_status NOT IN ('Completed', 'Delivered', 'Cancelled')");
        $oSt->execute([$custId]);
        $badgeOrders = (int)$oSt->fetchColumn();

        $mSt = $conn->prepare("SELECT COUNT(*) FROM tb_messege WHERE customer_id = ? AND sender_type = 'owner'");
        $mSt->execute([$custId]);
        $badgeMessages = (int)$mSt->fetchColumn();

        // If currently viewing orders or messages, mark as seen
        if ($currentPage === 'orders.php') {
            $_SESSION['customer_seen_orders_count'] = $badgeOrders;
        }
        if ($currentPage === 'message.php') {
            $_SESSION['customer_seen_messages_count'] = $badgeMessages;
        }

        $unseenOrders = max(0, $badgeOrders - (int)($_SESSION['customer_seen_orders_count'] ?? 0));
        $unseenMessages = max(0, $badgeMessages - (int)($_SESSION['customer_seen_messages_count'] ?? 0));
    } catch (Exception $e) {}
}
?>
<div class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="bi bi-bag-heart fs-3"></i>
        </div>
        <h4>Cloth<span class="text-primary">Print</span>Hub</h4>
        <div class="user-info">
            <span class="badge bg-info text-uppercase px-2 py-1">Customer</span>
            <div class="text-white small fw-bold mt-1 text-truncate" style="max-width: 220px;"><?= htmlspecialchars($custName) ?></div>
            <div style="font-size: 0.72rem; color: #94a3b8;"><?= htmlspecialchars($custUser) ?></div>
        </div>
    </div>

    <div class="flex-grow-1 py-2">
        <div class="sidebar-heading">Shops & Ordering</div>
        <ul>
            <li>
                <a href="dashboard.php" class="<?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>">
                    <i class="bi bi-shop"></i> <span>Print Shops</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-heading">My Orders</div>
        <ul>
            <li>
                <a href="orders.php" class="<?= ($currentPage === 'orders.php') ? 'active' : '' ?>">
                    <i class="bi bi-bag-check"></i> <span>My Orders</span>
                    <?php if (($unseenOrders ?? 0) > 0): ?>
                        <span class="badge bg-primary rounded-pill ms-auto" style="font-size: 0.72rem;"><?= $unseenOrders ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>

        <div class="sidebar-heading">Messages & Feedback</div>
        <ul>
            <li>
                <a href="message.php" class="<?= ($currentPage === 'message.php') ? 'active' : '' ?>">
                    <i class="bi bi-chat-dots"></i> <span>Messages</span>
                    <?php if (($unseenMessages ?? 0) > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-auto" style="font-size: 0.72rem;"><?= $unseenMessages ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="review.php" class="<?= ($currentPage === 'review.php') ? 'active' : '' ?>">
                    <i class="bi bi-star"></i> <span>Store Reviews</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-heading">Account & Profile</div>
        <ul>
            <li>
                <a href="profile.php" class="<?= ($currentPage === 'profile.php') ? 'active' : '' ?>">
                    <i class="bi bi-person-gear"></i> <span>My Profile</span>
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


<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../conn.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Monitoring - Admin</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Order Details Modal (View Only) -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-info-subtle text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-info-circle-fill me-2 text-info"></i>Order Specifications &amp; Design Proof (View Only)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="order_details_content">
                    <div class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm text-info me-2"></div> Loading details...
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Header -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-cart-check text-primary me-2"></i>Orders Monitoring</h2>
            <p class="text-muted mb-0">Platform-wide overview of all customer custom apparel orders and milestones.</p>
        </div>
    </div>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-secondary mb-0">Platform Orders</h5>
            <div class="w-25">
                <input type="text" id="search_order" class="form-control form-control-sm" placeholder="Search orders...">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th class="text-nowrap">Order #</th>
                        <th style="min-width:160px;">Customer</th>
                        <th style="min-width:160px;">Target Print Shop</th>
                        <th style="min-width:190px;">Apparel &amp; Technique</th>
                        <th class="text-nowrap">Total Amount</th>
                        <th style="min-width:140px;">Status</th>
                        <th class="text-nowrap" style="min-width:120px;">Date</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody id="tb_orders"></tbody>
            </table>
        </div>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/order.js"></script>
    <script>
        $(document).ready(function(){
            get_orders();
            $("#search_order").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#tb_orders tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
</body>
</html>

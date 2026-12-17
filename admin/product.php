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
    <title>Products & Printing Offered - Admin Monitoring</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <input type="hidden" id="is_admin_monitoring_view" value="1">

    <!-- View Product Details Modal (Admin Read-Only) -->
    <div class="modal fade" id="viewProductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-tag-fill me-2"></i>Product & Technique Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <span class="text-muted small d-block">Serving Print Shop:</span>
                        <h5 class="fw-bold text-dark mb-0" id="view_prod_store"></h5>
                    </div>
                    <div class="mb-3">
                        <span class="text-muted small d-block">Product Name:</span>
                        <h5 class="fw-bold text-primary mb-0" id="view_prod_name"></h5>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <span class="text-muted small d-block">Category:</span>
                            <span class="badge bg-secondary-subtle text-dark border px-2 py-1" id="view_prod_type"></span>
                        </div>
                        <div class="col-4">
                            <span class="text-muted small d-block">Print Method:</span>
                            <span class="badge bg-primary-subtle text-primary border px-2 py-1" id="view_prod_method"></span>
                        </div>
                        <div class="col-4">
                            <span class="text-muted small d-block">All-In Base Price:</span>
                            <strong class="text-success fs-5" id="view_prod_price"></strong>
                        </div>
                    </div>
                    <div class="mb-3">
                        <span class="text-muted small d-block">Description & Specifications:</span>
                        <div class="p-3 bg-light rounded-3 text-secondary" id="view_prod_desc"></div>
                    </div>
                    <div class="alert alert-secondary py-2 small mb-0 d-flex align-items-center">
                        <i class="bi bi-shield-lock text-primary me-2 fs-5"></i>
                        <span>This product offering and printing method is managed and priced directly by the store merchant. Admins maintain read-only monitoring visibility.</span>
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
            <h2><i class="bi bi-tag text-primary me-2"></i>Products & Printing Offered by Shops</h2>
            <p class="text-muted mb-0">Platform-wide directory to monitor what apparel blanks and printing techniques each verified shop offers.</p>
        </div>
    </div>

    <!-- Table Card -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-secondary mb-0">Offered Products & Printing Directory</h5>
            <div class="w-25">
                <input type="text" id="search_product" class="form-control form-control-sm" placeholder="Search products...">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Product / Apparel Name</th>
                        <th>Category</th>
                        <th>Printing Method</th>
                        <th>Serving Print Shop</th>
                        <th>All-In Price</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody id="tb_products">
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2"></div> Loading products...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/product.js"></script>
    <script>
        $(document).ready(function(){
            get_products();
            $("#search_product").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#tb_products tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
</body>
</html>

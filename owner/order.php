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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incoming Orders - Store Owner</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        .order-design-thumb {
            width: 48px;
            height: 48px;
            object-fit: contain;
            border-radius: 8px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 2px;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .order-design-thumb:hover {
            transform: scale(1.08);
            box-shadow: 0 4px 10px rgba(0,0,0,0.12);
        }
        .design-preview-box {
            background: #f8fafc;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 16px 16px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            text-align: center;
            min-height: 280px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .design-full-img {
            max-width: 100%;
            max-height: 480px;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <input type="hidden" id="owner_store_filter" value="<?= $storeId ?>">

    <!-- Main Header -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-cart-check text-primary me-2"></i>Incoming Store Orders</h2>
            <p class="text-muted mb-0">View customer orders, inspect uploaded design artwork, and update production milestones.</p>
        </div>
    </div>

    <!-- Orders Table Card -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-secondary mb-0">Client Order Records</h5>
            <div class="w-25">
                <input type="text" id="search_order" class="form-control form-control-sm" placeholder="Search orders, customers...">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Apparel & Technique</th>
                        <th>Uploaded Design</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody id="tb_orders">
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div> Loading incoming orders...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 1: VIEW UPLOADED DESIGN -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="viewDesignModal" tabindex="-1" aria-labelledby="viewDesignModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white py-3">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-image fs-4 text-primary me-2"></i>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="design_modal_title">Uploaded Customer Artwork</h5>
                            <small class="text-white-50" id="design_modal_subtitle">Order Artwork Preview</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4 bg-light">
                    <!-- Artwork Display Box -->
                    <div class="design-preview-box mb-3">
                        <img id="design_full_image" src="" alt="Customer Artwork" class="design-full-img" style="display: none;">
                        <div id="no_design_message" class="text-center text-muted" style="display: none;">
                            <i class="bi bi-file-earmark-x display-4 d-block mb-2 text-secondary"></i>
                            <h6 class="fw-bold">No Artwork Uploaded</h6>
                            <p class="small text-muted mb-0">The customer did not attach an artwork file for this order.</p>
                        </div>
                    </div>

                    <!-- File Details & Download -->
                    <div class="p-3 bg-white border rounded shadow-sm d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark" id="design_file_name">Artwork.png</h6>
                            <small class="text-muted" id="design_file_meta">High-resolution customer graphic</small>
                        </div>
                        <a id="btn_download_full_design" href="#" target="_blank" download class="btn btn-primary btn-sm px-3 shadow-sm">
                            <i class="bi bi-download me-1"></i> Download File
                        </a>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 2: ORDER DETAILS MODAL -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-info-subtle text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-info-circle-fill me-2 text-info"></i>Order Summary & Specifications</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="order_details_content">
                    <div class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm text-info me-2"></div> Loading order details...
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 3: UPDATE ORDER STATUS MODAL -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <form id="frm_order_status" onsubmit="event.preventDefault(); update_order_status();">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="bi bi-clock-history me-2"></i>Update Order Milestone</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="status_order_id">
                        <label class="form-label fw-semibold">Order Milestone Status :</label>
                        <select id="status_select" class="form-select mb-3">
                            <option value="Pending">Pending (Awaiting Confirmation)</option>
                            <option value="Artwork Approved">Artwork Approved</option>
                            <option value="In Production">In Production (Printing)</option>
                            <option value="Quality Checked">Quality Checked</option>
                            <option value="Ready for Pickup / Shipping">Ready for Pickup / Shipping</option>
                            <option value="Completed">Completed / Delivered</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>

                        <label class="form-label fw-semibold">Estimated Completion Date (Optional) :</label>
                        <input type="date" id="status_estimated_date" class="form-control mb-3">

                        <label class="form-label fw-semibold">Milestone Remarks / Customer Update :</label>
                        <input type="text" id="status_remarks" class="form-control" placeholder="e.g. Shirts printed, curing under heat press.">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 4: DELETE CONFIRMATION MODAL -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="deletedata" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-trash-fill me-2"></i>Delete Order Record</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="delete_order_id">
                    <p class="mb-0">Are you sure you want to remove this order record? This action cannot be reversed.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="delete_order()">Delete Order</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 5: OWNER EDIT ORDER MODAL (Allowed until before production starts) -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="ownerEditOrderModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Order Specifications #<span id="oeo_order_id_lbl"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="frm_owner_edit_order" enctype="multipart/form-data" onsubmit="event.preventDefault(); submit_owner_edit_order();">
                    <input type="hidden" id="oeo_order_id" name="order_id">
                    <div class="modal-body p-4">
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            <i class="bi bi-exclamation-circle me-1"></i> Orders can be adjusted by the shop <strong>until before production starts</strong>. Once in production, specifications are locked.
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Customer</label>
                                <input type="text" id="oeo_customer_name" class="form-control bg-light" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Apparel Product &amp; Technique <span class="text-danger">*</span></label>
                                <select id="oeo_product_id" name="product_id" class="form-select" onchange="calculate_owner_edit_total()" required>
                                    <!-- Populated dynamically -->
                                </select>
                            </div>
                        </div>

                        <!-- Multi-size Quantity Inputs -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold mb-1">Garment Sizes &amp; Quantities <span class="text-danger">*</span></label>
                            <small class="text-muted d-block mb-2">Adjust pieces per size for this client order:</small>
                            <div class="row g-2 text-center" id="oeo_size_grid">
                                <?php
                                $sizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'];
                                foreach ($sizes as $sz):
                                ?>
                                    <div class="col-6 col-sm-3 col-md">
                                        <div class="p-2 border rounded bg-light">
                                            <span class="fw-bold d-block small mb-1"><?= $sz ?></span>
                                            <input type="hidden" name="size_labels[]" value="<?= $sz ?>">
                                            <input type="number" min="0" value="0"
                                                   name="sizes[]"
                                                   id="oeo_qty_<?= $sz ?>"
                                                   class="form-control form-control-sm text-center oeo-size-input"
                                                   oninput="calculate_owner_edit_total()">
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Artwork Print Placement</label>
                                <select id="oeo_placement" name="placement" class="form-select">
                                    <option value="Center Chest">Center Chest</option>
                                    <option value="Left Chest">Left Chest</option>
                                    <option value="Full Front">Full Front</option>
                                    <option value="Back Center">Back Center</option>
                                    <option value="Back & Front">Back &amp; Front</option>
                                    <option value="Sleeve">Sleeve Print</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Update / Replace Artwork Proof (Optional)</label>
                                <input type="file" name="design_file" class="form-control" accept="image/*,application/pdf,.ai,.psd">
                                <small class="text-muted" id="oeo_current_design_lbl">Current design remains if left blank.</small>
                            </div>
                        </div>

                        <div class="p-3 bg-light rounded-3 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted small">Total Pieces: </span>
                                <strong id="oeo_total_qty" class="text-dark">0 pcs</strong>
                            </div>
                            <div>
                                <span class="text-muted small">Calculated Total: </span>
                                <strong id="oeo_total_cost" class="text-success fs-5">₱0.00</strong>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="btn_owner_save_edit" class="btn btn-warning px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Save Specifications
                        </button>
                    </div>
                </form>
            </div>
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

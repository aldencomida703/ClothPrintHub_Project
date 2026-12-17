<?php
require_once __DIR__ . '/conn.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'customer') {
    header("Location: ../login.php");
    exit();
}

$cust = $_SESSION['user']['details']['customer'] ?? null;
$custId = $cust['customer_id'] ?? 0;

// Fetch verified participating stores for direct modal ordering
$stores = $conn->query("
    SELECT store_id, store_name, location, contact_information 
    FROM tb_store 
    WHERE status = 'Active' 
    ORDER BY store_name ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - ClothPrintHub</title>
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
        .product-box-item {
            cursor: pointer;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
            background: #ffffff;
            transition: all 0.2s ease;
            position: relative;
        }
        .product-box-item:hover {
            border-color: #93c5fd;
            box-shadow: 0 6px 16px rgba(13, 110, 253, 0.08);
            transform: translateY(-2px);
        }
        .product-box-item.selected {
            border-color: #0d6efd;
            background-color: #f0f7ff;
            box-shadow: 0 6px 18px rgba(13, 110, 253, 0.15);
        }
        .product-box-item.selected::after {
            content: "\F26E";
            font-family: "bootstrap-icons";
            position: absolute;
            top: 10px;
            right: 12px;
            font-size: 1.25rem;
            color: #0d6efd;
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-bag-check-fill text-primary me-2"></i>My Custom Print Orders</h2>
            <p class="text-muted mb-0">Track your orders placed across print shops, inspect specifications, and manage requests.</p>
        </div>
        <div>
            <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#placeOrderModal">
                <i class="bi bi-cart-plus me-1"></i> Place New Order
            </button>
        </div>
    </div>

    <!-- Orders Table Card -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-secondary mb-0">My Order Records</h5>
            <div class="w-25">
                <input type="text" id="search_customer_order" class="form-control form-control-sm" placeholder="Search orders, shops...">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Order #</th>
                        <th>Print Shop</th>
                        <th>Apparel &amp; Technique</th>
                        <th>Uploaded Design</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody id="tb_customer_orders">
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div> Loading your orders...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 0: PLACE CUSTOM ORDER MODAL (Interactive Product Boxes & Sizes)     -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="placeOrderModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-cart-plus me-2"></i>Place Custom Apparel Order</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="frm_modal_customer_order" enctype="multipart/form-data" onsubmit="event.preventDefault(); submitModalOrder();">
                    <input type="hidden" name="customer_id" value="<?= $custId ?>">
                    <div class="modal-body p-4">
                        <!-- Step Progress Indicator -->
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom gap-2 flex-wrap" id="modal_step_indicator">
                            <span class="badge rounded-pill px-3 py-2 bg-primary text-white modal-step-pill" data-step="1">1. Apparel &amp; Printing</span>
                            <i class="bi bi-chevron-right text-muted d-none d-sm-inline"></i>
                            <span class="badge rounded-pill px-3 py-2 bg-light text-muted border modal-step-pill" data-step="2">2. Sizes &amp; Quantity</span>
                            <i class="bi bi-chevron-right text-muted d-none d-sm-inline"></i>
                            <span class="badge rounded-pill px-3 py-2 bg-light text-muted border modal-step-pill" data-step="3">3. Upload Design</span>
                            <i class="bi bi-chevron-right text-muted d-none d-sm-inline"></i>
                            <span class="badge rounded-pill px-3 py-2 bg-light text-muted border modal-step-pill" data-step="4">4. Confirmation</span>
                        </div>

                        <!-- STEP 1: Print Shop & Apparel / Printing Method -->
                        <div id="modal_step_1" class="modal-step-pane">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Select Print Shop <span class="text-danger">*</span></label>
                                <select id="modal_store_select" name="store_id" class="form-select form-select-lg" onchange="onModalStorePicked(this.value)" required>
                                    <option value="">-- Choose a Print Shop --</option>
                                    <?php foreach ($stores as $st): ?>
                                        <option value="<?= $st['store_id'] ?>">
                                            <?= htmlspecialchars($st['store_name']) ?> &bull; <?= htmlspecialchars($st['location']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <label class="form-label fw-bold fs-5">Step 1: Choose Apparel &amp; Printing Method <span class="text-danger">*</span></label>
                            <small class="text-muted d-block mb-2">Click on an apparel box below to select your service:</small>
                            <input type="hidden" id="modal_product_id" name="product_id" required>
                            <div id="modal_product_boxes" class="row g-3">
                                <div class="col-12 text-muted py-3">
                                    <i class="bi bi-arrow-up me-1"></i>Select a Print Shop above to see its available apparel offerings &amp; printing services.
                                </div>
                            </div>
                        </div>

                        <!-- STEP 2: Size & Quantity Breakdown -->
                        <div id="modal_step_2" class="modal-step-pane" style="display:none;">
                            <label class="form-label fw-bold fs-5 mb-3">Step 2: Size &amp; Quantity Breakdown <span class="text-danger">*</span></label>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle text-center mb-0 w-100">
                                    <thead class="table-primary">
                                        <tr>
                                            <th style="width: 20%;">Size</th>
                                            <th style="width: 45%;">Quantity (pcs)</th>
                                            <th style="width: 35%;">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody id="modal_size_tbody"></tbody>
                                    <tfoot class="table-light fw-bold">
                                        <tr>
                                            <td class="text-end">Total:</td>
                                            <td><span id="modal_total_pieces">0</span> pcs</td>
                                            <td class="text-success fs-5" id="modal_grand_total">₱0.00</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- STEP 3: Upload Design / Artwork -->
                        <div id="modal_step_3" class="modal-step-pane" style="display:none;">
                            <label class="form-label fw-bold fs-5">Step 3: Upload Custom Artwork &amp; Design</label>
                            <small class="text-muted d-block mb-3">Attach high-resolution graphic (PNG, JPG, PDF, PSD, AI). Optional if you will send it later via chat.</small>
                            <input type="file" id="modal_design_file" name="design_file" accept="image/*,.pdf,.psd,.ai" class="form-control form-control-lg mb-3" onchange="previewModalDesign(this)">
                            <div id="modal_design_preview_wrap" class="design-preview-box" style="display:none; min-height: 180px;">
                                <img id="modal_design_preview_img" src="" alt="Design Preview" style="max-height: 220px; object-fit: contain;">
                                <div id="modal_design_preview_file" class="text-muted small" style="display:none;"></div>
                            </div>
                        </div>

                        <!-- STEP 4: Order Confirmation -->
                        <div id="modal_step_4" class="modal-step-pane" style="display:none;">
                            <label class="form-label fw-bold fs-5 mb-3"><i class="bi bi-check2-circle text-success me-1"></i>Step 4: Order Confirmation</label>
                            <div class="card border bg-light-subtle p-3 rounded-3">
                                <div class="row g-3">
                                    <div class="col-md-6 border-end">
                                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Print Shop</small>
                                        <div class="fw-bold text-dark" id="modal_conf_store">-</div>
                                        <small class="text-muted text-uppercase fw-bold d-block mt-3 mb-1">Apparel &amp; Printing Method</small>
                                        <div class="fw-bold text-primary" id="modal_conf_product">-</div>
                                        <div class="small text-muted" id="modal_conf_method">-</div>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Sizes &amp; Quantities</small>
                                        <div id="modal_conf_sizes" class="mb-2">-</div>
                                        <div class="small fw-semibold text-dark mb-2">Total Pieces: <span id="modal_conf_qty">0</span> pcs</div>
                                        <small class="text-muted text-uppercase fw-bold d-block mt-2 mb-1">Uploaded Design</small>
                                        <div class="small text-dark" id="modal_conf_design">No artwork attached</div>
                                    </div>
                                    <div class="col-12 border-top pt-3 d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-dark fs-5">Total Order Cost:</span>
                                        <span class="fw-bold text-success fs-3" id="modal_conf_total">₱0.00</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between p-3 bg-light">
                        <div>
                            <span class="text-muted small">Total Cost: </span>
                            <strong class="text-primary fs-4 ms-2" id="modal_live_total">₱0.00</strong>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" id="btn_modal_prev" class="btn btn-outline-secondary" style="display:none;" onclick="modalPrevStep()">
                                <i class="bi bi-arrow-left me-1"></i> Back
                            </button>
                            <button type="button" id="btn_modal_next" class="btn btn-primary px-4 fw-semibold" onclick="modalNextStep()">
                                Next <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                            <button type="submit" id="btn_submit_modal_order" class="btn btn-success px-4 fw-semibold shadow-sm" style="display:none;">
                                <i class="bi bi-cart-check me-1"></i> Submit Order
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 1: ORDER DETAILS & SPECIFICATIONS MODAL (Like Shop Incoming Orders) -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-info-subtle text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-info-circle-fill me-2 text-info"></i>Order Summary &amp; Specifications</h5>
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
    <!-- MODAL 2: EDIT ORDER MODAL (For Pending Orders)                             -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="editOrderModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Order Specifications #<span id="eo_order_id_lbl"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="frm_edit_order" enctype="multipart/form-data" onsubmit="event.preventDefault(); submitEditOrder();">
                    <input type="hidden" id="eo_order_id" name="order_id">
                    <div class="modal-body p-4">
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="bi bi-info-circle me-1"></i> You can adjust your garment selection, sizes, quantities, and artwork while the order is <strong>Pending</strong>.
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Print Shop</label>
                                <input type="text" id="eo_store_name" class="form-control bg-light" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Garment / Product Offering <span class="text-danger">*</span></label>
                                <select id="eo_product_id" name="product_id" class="form-select" onchange="calculateEditTotal()" required>
                                    <!-- Populated dynamically -->
                                </select>
                            </div>
                        </div>

                        <!-- Multi-size Quantity Inputs -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold mb-1">Garment Sizes &amp; Quantities <span class="text-danger">*</span></label>
                            <small class="text-muted d-block mb-2">Specify the number of pieces for each required size:</small>
                            <div class="row g-2 text-center" id="eo_size_grid">
                                <?php
                                $sizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'];
                                foreach ($sizes as $idx => $sz):
                                ?>
                                    <div class="col-6 col-sm-3 col-md">
                                        <div class="p-2 border rounded bg-light">
                                            <span class="fw-bold d-block small mb-1"><?= $sz ?></span>
                                            <input type="hidden" name="size_labels[]" value="<?= $sz ?>">
                                            <input type="number" min="0" value="0"
                                                   name="sizes[]"
                                                   id="eo_qty_<?= $sz ?>"
                                                   class="form-control form-control-sm text-center eo-size-input"
                                                   oninput="calculateEditTotal()">
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Replace Artwork Design (Optional)</label>
                                <input type="file" name="design_file" class="form-control" accept="image/*,application/pdf,.ai,.psd">
                                <small class="text-muted" id="eo_current_design_lbl">Current design remains if left blank.</small>
                            </div>
                        </div>

                        <div class="p-3 bg-light rounded-3 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted small">Total Ordered Pieces: </span>
                                <strong id="eo_total_qty" class="text-dark">0 pcs</strong>
                            </div>
                            <div>
                                <span class="text-muted small">Estimated Total: </span>
                                <strong id="eo_total_cost" class="text-success fs-5">₱0.00</strong>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="btn_save_edit_order" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 3: CANCEL CONFIRMATION MODAL                                        -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="cancelOrderModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-trash-fill me-2"></i>Cancel Order Record</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-1">Are you sure you want to cancel and remove <strong>Order #<span id="cancel_order_id_lbl"></span></strong>?</p>
                    <small class="text-muted">This action cannot be undone. Only pending orders can be cancelled.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Order</button>
                    <button type="button" class="btn btn-danger" id="btn_confirm_cancel">
                        <i class="bi bi-trash me-1"></i>Delete Order
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 4: DESIGN VIEWER MODAL (Matching Owner Artwork Modal)               -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="designViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white py-3">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-image fs-4 text-primary me-2"></i>
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Uploaded Artwork — Order #<span id="dv_order_id_lbl"></span></h5>
                            <small class="text-white-50">Order Artwork Preview</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <div class="design-preview-box mb-3">
                        <img id="dv_img" src="" alt="Design" class="design-full-img" style="display:none;">
                        <div id="dv_pdf_msg" class="text-center text-muted" style="display:none;">
                            <i class="bi bi-file-earmark-pdf display-3 text-danger mb-2 d-block"></i>
                            <h6 class="fw-bold">Document / Vector Artwork</h6>
                            <p class="small text-muted mb-2">This design is a PDF or specialized document file.</p>
                            <a id="dv_pdf_link" href="#" target="_blank" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Open / Download File
                            </a>
                        </div>
                    </div>

                    <div class="p-3 bg-white border rounded shadow-sm d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Artwork File</h6>
                            <small id="dv_status_badge" class="text-muted"></small>
                        </div>
                        <a id="dv_download_link" href="#" download class="btn btn-primary btn-sm px-3 shadow-sm">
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

    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script>
        const BASE_URL = '../';
        let cancelTargetId = null;
        let cachedProducts = [];

        function resolveImagePath(path) {
            if (!path) return '';
            if (path.startsWith('http://') || path.startsWith('https://')) return path;
            if (path.startsWith('../')) return path;
            return '../' + path.replace(/^\/+/, '');
        }

        function loadCustomerOrders(){
            $.ajax({
                url: 'php/order/get_orders.php',
                type: 'GET',
                dataType: 'json',
                success: function(res){
                    if(res.status === 'success'){
                        let html = '';
                        if(res.data.length === 0){
                            html = '<tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-cart-x display-5 text-secondary d-block mb-3"></i>You haven\'t placed any custom apparel orders yet. <br><button type="button" class="btn btn-primary btn-sm mt-3" data-bs-toggle="modal" data-bs-target="#placeOrderModal"><i class="bi bi-cart-plus me-1"></i> Place New Order</button></td></tr>';
                        } else {
                            res.data.forEach(function(o){
                                let st = o.order_status || 'Pending';
                                let designStatus = o.design_status || '';

                                // Status badge colour (matching owner portal styling)
                                let badgeClass = 'bg-secondary';
                                if (st.indexOf('Pending') !== -1) badgeClass = 'bg-warning text-dark';
                                else if (st.indexOf('Approved') !== -1) badgeClass = 'bg-info text-dark';
                                else if (st.indexOf('Production') !== -1 || st.indexOf('Printing') !== -1) badgeClass = 'bg-primary';
                                else if (st.indexOf('Completed') !== -1 || st.indexOf('Delivered') !== -1) badgeClass = 'bg-success';
                                else if (st.indexOf('Cancelled') !== -1) badgeClass = 'bg-danger';

                                let total = o.total_estimated_cost ? '₱' + parseFloat(o.total_estimated_cost).toFixed(2) : 'N/A';

                                // Uploaded artwork cell (matching shop incoming orders style)
                                let artworkHtml = '';
                                if (o.design_file) {
                                    let imgUrl = resolveImagePath(o.design_file);
                                    let fileName = o.design_file.split('/').pop();

                                    artworkHtml = `
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="${imgUrl}" alt="Design Thumbnail" class="order-design-thumb" onclick="viewDesign(${o.order_id}, '${escapeHtml(o.design_file)}', '${escapeHtml(designStatus)}')" title="Click to view full design">
                                            <div>
                                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 fw-semibold" style="font-size: 0.74rem;" onclick="viewDesign(${o.order_id}, '${escapeHtml(o.design_file)}', '${escapeHtml(designStatus)}')">
                                                    <i class="bi bi-eye me-1"></i> View Design
                                                </button>
                                                <div class="small text-muted text-truncate mt-1" style="max-width: 120px;" title="${fileName}">${fileName}</div>
                                            </div>
                                        </div>
                                    `;
                                } else {
                                    artworkHtml = `
                                        <div>
                                            <span class="badge bg-light text-muted border">No design uploaded</span>
                                            <div class="mt-1">
                                                <a href="message.php?store_id=${o.store_id}" class="btn btn-xs btn-outline-warning py-0 px-2" style="font-size:0.72rem;">
                                                    <i class="bi bi-upload me-1"></i>Send Design
                                                </a>
                                            </div>
                                        </div>
                                    `;
                                }

                                // Actions: strictly [View, Edit, Message, Rate, Delete]
                                let editBtn = '';
                                let cancelBtn = '';
                                if (st === 'Pending') {
                                    editBtn = `
                                        <button class="btn btn-outline-primary" title="Edit Order Details"
                                                onclick="openEditOrderModal(${o.order_id})">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>`;
                                    cancelBtn = `
                                        <button class="btn btn-outline-danger" title="Delete / Cancel Order"
                                                onclick="confirmCancel(${o.order_id})">
                                            <i class="bi bi-trash"></i>
                                        </button>`;
                                } else {
                                    editBtn = `
                                        <button class="btn btn-outline-secondary" disabled title="In Production - Locked">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>`;
                                    cancelBtn = `
                                        <button class="btn btn-outline-secondary" disabled title="In Production - Locked">
                                            <i class="bi bi-trash"></i>
                                        </button>`;
                                }

                                let qtyDisplay = o.total_quantity ? (o.total_quantity + ' pcs') : ((o.quantity || 1) + ' pcs');
                                let sizeBadge = o.size_summary_list ? 
                                    `<span class="badge bg-secondary-subtle text-dark border ms-1">${escapeHtml(o.size_summary_list)}</span>` : 
                                    (o.size ? `<span class="badge bg-secondary-subtle text-dark border ms-1">${escapeHtml(o.size)}</span>` : '');

                                html += `
                                    <tr>
                                        <td class="text-nowrap"><strong class="text-dark">#${o.order_id}</strong></td>
                                        <td style="min-width: 170px;">
                                            <div class="fw-semibold text-dark">${escapeHtml(o.store_name)}</div>
                                            <small class="text-muted"><i class="bi bi-geo-alt me-1"></i>${escapeHtml(o.store_location || '')}</small>
                                        </td>
                                        <td style="min-width: 200px;">
                                            <div class="fw-semibold text-dark">${escapeHtml(o.product_name || 'Custom Garment')}</div>
                                            <small class="text-muted"><i class="bi bi-palette text-primary me-1"></i>${escapeHtml(o.printing_method || 'Direct-to-Film (DTF)')}</small>
                                        </td>
                                        <td style="min-width: 160px;">${artworkHtml}</td>
                                        <td class="text-nowrap"><strong class="text-success">${total}</strong></td>
                                        <td style="min-width: 160px;">
                                            <span class="badge ${badgeClass} mb-1">${escapeHtml(st)}</span>
                                            <div class="small text-muted text-truncate" style="max-width: 150px;" title="${escapeHtml(o.current_tracking || st)}">
                                                <i class="bi bi-clock-history"></i> ${escapeHtml(o.current_tracking || st)}
                                            </div>
                                        </td>
                                        <td class="text-nowrap"><small class="text-muted">${o.order_date ? o.order_date.substring(0, 10) : ''}</small></td>
                                        <td class="text-end text-nowrap">
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-info" title="View Order Summary" onclick="view_order_details(${o.order_id})">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                ${editBtn}
                                                <a href="message.php?store_id=${o.store_id}" class="btn btn-outline-success" title="Chat with Print Shop">
                                                    <i class="bi bi-chat-dots"></i>
                                                </a>
                                                <a href="review.php?order_id=${o.order_id}" class="btn btn-outline-warning" title="Rate Store">
                                                    <i class="bi bi-star"></i>
                                                </a>
                                                ${cancelBtn}
                                            </div>
                                        </td>
                                    </tr>
                                `;
                            });
                        }
                        $("#tb_customer_orders").html(html);
                    }
                }
            });
        }

        // =========================================================================
        // VIEW ORDER SUMMARY & SPECIFICATIONS (Like Shop Order Details)
        // =========================================================================
        function view_order_details(order_id) {
            $.ajax({
                url: 'php/order/get_single_order.php',
                type: 'GET',
                data: { id: order_id },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        let o = res.data.order;
                        let trk = res.data.tracking || [];
                        let ds = res.data.design;
                        let items = res.data.items || [];

                        let suspendedNotice = (o.store_status === 'Suspended' || o.order_status === 'Suspended') ? `
                            <div class="alert alert-danger py-2 mb-3 small d-flex align-items-center">
                                <i class="bi bi-exclamation-octagon-fill fs-5 me-2"></i>
                                <div>
                                    <strong>Shop Suspended:</strong> This print shop is currently suspended by the administrator. Active orders are paused.
                                </div>
                            </div>
                        ` : '';

                        let estDateNotice = o.formatted_estimated_date ? `
                            <div class="alert alert-warning py-2 mb-3 small d-flex align-items-center">
                                <i class="bi bi-calendar-event text-warning fs-5 me-2"></i>
                                <div>
                                    <strong>Estimated Completion Date:</strong> ${escapeHtml(o.formatted_estimated_date)}
                                </div>
                            </div>
                        ` : '';

                        let designHtml = '<span class="text-muted">No artwork attached</span>';
                        if (ds && ds.file_path) {
                            let fullUrl = resolveImagePath(ds.file_path);
                            let fileName = ds.file_path.split('/').pop();
                            designHtml = `
                                <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border">
                                    <img src="${fullUrl}" alt="Design Preview" class="rounded border p-1" style="width: 75px; height: 75px; object-fit: contain; background: #fff; cursor: pointer;" onclick="viewDesign(${o.order_id}, '${escapeHtml(ds.file_path)}', '${escapeHtml(ds.approval_status || '')}')" title="Click to view full design">
                                    <div>
                                        <strong class="d-block text-dark small text-truncate" style="max-width: 240px;">${escapeHtml(fileName)}</strong>
                                        <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 mt-1 me-1" onclick="viewDesign(${o.order_id}, '${escapeHtml(ds.file_path)}', '${escapeHtml(ds.approval_status || '')}')">
                                            <i class="bi bi-eye me-1"></i> View Full Design
                                        </button>
                                        <a href="${fullUrl}" target="_blank" download class="btn btn-xs btn-primary py-0 px-2 mt-1">
                                            <i class="bi bi-download me-1"></i> Download
                                        </a>
                                    </div>
                                </div>
                            `;
                        }

                        // Build itemized table of all ordered items for this order number
                        let itemsTableRows = '';
                        if (items.length > 0) {
                            items.forEach(function(it){
                                let base = parseFloat(it.base_price || 0);
                                let q = parseInt(it.quantity || 0);
                                let sub = base * q;
                                itemsTableRows += `
                                    <tr>
                                        <td>${escapeHtml(it.product_name)} (${escapeHtml(it.garment_type)})</td>
                                        <td>${escapeHtml(it.printing_method || 'Direct-to-Film (DTF)')}</td>
                                        <td class="text-center"><span class="badge bg-secondary-subtle text-dark border">${escapeHtml(it.size)}</span></td>
                                        <td class="text-center fw-bold">${q}</td>
                                        <td class="text-end">₱${base.toFixed(2)}</td>
                                        <td class="text-end text-success fw-bold">₱${sub.toFixed(2)}</td>
                                    </tr>
                                `;
                            });
                        } else {
                            itemsTableRows = `
                                <tr>
                                    <td>${escapeHtml(o.product_name)} (${escapeHtml(o.garment_type)})</td>
                                    <td>${escapeHtml(o.printing_method || 'N/A')}</td>
                                    <td class="text-center">${escapeHtml(o.size || 'M')}</td>
                                    <td class="text-center fw-bold">${o.quantity || 1}</td>
                                    <td class="text-end">₱${parseFloat(o.base_price || 0).toFixed(2)}</td>
                                    <td class="text-end text-success fw-bold">₱${parseFloat(o.total_estimated_cost || 0).toFixed(2)}</td>
                                </tr>
                            `;
                        }

                        // Milestone history with update timestamps
                        let trkRowsHtml = '';
                        if (trk.length > 0) {
                            trkRowsHtml = trk.map(t => {
                                let dateStr = t.formatted_date || (t.updated_at ? t.updated_at : 'Initial');
                                return `
                                    <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                                        <div>
                                            <span class="badge bg-success-subtle text-success border me-2"><i class="bi bi-check2-circle"></i> Milestone</span>
                                            <strong class="text-dark">${escapeHtml(t.status)}</strong>
                                        </div>
                                        <small class="text-muted"><i class="bi bi-clock me-1"></i>${escapeHtml(dateStr)}</small>
                                    </li>
                                `;
                            }).join('');
                        } else {
                            trkRowsHtml = '<li class="list-group-item text-muted py-2">No milestone history logged yet.</li>';
                        }

                        let html = `
                            <div class="row g-3">
                                ${suspendedNotice}
                                ${estDateNotice}
                                <div class="col-md-6 border-end">
                                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-cart me-1"></i>Order Information</h6>
                                    <p class="mb-1"><strong>Order ID:</strong> #${o.order_id}</p>
                                    <p class="mb-1"><strong>Date:</strong> ${escapeHtml(o.order_date || 'N/A')}</p>
                                    <p class="mb-1"><strong>Status:</strong> <span class="badge bg-primary">${escapeHtml(o.order_status || 'Pending')}</span></p>
                                    <p class="mb-1"><strong>Print Shop:</strong> ${escapeHtml(o.store_name)} (${escapeHtml(o.store_location || '')})</p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-shop me-1"></i>Print Shop Contact</h6>
                                    <p class="mb-1"><strong>Shop Name:</strong> ${escapeHtml(o.store_name)}</p>
                                    <p class="mb-1"><strong>Location:</strong> ${escapeHtml(o.store_location || 'N/A')}</p>
                                    <p class="mb-1"><strong>Contact:</strong> ${escapeHtml(o.store_contact || 'N/A')}</p>
                                </div>
                                <div class="col-12"><hr class="my-1"></div>
                                <div class="col-12">
                                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-image me-1"></i>Uploaded Design Artwork</h6>
                                    ${designHtml}
                                </div>
                                <div class="col-12"><hr class="my-1"></div>
                                <div class="col-12">
                                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-tag me-1"></i>Ordered Items &amp; Sizes (Order #${o.order_id})</h6>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm align-middle mb-0">
                                            <thead class="table-light text-center">
                                                <tr>
                                                    <th class="text-start">Garment Item</th>
                                                    <th>Printing Technique</th>
                                                    <th>Size</th>
                                                    <th>Qty</th>
                                                    <th class="text-end">Base Price</th>
                                                    <th class="text-end">Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${itemsTableRows}
                                            </tbody>
                                            <tfoot class="table-light fw-bold">
                                                <tr>
                                                    <td colspan="3" class="text-end">Total Across All Sizes:</td>
                                                    <td class="text-center">${o.total_quantity || 1} pcs</td>
                                                    <td colspan="2" class="text-end text-success fs-5">₱${parseFloat(o.total_estimated_cost || 0).toFixed(2)}</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-12"><hr class="my-1"></div>
                                <div class="col-12">
                                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-clock-history me-1"></i>Milestone Progress</h6>
                                    <ul class="list-group list-group-flush border rounded p-2">
                                        ${trkRowsHtml}
                                    </ul>
                                </div>
                            </div>
                        `;
                        $("#order_details_content").html(html);
                        new bootstrap.Modal(document.getElementById('detailsModal')).show();
                    } else {
                        alert(res.message);
                    }
                },
                error: function() {
                    alert('Error loading order summary.');
                }
            });
        }

        // =========================================================================
        // EDIT ORDER (Only available for Pending status)
        // =========================================================================
        function openEditOrderModal(orderId) {
            $.ajax({
                url: 'php/order/get_single_order.php',
                type: 'GET',
                data: { id: orderId },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        let o = res.data.order;
                        if (o.order_status !== 'Pending') {
                            alert('Orders can only be edited while Pending.');
                            return;
                        }

                        $('#eo_order_id').val(o.order_id);
                        $('#eo_order_id_lbl').text(o.order_id);
                        $('#eo_store_name').val(o.store_name);

                        // Populate Products
                        cachedProducts = res.data.products || [];
                        let pOptions = '';
                        cachedProducts.forEach(function(p) {
                            let selected = (p.product_id == o.product_id) ? 'selected' : '';
                            pOptions += `<option value="${p.product_id}" data-price="${p.base_price}" ${selected}>
                                ${escapeHtml(p.product_name)} (${escapeHtml(p.garment_type)} • ${escapeHtml(p.printing_method)}) - ₱${parseFloat(p.base_price).toFixed(2)}
                            </option>`;
                        });
                        $('#eo_product_id').html(pOptions);

                        // Reset all size inputs
                        $('.eo-size-input').val(0);

                        // Populate existing quantities from items
                        let items = res.data.items || [];
                        items.forEach(function(it) {
                            let input = $(`#eo_qty_${it.size}`);
                            if (input.length) {
                                input.val(parseInt(it.quantity) || 0);
                            }
                        });

                        // Design preview note
                        let ds = res.data.design;
                        if (ds && ds.file_path) {
                            $('#eo_current_design_lbl').html(`Current file: <a href="${resolveImagePath(ds.file_path)}" target="_blank">${ds.file_path.split('/').pop()}</a>`);
                        } else {
                            $('#eo_current_design_lbl').text('No design file currently uploaded.');
                        }

                        calculateEditTotal();
                        new bootstrap.Modal(document.getElementById('editOrderModal')).show();
                    } else {
                        alert(res.message);
                    }
                },
                error: function() {
                    alert('Error loading order details.');
                }
            });
        }

        function calculateEditTotal() {
            let selectedOpt = $('#eo_product_id option:selected');
            let unitPrice = parseFloat(selectedOpt.data('price')) || 0;

            let totalQty = 0;
            $('.eo-size-input').each(function() {
                let v = parseInt($(this).val()) || 0;
                if (v > 0) totalQty += v;
            });

            let totalCost = unitPrice * totalQty;
            $('#eo_total_qty').text(totalQty + ' pcs');
            $('#eo_total_cost').text('₱' + totalCost.toFixed(2));
        }

        function submitEditOrder() {
            let totalQty = 0;
            $('.eo-size-input').each(function() {
                let v = parseInt($(this).val()) || 0;
                if (v > 0) totalQty += v;
            });

            if (totalQty === 0) {
                alert('Please enter a quantity for at least one size.');
                return;
            }

            let btn = $('#btn_save_edit_order');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving…');

            let fd = new FormData(document.getElementById('frm_edit_order'));

            $.ajax({
                url: 'php/order/update_order.php',
                type: 'POST',
                data: fd,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Save Changes');
                    if (res.status === 'success') {
                        bootstrap.Modal.getInstance(document.getElementById('editOrderModal')).hide();
                        alert(res.message);
                        loadCustomerOrders();
                    } else {
                        alert(res.message);
                    }
                },
                error: function(xhr, status, error) {
                    btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Save Changes');
                    alert('Error updating order: ' + (error || 'Network error'));
                }
            });
        }

        // =========================================================================
        // VIEW DESIGN MODAL
        // =========================================================================
        function viewDesign(orderId, filePath, approvalStatus){
            $('#dv_order_id_lbl').text(orderId);
            let isImage = /\.(jpg|jpeg|png|gif|webp)$/i.test(filePath);
            let fullUrl = resolveImagePath(filePath);
            $('#dv_download_link').attr('href', fullUrl);
            $('#dv_status_badge').html(approvalStatus ?
                `<span class="badge bg-secondary-subtle text-dark border">Approval: ${escapeHtml(approvalStatus)}</span>` : '');
            if(isImage){
                $('#dv_img').attr('src', fullUrl).show();
                $('#dv_pdf_msg').hide();
            } else {
                $('#dv_img').hide();
                $('#dv_pdf_link').attr('href', fullUrl);
                $('#dv_pdf_msg').show();
            }
            new bootstrap.Modal(document.getElementById('designViewModal')).show();
        }

        // =========================================================================
        // CANCEL ORDER
        // =========================================================================
        function confirmCancel(orderId){
            cancelTargetId = orderId;
            $('#cancel_order_id_lbl').text(orderId);
            new bootstrap.Modal(document.getElementById('cancelOrderModal')).show();
        }

        $('#btn_confirm_cancel').on('click', function(){
            if(!cancelTargetId) return;
            let btn = $(this);
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Cancelling…');
            $.ajax({
                url: 'php/order/delete_order.php',
                type: 'POST',
                data: { order_id: cancelTargetId },
                dataType: 'json',
                success: function(res){
                    btn.prop('disabled', false).html('<i class="bi bi-trash me-1"></i>Delete Order');
                    bootstrap.Modal.getInstance(document.getElementById('cancelOrderModal')).hide();
                    if(res.status === 'success'){
                        loadCustomerOrders();
                    } else {
                        alert(res.message);
                    }
                },
                error: function(){
                    btn.prop('disabled', false).html('<i class="bi bi-trash me-1"></i>Delete Order');
                    alert('Request failed. Please try again.');
                }
            });
        });

        // =========================================================================
        // DIRECT MODAL ORDERING FUNCTIONS (Step-by-Step Wizard)
        // =========================================================================
        let modalCurrentPrice = 0;
        let modalCurrentStep = 1;
        let modalSelectedProductData = null;
        const MODAL_SIZES = ['XS','S','M','L','XL','2XL','3XL'];

        function modalGoToStep(step) {
            modalCurrentStep = step;
            $(".modal-step-pane").hide();
            $(`#modal_step_${step}`).show();

            $(".modal-step-pill").each(function() {
                let s = parseInt($(this).data('step'), 10);
                if (s === step) {
                    $(this).removeClass('bg-light text-muted border bg-success').addClass('bg-primary text-white');
                } else if (s < step) {
                    $(this).removeClass('bg-light text-muted border bg-primary').addClass('bg-success text-white');
                } else {
                    $(this).removeClass('bg-primary bg-success text-white').addClass('bg-light text-muted border');
                }
            });

            $("#btn_modal_prev").toggle(step > 1);
            $("#btn_modal_next").toggle(step < 4);
            $("#btn_submit_modal_order").toggle(step === 4);

            if (step === 4) {
                populateModalConfirmation();
            }
        }

        function modalNextStep() {
            if (modalCurrentStep === 1) {
                if (!$("#modal_store_select").val() || !$("#modal_product_id").val()) {
                    alert("Please select a print shop and choose an apparel & printing method box.");
                    return;
                }
            } else if (modalCurrentStep === 2) {
                let hasQty = false;
                $(".modal-size-qty-input").each(function() {
                    if ((parseInt($(this).val()) || 0) > 0) hasQty = true;
                });
                if (!hasQty) {
                    alert("Please enter a quantity for at least one size.");
                    return;
                }
            }
            if (modalCurrentStep < 4) {
                modalGoToStep(modalCurrentStep + 1);
            }
        }

        function modalPrevStep() {
            if (modalCurrentStep > 1) {
                modalGoToStep(modalCurrentStep - 1);
            }
        }

        function previewModalDesign(input) {
            if (input.files && input.files[0]) {
                let file = input.files[0];
                if (file.type.startsWith('image/')) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $("#modal_design_preview_img").attr('src', e.target.result).show();
                        $("#modal_design_preview_file").hide();
                        $("#modal_design_preview_wrap").show();
                    };
                    reader.readAsDataURL(file);
                } else {
                    $("#modal_design_preview_img").hide();
                    $("#modal_design_preview_file").html(`<i class="bi bi-file-earmark-check fs-2 text-primary d-block mb-1"></i><strong>${escapeHtml(file.name)}</strong>`).show();
                    $("#modal_design_preview_wrap").show();
                }
            } else {
                $("#modal_design_preview_wrap").hide();
            }
        }

        function populateModalConfirmation() {
            $("#modal_conf_store").text($("#modal_store_select option:selected").text().trim());
            if (modalSelectedProductData) {
                $("#modal_conf_product").text(`${modalSelectedProductData.product_name} (${modalSelectedProductData.garment_type})`);
                $("#modal_conf_method").text(`${modalSelectedProductData.printing_method || 'Direct-to-Film (DTF)'} • ₱${parseFloat(modalSelectedProductData.base_price).toFixed(2)} / pc`);
            }

            let sizeBadges = '';
            let totalPcs = 0;
            $(".modal-size-qty-input").each(function() {
                let q = parseInt($(this).val()) || 0;
                if (q > 0) {
                    totalPcs += q;
                    sizeBadges += `<span class="badge bg-secondary-subtle text-dark border me-1 mb-1">${$(this).data('size')}: ${q} pcs</span>`;
                }
            });
            $("#modal_conf_sizes").html(sizeBadges || '-');
            $("#modal_conf_qty").text(totalPcs);

            let fileInput = document.getElementById('modal_design_file');
            if (fileInput && fileInput.files && fileInput.files[0]) {
                $("#modal_conf_design").html(`<i class="bi bi-image text-primary me-1"></i><strong>${escapeHtml(fileInput.files[0].name)}</strong>`);
            } else {
                $("#modal_conf_design").text('No artwork attached');
            }

            $("#modal_conf_total").text($("#modal_live_total").text());
        }

        function onModalStorePicked(storeId){
            if(!storeId){
                $("#modal_product_boxes").html('<div class="col-12 text-muted py-3"><i class="bi bi-arrow-up me-1"></i>Select a Print Shop above to see its available apparel offerings &amp; printing services.</div>');
                $("#modal_product_id").val('');
                modalSelectedProductData = null;
                resetModalSizeTable();
                return;
            }

            $("#modal_product_boxes").html('<div class="col-12 text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div> Loading apparel options...</div>');
            $.ajax({
                url: 'php/product/get_products.php',
                type: 'GET',
                data: { store_id: storeId },
                dataType: 'json',
                success: function(res){
                    if(res.status === 'success'){
                        let products = res.data;
                        if(!products || products.length === 0){
                            $("#modal_product_boxes").html('<div class="col-12 text-muted py-3"><i class="bi bi-exclamation-circle text-warning me-1"></i> This store has not listed any product offerings yet.</div>');
                            resetModalSizeTable();
                            return;
                        }

                        window._modalProductsMap = {};
                        let html = '';
                        products.forEach(function(p){
                            window._modalProductsMap[p.product_id] = p;
                            let method = p.printing_method || 'Direct-to-Film (DTF)';
                            let price = parseFloat(p.base_price).toFixed(2);
                            html += `
                                <div class="col-md-6 col-lg-4">
                                    <div class="product-box-item modal-prod-card" data-id="${p.product_id}" data-price="${p.base_price}" onclick="selectModalProduct(${p.product_id}, ${p.base_price})">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="fw-bold text-dark mb-0">${escapeHtml(p.product_name)}</h6>
                                        </div>
                                        <div class="mb-2">
                                            <span class="badge bg-secondary-subtle text-dark border me-1">${escapeHtml(p.garment_type)}</span>
                                            <span class="badge bg-primary-subtle text-primary border"><i class="bi bi-palette me-1"></i>${escapeHtml(method)}</span>
                                        </div>
                                        <div class="small text-muted mb-2 text-truncate" title="${escapeHtml(p.description || '')}">${escapeHtml(p.description || 'Quality blank apparel with custom printing.')}</div>
                                        <div class="fw-bold text-success fs-5">₱${price} <span class="text-muted fw-normal small" style="font-size:0.75rem;">/ piece</span></div>
                                    </div>
                                </div>
                            `;
                        });
                        $("#modal_product_boxes").html(html);
                        resetModalSizeTable();
                    }
                }
            });
        }

        function selectModalProduct(prodId, price){
            $("#modal_product_id").val(prodId);
            modalSelectedProductData = (window._modalProductsMap && window._modalProductsMap[prodId]) ? window._modalProductsMap[prodId] : null;
            $(".modal-prod-card").removeClass('selected');
            $(`.modal-prod-card[data-id="${prodId}"]`).addClass('selected');

            modalCurrentPrice = parseFloat(price) || 0;
            let rows = '';
            MODAL_SIZES.forEach(function(sz){
                rows += `
                    <tr>
                        <td><strong>${sz}</strong></td>
                        <td>
                            <input type="number" class="form-control form-control-sm text-center modal-size-qty-input"
                                   name="sizes[]" data-size="${sz}" data-price="${modalCurrentPrice}"
                                   min="0" value="0" oninput="recalcModalSizeTable()">
                            <input type="hidden" name="size_labels[]" value="${sz}">
                        </td>
                        <td class="modal-subtotal-cell text-muted">₱0.00</td>
                    </tr>`;
            });
            $("#modal_size_tbody").html(rows);
            recalcModalSizeTable();
        }

        function resetModalSizeTable(){
            modalCurrentPrice = 0;
            $("#modal_size_tbody").html('');
            $("#modal_total_pieces").text('0');
            $("#modal_grand_total").text('₱0.00');
            $("#modal_live_total").text('₱0.00');
        }

        function recalcModalSizeTable(){
            let totalPcs = 0;
            let grandTotal = 0;

            $(".modal-size-qty-input").each(function(){
                let qty = parseInt($(this).val()) || 0;
                if(qty < 0){ $(this).val(0); qty = 0; }
                let price = parseFloat($(this).data('price')) || 0;
                let subtotal = qty * price;
                totalPcs += qty;
                grandTotal += subtotal;
                $(this).closest('tr').find('.modal-subtotal-cell').text(subtotal > 0 ? '₱' + subtotal.toLocaleString('en-US',{minimumFractionDigits:2}) : '₱0.00');
            });

            $("#modal_total_pieces").text(totalPcs);
            $("#modal_grand_total").text('₱' + grandTotal.toLocaleString('en-US',{minimumFractionDigits:2}));
            $("#modal_live_total").text('₱' + grandTotal.toLocaleString('en-US',{minimumFractionDigits:2}));
        }

        function submitModalOrder(){
            let storeId = $("#modal_store_select").val();
            let prodId  = $("#modal_product_id").val();

            if(!storeId || !prodId){
                alert("Please select a print shop and choose an apparel offering from the boxes.");
                return;
            }

            let hasQty = false;
            $(".modal-size-qty-input").each(function(){
                if((parseInt($(this).val()) || 0) > 0) hasQty = true;
            });

            if(!hasQty){
                alert("Please enter a quantity for at least one size.");
                return;
            }

            let btn = $("#btn_submit_modal_order");
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Submitting...');

            let formData = new FormData(document.getElementById("frm_modal_customer_order"));

            $.ajax({
                url: 'php/order/create_order.php',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(res){
                    btn.prop('disabled', false).html('<i class="bi bi-cart-check me-1"></i>Submit Custom Order');
                    if(res.status === 'success'){
                        alert(res.message);
                        bootstrap.Modal.getInstance(document.getElementById('placeOrderModal')).hide();
                        document.getElementById("frm_modal_customer_order").reset();
                        $("#modal_design_preview_wrap").hide();
                        resetModalSizeTable();
                        modalGoToStep(1);
                        $("#modal_product_boxes").html('<div class="col-12 text-muted py-3"><i class="bi bi-arrow-up me-1"></i>Select a Print Shop above to see its available apparel offerings &amp; printing services.</div>');
                        loadCustomerOrders();
                    } else {
                        alert(res.message);
                    }
                },
                error: function(){
                    btn.prop('disabled', false).html('<i class="bi bi-cart-check me-1"></i>Submit Custom Order');
                    alert("Order submission encountered an error. Please try again.");
                }
            });
        }

        function escapeHtml(s){
            if(!s) return '';
            return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        $(document).ready(function(){
            loadCustomerOrders();
            $('#placeOrderModal').on('show.bs.modal', function(){
                modalGoToStep(1);
            });
            $("#search_customer_order").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#tb_customer_orders tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
</body>
</html>

<?php
require_once __DIR__ . '/conn.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'customer') {
    header("Location: ../login.php");
    exit();
}

$cust = $_SESSION['user']['details']['customer'] ?? null;
$custId = $cust['customer_id'] ?? 0;
$custName = $cust ? ($cust['first_name'] . ' ' . $cust['last_name']) : ($_SESSION['user']['username'] ?? 'Customer');

// 1. Fetch active verified stores
$stores = $conn->query("
    SELECT s.*, 
           (SELECT COUNT(*) FROM tb_product WHERE store_id = s.store_id) AS total_products,
           (SELECT ROUND(AVG(CAST(rating AS DECIMAL(3,1))), 1) FROM tb_review WHERE strore_id = s.store_id) AS avg_rating
    FROM tb_store s
    WHERE s.status = 'Active'
    ORDER BY s.store_id DESC
")->fetchAll();

// 2. Fetch recent orders for this customer (grouped by order_id)
$myActiveOrders = [];
if ($custId) {
    $stmt = $conn->prepare("
        SELECT o.order_id, o.customer_id, o.store_id, o.order_date, o.order_status, o.estimated_date,
               s.store_name, s.location AS store_location,
               GROUP_CONCAT(DISTINCT p.product_name SEPARATOR ', ') AS product_name,
               SUM(CAST(d.quantity AS UNSIGNED)) AS total_quantity,
               SUM(CAST(p.base_price AS DECIMAL(10,2)) * CAST(d.quantity AS UNSIGNED)) AS total_cost
        FROM tb_order o
        LEFT JOIN tb_store s ON o.store_id = s.store_id
        LEFT JOIN tb_details d ON o.order_id = d.order_id
        LEFT JOIN tb_product p ON d.product_id = p.product_id
        WHERE o.customer_id = ?
        GROUP BY o.order_id
        ORDER BY o.order_id DESC LIMIT 4
    ");
    $stmt->execute([$custId]);
    $myActiveOrders = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - ClothPrintHub</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        .store-card {
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid rgba(0,0,0,0.06);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .store-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .store-avatar {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: #e0f2fe;
            color: #0284c7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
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
            <h2><i class="bi bi-bag-heart text-primary me-2"></i>Welcome, <?= htmlspecialchars($custName) ?>!</h2>
            <p class="text-muted mb-0">Browse verified print shops, place custom apparel orders, and manage your recent projects.</p>
        </div>
        <div>
            <a href="orders.php" class="btn btn-outline-primary"><i class="bi bi-bag-check me-1"></i> My Orders</a>
        </div>
    </div>

    <!-- 1. FIRST: Participating Print Shops Cards -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-shop text-primary me-2"></i>Verified Participating Print Shops</h4>
            <small class="text-muted">Choose a verified print shop below to view apparel catalogs and submit printing orders.</small>
        </div>
        <span class="badge bg-secondary-subtle text-secondary px-3 py-2"><?= count($stores) ?> Shops Available</span>
    </div>

    <div class="row g-4 mb-5">
        <?php if (empty($stores)): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-shop display-4 text-muted mb-3 d-block"></i>
                <h5 class="text-secondary fw-semibold">No active print shops available right now.</h5>
                <p class="text-muted">New merchant stores are being verified by our platform admin. Please check back shortly.</p>
            </div>
        <?php else: ?>
            <?php foreach ($stores as $st): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="store-card p-4">
                        <div>
                            <div class="d-flex align-items-center mb-3">
                                <div class="store-avatar me-3">
                                    <i class="bi bi-shop"></i>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <h5 class="fw-bold text-dark mb-0 text-truncate"><?= htmlspecialchars($st['store_name']) ?></h5>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2 mt-1">
                                        <i class="bi bi-patch-check-fill me-1"></i> Verified Shop
                                    </span>
                                </div>
                            </div>

                            <p class="text-secondary small mb-3">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i> <?= htmlspecialchars($st['location']) ?><br>
                                <i class="bi bi-telephone-fill text-primary me-1"></i> <?= htmlspecialchars($st['contact_information'] ?: 'Direct messaging available') ?>
                            </p>

                            <div class="p-2 rounded bg-light mb-3 small d-flex justify-content-around text-center">
                                <div>
                                    <div class="fw-bold text-dark"><?= $st['total_products'] ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;">Products &amp; Techniques</div>
                                </div>
                                <div class="border-start"></div>
                                <div>
                                    <div class="fw-bold text-warning">
                                        <?= $st['avg_rating'] ? $st['avg_rating'] . ' <i class="bi bi-star-fill text-warning"></i>' : '<span class="text-muted" title="No rating"><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i></span>' ?>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">Rating</div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <button type="button" class="btn btn-primary w-100 fw-semibold"
                                    onclick="openShopOrderModal(<?= (int)$st['store_id'] ?>, <?= htmlspecialchars(json_encode($st['store_name']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($st['location']), ENT_QUOTES) ?>)">
                                <i class="bi bi-cart-plus me-1"></i> Order from this Shop
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- 2. NEXT: Recent Orders Snapshot -->
    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Recent Orders</h5>
                <small class="text-muted">Quick overview of your latest printing orders and active progress.</small>
            </div>
            <a href="orders.php" class="btn btn-sm btn-outline-primary">View All Orders</a>
        </div>

        <?php if (!empty($myActiveOrders)): ?>
            <div class="row g-3">
                <?php foreach ($myActiveOrders as $ord): ?>
                    <?php
                        $st = $ord['order_status'];
                        $badgeClass = 'bg-secondary';
                        if (strpos($st, 'Pending') !== false) $badgeClass = 'bg-warning text-dark';
                        elseif (strpos($st, 'Production') !== false || strpos($st, 'Printing') !== false) $badgeClass = 'bg-primary';
                        elseif (strpos($st, 'Completed') !== false || strpos($st, 'Delivered') !== false) $badgeClass = 'bg-success';
                        elseif (strpos($st, 'Cancelled') !== false) $badgeClass = 'bg-danger';
                        elseif ($st === 'Artwork Approved') $badgeClass = 'bg-success';
                    ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card p-3 border rounded-3 bg-light-subtle h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="fw-bold text-dark">#<?= $ord['order_id'] ?></span>
                                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($ord['order_status']) ?></span>
                                </div>
                                <div class="small fw-semibold text-truncate"><?= htmlspecialchars($ord['store_name']) ?></div>
                                <div class="text-muted small text-truncate"><?= htmlspecialchars($ord['product_name'] ?? 'Custom Apparel') ?> (Qty: <?= $ord['total_quantity'] ?? 1 ?>)</div>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-primary small">₱<?= number_format((float)($ord['total_cost'] ?? 0), 2) ?></span>
                                <div class="btn-group btn-group-sm">
                                    <a href="orders.php" class="btn btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">View</a>
                                    <a href="message.php?store_id=<?= $ord['store_id'] ?>" class="btn btn-outline-info py-0 px-2" style="font-size: 0.75rem;">Chat</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-4">
                <i class="bi bi-bag-x display-6 text-secondary-subtle d-block mb-2"></i>
                <p class="mb-2">You don't have any recent orders yet. Select a participating print shop above to place your first order.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- SHOP ORDER MODAL (Pops up when selecting a Participating Print Shop)      -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="shopOrderModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <div>
                        <h5 class="modal-title fw-bold mb-0"><i class="bi bi-cart-plus me-2"></i>Place Custom Order</h5>
                        <small class="opacity-75" id="dash_modal_store_subtitle"></small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="frm_dash_order" enctype="multipart/form-data" onsubmit="event.preventDefault(); submitDashOrder();">
                    <input type="hidden" name="customer_id" value="<?= $custId ?>">
                    <input type="hidden" id="dash_store_id" name="store_id">
                    <div class="modal-body p-4">
                        <!-- Step Progress Indicator -->
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom gap-2 flex-wrap" id="dash_step_indicator">
                            <span class="badge rounded-pill px-3 py-2 bg-primary text-white dash-step-pill" data-step="1">1. Apparel &amp; Printing</span>
                            <i class="bi bi-chevron-right text-muted d-none d-sm-inline"></i>
                            <span class="badge rounded-pill px-3 py-2 bg-light text-muted border dash-step-pill" data-step="2">2. Sizes &amp; Quantity</span>
                            <i class="bi bi-chevron-right text-muted d-none d-sm-inline"></i>
                            <span class="badge rounded-pill px-3 py-2 bg-light text-muted border dash-step-pill" data-step="3">3. Upload Design</span>
                            <i class="bi bi-chevron-right text-muted d-none d-sm-inline"></i>
                            <span class="badge rounded-pill px-3 py-2 bg-light text-muted border dash-step-pill" data-step="4">4. Confirmation</span>
                        </div>

                        <!-- STEP 1: Apparel & Printing Method -->
                        <div id="dash_step_1" class="dash-step-pane">
                            <label class="form-label fw-bold fs-5">Step 1: Select Apparel &amp; Printing Method <span class="text-danger">*</span></label>
                            <small class="text-muted d-block mb-3">Click on any product box below to choose your garment and printing technique:</small>
                            <input type="hidden" id="dash_product_id" name="product_id" required>
                            <div id="dash_product_boxes" class="row g-3">
                                <div class="col-12 text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2"></div> Loading apparel options...
                                </div>
                            </div>
                        </div>

                        <!-- STEP 2: Size & Quantity Breakdown -->
                        <div id="dash_step_2" class="dash-step-pane" style="display:none;">
                            <label class="form-label fw-bold fs-5 mb-3">Step 2: Input Sizes &amp; Quantities <span class="text-danger">*</span></label>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle text-center mb-0 w-100">
                                    <thead class="table-primary">
                                        <tr>
                                            <th style="width: 20%;">Size</th>
                                            <th style="width: 45%;">Quantity (pcs)</th>
                                            <th style="width: 35%;">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dash_size_tbody"></tbody>
                                    <tfoot class="table-light fw-bold">
                                        <tr>
                                            <td class="text-end">Total:</td>
                                            <td><span id="dash_total_pieces">0</span> pcs</td>
                                            <td class="text-success fs-5" id="dash_grand_total">₱0.00</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- STEP 3: Upload Design / Custom Artwork -->
                        <div id="dash_step_3" class="dash-step-pane" style="display:none;">
                            <label class="form-label fw-bold fs-5">Step 3: Upload Custom Artwork / Design</label>
                            <small class="text-muted d-block mb-3">Attach your design file (PNG, JPG, PDF, PSD, AI). This is optional if you prefer to send it later via chat.</small>
                            <input type="file" id="dash_design_file" name="design_file" accept="image/*,.pdf,.psd,.ai" class="form-control mb-3" onchange="previewDashDesign(this)">
                            <div id="dash_design_preview_wrap" class="design-preview-box" style="display:none; min-height: 180px;">
                                <img id="dash_design_preview_img" src="" alt="Design Preview" style="max-height: 220px; object-fit: contain;">
                                <div id="dash_design_preview_file" class="text-muted small" style="display:none;"></div>
                            </div>
                        </div>

                        <!-- STEP 4: Order Confirmation -->
                        <div id="dash_step_4" class="dash-step-pane" style="display:none;">
                            <label class="form-label fw-bold fs-5 mb-3"><i class="bi bi-check2-circle text-success me-1"></i>Step 4: Order Confirmation</label>
                            <div class="card border bg-light-subtle p-3 rounded-3">
                                <div class="row g-3">
                                    <div class="col-md-6 border-end">
                                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Print Shop</small>
                                        <div class="fw-bold text-dark" id="dash_conf_store">-</div>
                                        <small class="text-muted text-uppercase fw-bold d-block mt-3 mb-1">Apparel &amp; Printing Method</small>
                                        <div class="fw-bold text-primary" id="dash_conf_product">-</div>
                                        <div class="small text-muted" id="dash_conf_method">-</div>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Sizes &amp; Quantities</small>
                                        <div id="dash_conf_sizes" class="mb-2">-</div>
                                        <div class="small fw-semibold text-dark mb-2">Total Pieces: <span id="dash_conf_qty">0</span> pcs</div>
                                        <small class="text-muted text-uppercase fw-bold d-block mt-2 mb-1">Uploaded Design</small>
                                        <div class="small text-dark" id="dash_conf_design">No artwork attached</div>
                                    </div>
                                    <div class="col-12 border-top pt-3 d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-dark fs-5">Total Order Cost:</span>
                                        <span class="fw-bold text-success fs-3" id="dash_conf_total">₱0.00</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between p-3 bg-light">
                        <div>
                            <span class="text-muted small">Total Cost: </span>
                            <strong class="text-primary fs-4 ms-2" id="dash_live_total">₱0.00</strong>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" id="btn_dash_prev" class="btn btn-outline-secondary" style="display:none;" onclick="dashPrevStep()">
                                <i class="bi bi-arrow-left me-1"></i> Back
                            </button>
                            <button type="button" id="btn_dash_next" class="btn btn-primary px-4 fw-semibold" onclick="dashNextStep()">
                                Next <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                            <button type="submit" id="btn_submit_dash_order" class="btn btn-success px-4 fw-semibold shadow-sm" style="display:none;">
                                <i class="bi bi-cart-check me-1"></i> Submit Order
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script>
        const DASH_SIZES = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'];
        let dashCurrentPrice = 0;
        let dashCurrentStep = 1;
        let dashSelectedStoreName = '';
        let dashSelectedStoreLoc = '';
        let dashSelectedProductData = null;

        function escapeHtml(s) {
            if (!s) return '';
            return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function dashGoToStep(step) {
            dashCurrentStep = step;
            $(".dash-step-pane").hide();
            $(`#dash_step_${step}`).show();

            $(".dash-step-pill").each(function() {
                let s = parseInt($(this).data('step'), 10);
                if (s === step) {
                    $(this).removeClass('bg-light text-muted border bg-success').addClass('bg-primary text-white');
                } else if (s < step) {
                    $(this).removeClass('bg-light text-muted border bg-primary').addClass('bg-success text-white');
                } else {
                    $(this).removeClass('bg-primary bg-success text-white').addClass('bg-light text-muted border');
                }
            });

            $("#btn_dash_prev").toggle(step > 1);
            $("#btn_dash_next").toggle(step < 4);
            $("#btn_submit_dash_order").toggle(step === 4);

            if (step === 4) {
                populateDashConfirmation();
            }
        }

        function dashNextStep() {
            if (dashCurrentStep === 1) {
                if (!$("#dash_product_id").val()) {
                    alert("Please select an apparel & printing method box first.");
                    return;
                }
            } else if (dashCurrentStep === 2) {
                let hasQty = false;
                $(".dash-size-qty-input").each(function() {
                    if ((parseInt($(this).val()) || 0) > 0) hasQty = true;
                });
                if (!hasQty) {
                    alert("Please enter a quantity for at least one size.");
                    return;
                }
            }
            if (dashCurrentStep < 4) {
                dashGoToStep(dashCurrentStep + 1);
            }
        }

        function dashPrevStep() {
            if (dashCurrentStep > 1) {
                dashGoToStep(dashCurrentStep - 1);
            }
        }

        function previewDashDesign(input) {
            if (input.files && input.files[0]) {
                let file = input.files[0];
                if (file.type.startsWith('image/')) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $("#dash_design_preview_img").attr('src', e.target.result).show();
                        $("#dash_design_preview_file").hide();
                        $("#dash_design_preview_wrap").show();
                    };
                    reader.readAsDataURL(file);
                } else {
                    $("#dash_design_preview_img").hide();
                    $("#dash_design_preview_file").html(`<i class="bi bi-file-earmark-check fs-2 text-primary d-block mb-1"></i><strong>${escapeHtml(file.name)}</strong>`).show();
                    $("#dash_design_preview_wrap").show();
                }
            } else {
                $("#dash_design_preview_wrap").hide();
            }
        }

        function populateDashConfirmation() {
            $("#dash_conf_store").text(`${dashSelectedStoreName} (${dashSelectedStoreLoc})`);
            if (dashSelectedProductData) {
                $("#dash_conf_product").text(`${dashSelectedProductData.product_name} (${dashSelectedProductData.garment_type})`);
                $("#dash_conf_method").text(`${dashSelectedProductData.printing_method || 'Direct-to-Film (DTF)'} • ₱${parseFloat(dashSelectedProductData.base_price).toFixed(2)} / pc`);
            }

            let sizeBadges = '';
            let totalPcs = 0;
            $(".dash-size-qty-input").each(function() {
                let q = parseInt($(this).val()) || 0;
                if (q > 0) {
                    totalPcs += q;
                    sizeBadges += `<span class="badge bg-secondary-subtle text-dark border me-1 mb-1">${$(this).data('size')}: ${q} pcs</span>`;
                }
            });
            $("#dash_conf_sizes").html(sizeBadges || '-');
            $("#dash_conf_qty").text(totalPcs);

            let fileInput = document.getElementById('dash_design_file');
            if (fileInput && fileInput.files && fileInput.files[0]) {
                $("#dash_conf_design").html(`<i class="bi bi-image text-primary me-1"></i><strong>${escapeHtml(fileInput.files[0].name)}</strong>`);
            } else {
                $("#dash_conf_design").text('No artwork attached');
            }

            $("#dash_conf_total").text($("#dash_live_total").text());
        }

        function openShopOrderModal(storeId, storeName, storeLocation) {
            document.getElementById('frm_dash_order').reset();
            dashSelectedStoreName = storeName;
            dashSelectedStoreLoc = storeLocation;
            dashSelectedProductData = null;
            $("#dash_store_id").val(storeId);
            $("#dash_product_id").val('');
            $("#dash_design_preview_wrap").hide();
            $("#dash_modal_store_subtitle").html(`<i class="bi bi-shop me-1"></i>${escapeHtml(storeName)} &bull; <i class="bi bi-geo-alt me-1"></i>${escapeHtml(storeLocation)}`);
            resetDashSizeTable();
            dashGoToStep(1);

            $("#dash_product_boxes").html('<div class="col-12 text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div> Loading apparel options...</div>');
            new bootstrap.Modal(document.getElementById('shopOrderModal')).show();

            $.ajax({
                url: 'php/product/get_products.php',
                type: 'GET',
                data: { store_id: storeId },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        let products = res.data || [];
                        if (products.length === 0) {
                            $("#dash_product_boxes").html('<div class="col-12 text-muted py-3"><i class="bi bi-exclamation-circle text-warning me-1"></i> This print shop has not listed any apparel offerings yet.</div>');
                            return;
                        }

                        window._dashProductsMap = {};
                        let html = '';
                        products.forEach(function(p) {
                            window._dashProductsMap[p.product_id] = p;
                            let method = p.printing_method || 'Direct-to-Film (DTF)';
                            let price = parseFloat(p.base_price).toFixed(2);
                            html += `
                                <div class="col-md-6 col-lg-4">
                                    <div class="product-box-item dash-prod-card" data-id="${p.product_id}" data-price="${p.base_price}" onclick="selectDashProduct(${p.product_id}, ${p.base_price})">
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
                        $("#dash_product_boxes").html(html);
                    }
                }
            });
        }

        function selectDashProduct(prodId, price) {
            $("#dash_product_id").val(prodId);
            dashSelectedProductData = (window._dashProductsMap && window._dashProductsMap[prodId]) ? window._dashProductsMap[prodId] : null;
            $(".dash-prod-card").removeClass('selected');
            $(`.dash-prod-card[data-id="${prodId}"]`).addClass('selected');

            dashCurrentPrice = parseFloat(price) || 0;
            let rows = '';
            DASH_SIZES.forEach(function(sz) {
                rows += `
                    <tr>
                        <td><strong>${sz}</strong></td>
                        <td>
                            <input type="number" class="form-control form-control-sm text-center dash-size-qty-input"
                                   name="sizes[]" data-size="${sz}" data-price="${dashCurrentPrice}"
                                   min="0" value="0" oninput="recalcDashSizeTable()">
                            <input type="hidden" name="size_labels[]" value="${sz}">
                        </td>
                        <td class="dash-subtotal-cell text-muted">₱0.00</td>
                    </tr>`;
            });
            $("#dash_size_tbody").html(rows);
            recalcDashSizeTable();
        }

        function resetDashSizeTable() {
            dashCurrentPrice = 0;
            $("#dash_size_tbody").html('');
            $("#dash_total_pieces").text('0');
            $("#dash_grand_total").text('₱0.00');
            $("#dash_live_total").text('₱0.00');
        }

        function recalcDashSizeTable() {
            let totalPcs = 0;
            let grandTotal = 0;

            $(".dash-size-qty-input").each(function() {
                let qty = parseInt($(this).val()) || 0;
                if (qty < 0) { $(this).val(0); qty = 0; }
                let price = parseFloat($(this).data('price')) || 0;
                let subtotal = qty * price;
                totalPcs += qty;
                grandTotal += subtotal;
                $(this).closest('tr').find('.dash-subtotal-cell').text(subtotal > 0 ? '₱' + subtotal.toLocaleString('en-US', { minimumFractionDigits: 2 }) : '₱0.00');
            });

            $("#dash_total_pieces").text(totalPcs);
            $("#dash_grand_total").text('₱' + grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2 }));
            $("#dash_live_total").text('₱' + grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2 }));
        }

        function submitDashOrder() {
            let storeId = $("#dash_store_id").val();
            let prodId = $("#dash_product_id").val();

            if (!storeId || !prodId) {
                alert("Please select an apparel & printing method box.");
                return;
            }

            let hasQty = false;
            $(".dash-size-qty-input").each(function() {
                if ((parseInt($(this).val()) || 0) > 0) hasQty = true;
            });

            if (!hasQty) {
                alert("Please enter a quantity for at least one size.");
                return;
            }

            let btn = $("#btn_submit_dash_order");
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Submitting...');

            let formData = new FormData(document.getElementById("frm_dash_order"));

            $.ajax({
                url: 'php/order/create_order.php',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="bi bi-cart-check me-1"></i> Submit');
                    if (res.status === 'success') {
                        alert(res.message);
                        bootstrap.Modal.getInstance(document.getElementById('shopOrderModal')).hide();
                        window.location.href = 'orders.php';
                    } else {
                        alert(res.message);
                    }
                },
                error: function() {
                    btn.prop('disabled', false).html('<i class="bi bi-cart-check me-1"></i> Submit');
                    alert("Order submission encountered an error. Please try again.");
                }
            });
        }

        $(document).ready(function() {
            const urlParams = new URLSearchParams(window.location.search);
            const preStoreId = parseInt(urlParams.get('store_id') || '0', 10);
            if (preStoreId > 0) {
                const targetBtn = document.querySelector(`button[onclick*="openShopOrderModal(${preStoreId},"]`);
                if (targetBtn) targetBtn.click();
            }
        });
    </script>
</body>
</html>

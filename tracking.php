<?php
require_once __DIR__ . '/conn.php';
$selectedOrderId = $_GET['order_id'] ?? null;
$currentUser = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order - ClothPrintHub</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        .track-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.06);
            padding: 30px;
        }
        .timeline {
            position: relative;
            padding-left: 28px;
            list-style: none;
        }
        .timeline:before {
            content: '';
            position: absolute;
            left: 9px;
            top: 6px;
            bottom: 6px;
            width: 3px;
            background: #0d6efd;
            border-radius: 3px;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 24px;
        }
        .timeline-item:last-child {
            margin-bottom: 0;
        }
        .timeline-item:before {
            content: '';
            position: absolute;
            left: -25px;
            top: 4px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: #0d6efd;
            border: 3px solid #ffffff;
            box-shadow: 0 0 0 2px #0d6efd;
        }
    </style>
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3 sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4 d-flex align-items-center" href="index.php">
                <span class="badge bg-primary text-white me-2 p-2 rounded-circle fs-6">
                    <i class="bi bi-printer-fill"></i>
                </span>
                Cloth<span class="text-primary">Print</span>Hub
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                    <li class="nav-item"><a class="nav-link" href="index.php#stores">Print Shops</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#map_section">Store Locator Map</a></li>
                    <li class="nav-item"><a class="nav-link active fw-semibold" href="tracking.php">Track Order</a></li>
                    <li class="nav-item"><a class="nav-link" href="portal.php">My Portal</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($currentUser): ?>
                        <a href="portal.php" class="btn btn-primary btn-sm px-3 shadow-sm">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-light btn-sm px-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                        </a>
                        <a href="register.php" class="btn btn-primary btn-sm px-3 shadow-sm">
                            Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Header Section -->
    <section class="py-5 bg-white border-bottom">
        <div class="container text-center">
            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-bold mb-2">
                <i class="bi bi-geo-alt-fill me-1"></i> Public Order Tracking
            </span>
            <h2 class="fw-bold mb-2">Track Your Custom Apparel Order</h2>
            <p class="text-muted mb-4" style="max-width: 600px; margin: 0 auto;">
                Check the real-time production timeline, printing progress, artwork proof, and estimated delivery date without needing to log in.
            </p>

            <!-- Search Form -->
            <div class="row justify-content-center">
                <div class="col-md-7 col-lg-6">
                    <form id="track_form" class="row g-2">
                        <div class="col-sm-8">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-primary"></i></span>
                                <input type="number" id="input_order_id" class="form-control border-start-0" placeholder="Enter Order ID (e.g. 1, 2, 3)" value="<?= htmlspecialchars($selectedOrderId ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold shadow-sm">
                                <i class="bi bi-arrow-right-circle me-1"></i> Track Order
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Tracking Results Area -->
    <div class="container py-5">
        <div id="tracking_placeholder" class="text-center py-5 text-muted">
            <i class="bi bi-box-seam display-3 text-secondary-subtle d-block mb-3"></i>
            <h5>No order selected yet</h5>
            <p>Enter your Order ID in the box above to see milestone updates, dates, and item specifications.</p>
        </div>

        <div id="tracking_result" class="track-card" style="display: none;"></div>
    </div>

    <!-- Footer -->
    <footer class="py-4 bg-dark text-white-50 text-center small mt-5">
        <div class="container">
            <div>&copy; <?= date('Y') ?> ClothPrintHub - On-Demand Printing & Apparel Platform.</div>
        </div>
    </footer>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        function loadTracking(orderId){
            if(!orderId) return;

            $("#tracking_placeholder").html('<div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted">Searching order records...</p>').show();
            $("#tracking_result").hide();

            $.ajax({
                url: 'php/order/get_single_order.php',
                type: 'GET',
                data: { id: orderId },
                dataType: 'json',
                success: function(res){
                    if(res.status === 'success'){
                        let o = res.data.order;
                        let trk = res.data.tracking;
                        let items = res.data.items || [];

                        // 1. Production Timeline - display date & time instead of milestone step
                        let timelineHtml = '';
                        if(!trk || trk.length === 0){
                            timelineHtml = '<li class="timeline-item"><h6 class="fw-bold mb-1">Order Placed</h6><small class="text-muted">Awaiting merchant confirmation</small></li>';
                        } else {
                            trk.forEach(function(t){
                                let updateDateStr = t.formatted_date || (t.updated_at ? t.updated_at : 'Recent');
                                timelineHtml += `
                                    <li class="timeline-item">
                                        <h6 class="fw-bold text-dark mb-1">${escapeHtml(t.status)}</h6>
                                        <small class="text-primary fw-semibold"><i class="bi bi-clock me-1"></i>${escapeHtml(updateDateStr)}</small>
                                    </li>
                                `;
                            });
                        }

                        // 2. Uploaded Design Preview
                        let ds = res.data.design;
                        let designItemHtml = '';
                        if (ds && ds.file_path) {
                            let imgUrl = ds.file_path.replace(/^\/+/, '');
                            if (!imgUrl.startsWith('http')) {
                                imgUrl = imgUrl; // root relative
                            }
                            designItemHtml = `
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span class="text-muted">Uploaded Design Artwork</span>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="${imgUrl}" alt="Artwork" class="rounded border p-1" style="width: 48px; height: 48px; object-fit: contain; background: #fff;">
                                        <a href="${imgUrl}" target="_blank" download class="btn btn-sm btn-outline-primary py-1 px-2" style="font-size: 0.78rem;">
                                            <i class="bi bi-download me-1"></i> View / Download
                                        </a>
                                    </div>
                                </li>
                            `;
                        }

                        // 3. Size and item breakdown - NO undefined!
                        let itemsBreakdownHtml = '';
                        if(items.length > 0){
                            items.forEach(function(it){
                                let q = parseInt(it.quantity) || 0;
                                if(q > 0){
                                    itemsBreakdownHtml += `<span class="badge bg-secondary-subtle text-dark border me-1 mb-1">Size ${escapeHtml(it.size)}: <strong>${q} pcs</strong></span>`;
                                }
                            });
                        } else if(o.size_summary) {
                            itemsBreakdownHtml = `<span>${escapeHtml(o.size_summary)}</span>`;
                        } else {
                            itemsBreakdownHtml = `<span>Standard Quantity: ${o.quantity || 1} pcs</span>`;
                        }

                        // Estimated completion date
                        let estimatedDateHtml = '';
                        if(o.formatted_estimated_date || o.estimated_date){
                            let dispDate = o.formatted_estimated_date || o.estimated_date;
                            estimatedDateHtml = `
                                <div class="p-2 mb-3 rounded bg-warning-subtle text-dark border border-warning-subtle d-flex align-items-center">
                                    <i class="bi bi-calendar-check-fill text-warning fs-5 me-2"></i>
                                    <div>
                                        <span class="fw-semibold small d-block">Estimated Completion Date:</span>
                                        <strong class="text-dark">${escapeHtml(dispDate)}</strong>
                                    </div>
                                </div>
                            `;
                        }

                        // Status badge
                        let st = o.order_status || 'Pending';
                        let badgeClass = 'bg-secondary';
                        if (st.indexOf('Pending') !== -1) badgeClass = 'bg-warning text-dark';
                        else if (st.indexOf('Approved') !== -1) badgeClass = 'bg-info text-dark';
                        else if (st.indexOf('Production') !== -1 || st.indexOf('Printing') !== -1) badgeClass = 'bg-primary';
                        else if (st.indexOf('Completed') !== -1 || st.indexOf('Delivered') !== -1) badgeClass = 'bg-success';
                        else if (st.indexOf('Cancelled') !== -1 || st.indexOf('Suspended') !== -1) badgeClass = 'bg-danger';

                        let shopSuspendedNotice = '';
                        if(o.store_status === 'Suspended'){
                            shopSuspendedNotice = `
                                <div class="alert alert-danger py-2 small mb-3">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    <strong>Shop Suspended:</strong> This print shop is currently suspended by the platform administration. Order operations are halted.
                                </div>
                            `;
                        }

                        let html = `
                            ${shopSuspendedNotice}
                            <div class="d-flex flex-wrap justify-content-between align-items-start border-bottom pb-3 mb-4 gap-3">
                                <div>
                                    <span class="badge bg-primary px-3 py-2 fs-6 mb-2">Order #${o.order_id}</span>
                                    <h3 class="fw-bold mb-1">${escapeHtml(o.product_name || 'Custom Apparel')} (${escapeHtml(o.garment_type || 'Custom')})</h3>
                                    <p class="text-muted mb-0">
                                        <i class="bi bi-shop text-primary me-1"></i>Print Shop: <strong>${escapeHtml(o.store_name || 'Partner Shop')}</strong> 
                                        &bull; <i class="bi bi-geo-alt text-danger me-1"></i>${escapeHtml(o.store_location || 'Location set on map')}
                                    </p>
                                </div>
                                <div class="text-end">
                                    <div class="text-muted small">Current Production Status</div>
                                    <h4 class="fw-bold mb-1"><span class="badge ${badgeClass}">${escapeHtml(st)}</span></h4>
                                    <small class="text-muted d-block">Placed on: ${escapeHtml(o.order_date || 'N/A')}</small>
                                </div>
                            </div>

                            ${estimatedDateHtml}

                            <div class="row g-4">
                                <!-- Production Timeline -->
                                <div class="col-lg-6 border-end">
                                    <h5 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Production Timeline &amp; Milestone History</h5>
                                    <ul class="timeline">
                                        ${timelineHtml}
                                    </ul>
                                </div>

                                <!-- Order Details & Specifications -->
                                <div class="col-lg-6">
                                    <h5 class="fw-bold mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Garment &amp; Print Specifications</h5>
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item d-flex justify-content-between px-0">
                                            <span class="text-muted">Garment Model</span>
                                            <strong>${escapeHtml(o.product_name || 'Custom Garment')}</strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between px-0">
                                            <span class="text-muted">Printing Technique</span>
                                            <strong>${escapeHtml(o.printing_method || 'Direct-to-Film (DTF)')}</strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span class="text-muted">Sizes &amp; Quantities</span>
                                            <div class="text-end">${itemsBreakdownHtml}</div>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between px-0">
                                            <span class="text-muted">Total Quantity</span>
                                            <strong>${o.total_quantity || 1} pcs</strong>
                                        </li>
                                        ${designItemHtml}
                                        <li class="list-group-item d-flex justify-content-between px-0">
                                            <span class="text-muted">Total Amount</span>
                                            <strong class="text-success fs-5">₱${parseFloat(o.total_estimated_cost || 0).toFixed(2)}</strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between px-0">
                                            <span class="text-muted">Delivery Address</span>
                                            <span class="text-end" style="max-width: 250px;">${escapeHtml(o.customer_address || 'Provided during ordering')}</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        `;

                        $("#tracking_placeholder").hide();
                        $("#tracking_result").html(html).fadeIn();
                    } else {
                        $("#tracking_placeholder").html(`
                            <div class="alert alert-warning d-inline-block py-3 px-4">
                                <i class="bi bi-exclamation-circle-fill me-2 fs-5"></i>
                                ${escapeHtml(res.message || 'Order ID not found. Please double-check your order number.')}
                            </div>
                        `).show();
                        $("#tracking_result").hide();
                    }
                },
                error: function(){
                    $("#tracking_placeholder").html(`
                        <div class="alert alert-danger d-inline-block py-3 px-4">
                            <i class="bi bi-x-circle-fill me-2 fs-5"></i>
                            An error occurred while retrieving order tracking information.
                        </div>
                    `).show();
                }
            });
        }

        function escapeHtml(s){
            if(!s) return '';
            return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        $(document).ready(function(){
            $("#track_form").submit(function(e){
                e.preventDefault();
                let orderId = $("#input_order_id").val().trim();
                loadTracking(orderId);
            });

            let preId = $("#input_order_id").val().trim();
            if(preId){
                loadTracking(preId);
            }
        });
    </script>
</body>
</html>

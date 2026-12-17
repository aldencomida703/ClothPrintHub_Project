<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../conn.php';
$selectedOrderId = $_GET['order_id'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Order Tracking - Admin</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        .timeline {
            list-style: none;
            padding: 20px 0 20px;
            position: relative;
        }
        .timeline:before {
            top: 20px;
            bottom: 0;
            position: absolute;
            content: " ";
            width: 3px;
            background-color: #e9ecef;
            left: 20px;
            margin-left: -1.5px;
        }
        .timeline-item {
            margin-bottom: 25px;
            position: relative;
            padding-left: 45px;
        }
        .timeline-item:before {
            content: " ";
            position: absolute;
            left: 12px;
            top: 4px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #0d6efd;
            border: 3px solid #ffffff;
            box-shadow: 0 0 0 2px #0d6efd;
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <div class="name-header">
        <div>
            <h2><i class="bi bi-geo-alt text-primary me-2"></i>Live Order Tracking</h2>
            <p class="text-muted mb-0">Track real-time manufacturing and milestone history of any custom apparel order.</p>
        </div>
    </div>

    <!-- Search Card -->
    <div class="card border-0 shadow-sm p-4 mb-4 bg-white rounded-3" style="max-width: 900px;">
        <form id="track_form" class="row g-2 align-items-center">
            <div class="col-sm-9">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="number" id="input_order_id" class="form-control" placeholder="Enter Order ID (e.g. 1, 2, 3)" value="<?= htmlspecialchars($selectedOrderId) ?>" required>
                </div>
            </div>
            <div class="col-sm-3">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-arrow-right-circle me-1"></i> Track Order</button>
            </div>
        </form>
    </div>

    <div id="tracking_result" class="table-card" style="display: none; max-width: 900px;"></div>

    <div id="tracking_placeholder" class="text-center py-5 text-muted" style="max-width: 900px;">
        <i class="bi bi-box-seam display-3 text-secondary-subtle d-block mb-3"></i>
        <p>Enter an Order ID above to inspect its real-time production status and milestone log.</p>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        function loadTracking(orderId){
            if(!orderId) return;

            $.ajax({
                url: 'php/order/get_single_order.php',
                type: 'GET',
                data: { id: orderId },
                dataType: 'json',
                success: function(res){
                    if(res.status === 'success'){
                        let o = res.data.order;
                        let trk = res.data.tracking;

                        let timelineHtml = '';
                        if(trk.length === 0){
                            timelineHtml = '<li class="timeline-item"><h6 class="fw-bold mb-1">Order Placed</h6><small class="text-muted">Awaiting merchant review</small></li>';
                        } else {
                            trk.forEach(function(t, idx){
                                timelineHtml += `
                                    <li class="timeline-item">
                                        <h6 class="fw-bold text-dark mb-1">${t.status}</h6>
                                        <p class="text-secondary small mb-1">${t.remarks || 'Status updated by shop.'}</p>
                                        <small class="text-muted"><i class="bi bi-clock me-1"></i>${t.updated_at || 'Recently'}</small>
                                    </li>
                                `;
                            });
                        }

                        let html = `
                            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
                                <div>
                                    <span class="badge bg-primary px-3 py-2 fs-6 mb-2">Order #${o.order_id}</span>
                                    <h4 class="fw-bold mb-1">${o.product_name} (${o.garment_type})</h4>
                                    <p class="text-muted mb-0"><i class="bi bi-shop me-1"></i>Printed by: <strong>${o.store_name}</strong></p>
                                </div>
                                <div class="text-end">
                                    <div class="text-muted small">Current Status</div>
                                    <h5 class="fw-bold text-success mb-1">${o.order_status}</h5>
                                    <span class="badge bg-light text-dark border">Total: ₱${parseFloat(o.total_cost).toFixed(2)}</span>
                                </div>
                            </div>

                            <h6 class="fw-bold text-secondary mb-3"><i class="bi bi-list-check me-2"></i>Production Milestones:</h6>
                            <ul class="timeline mb-0">${timelineHtml}</ul>
                        `;

                        $("#tracking_placeholder").hide();
                        $("#tracking_result").html(html).fadeIn();
                    } else {
                        alert(res.message);
                    }
                },
                error: function(){
                    alert("Error retrieving tracking data.");
                }
            });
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

<?php
require_once __DIR__ . '/conn.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'customer') {
    header("Location: ../login.php");
    exit();
}

$cust = $_SESSION['user']['details']['customer'] ?? null;
$custId = $cust['customer_id'] ?? 0;
$preOrderId = $_GET['order_id'] ?? null;

// Fetch customer's orders to review
$ordersStmt = $conn->prepare("
    SELECT o.order_id, s.store_name, p.product_name
    FROM tb_order o
    LEFT JOIN tb_store s ON o.store_id = s.store_id
    LEFT JOIN tb_details d ON o.order_id = d.order_id
    LEFT JOIN tb_product p ON d.product_id = p.product_id
    WHERE o.customer_id = ?
    ORDER BY o.order_id DESC
");
$ordersStmt->execute([$custId]);
$completedOrders = $ordersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Reviews & Feedback - ClothPrintHub</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        .review-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            padding: 20px;
        }
        .star-rating { color: #ffc107; }
        .star-item { cursor: pointer; transition: transform 0.1s ease; }
        .star-item:hover { transform: scale(1.15); }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Add Review Modal -->
    <div class="modal fade" id="addReviewModal" tabindex="-1">
        <form id="frm_review" onsubmit="event.preventDefault(); submitReview();">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title fw-bold"><i class="bi bi-star-fill me-2"></i>Rate Store</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold">Order :</label>
                        <select id="review_order_id" class="form-select mb-3" required>
                            <option value="">-- Select Order --</option>
                            <?php foreach ($completedOrders as $co): ?>
                                <option value="<?= $co['order_id'] ?>" <?= ($preOrderId == $co['order_id']) ? 'selected' : '' ?>>
                                    Order #<?= $co['order_id'] ?> - <?= htmlspecialchars($co['store_name']) ?> (<?= htmlspecialchars($co['product_name'] ?? 'Apparel') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label class="form-label fw-semibold">Rating :</label>
                        <div class="d-flex align-items-center gap-2 fs-2 text-warning mb-3" id="star_rating_box">
                            <i class="bi bi-star-fill star-item" data-val="1"></i>
                            <i class="bi bi-star-fill star-item" data-val="2"></i>
                            <i class="bi bi-star-fill star-item" data-val="3"></i>
                            <i class="bi bi-star-fill star-item" data-val="4"></i>
                            <i class="bi bi-star-fill star-item" data-val="5"></i>
                            <input type="hidden" id="review_rating" value="5">
                        </div>

                        <label class="form-label fw-semibold">Feedback (Optional) :</label>
                        <textarea id="review_comment" class="form-control mb-2" rows="3"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning fw-semibold"><i class="bi bi-send-check me-1"></i> Submit Rating</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Main Content Area -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-star-fill text-warning me-2"></i>Customer Reviews & Ratings</h2>
            <p class="text-muted mb-0">Ratings and testimonials from customers across participating print shops.</p>
        </div>
        <div>
            <button class="btn btn-warning fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#addReviewModal">
                <i class="bi bi-pencil-square me-1"></i> Rate a Store
            </button>
        </div>
    </div>

    <!-- Star Rating Group Filter -->
    <div class="d-flex flex-wrap gap-2 mb-3" id="rating_filter_bar">
        <button class="btn btn-sm btn-primary rating-filter-btn" data-star="all" onclick="filterByStar('all')">
            <i class="bi bi-grid-fill me-1"></i> All Ratings
        </button>
        <button class="btn btn-sm btn-outline-secondary rating-filter-btn" data-star="5" onclick="filterByStar(5)">
            5 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary rating-filter-btn" data-star="4" onclick="filterByStar(4)">
            4 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary rating-filter-btn" data-star="3" onclick="filterByStar(3)">
            3 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary rating-filter-btn" data-star="2" onclick="filterByStar(2)">
            2 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary rating-filter-btn" data-star="1" onclick="filterByStar(1)">
            1 <i class="bi bi-star-fill text-warning"></i>
        </button>
    </div>

    <div id="reviews_list" class="row g-3">
        <div class="col-12 text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="text-muted mt-2">Loading reviews...</p>
        </div>
    </div>

    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedRating = 5;
        let allReviewsData = [];
        let activeFilter = 'all';

        function setRating(val) {
            selectedRating = parseInt(val) || 1;
            if (selectedRating < 1) selectedRating = 1;
            if (selectedRating > 5) selectedRating = 5;
            $('#review_rating').val(selectedRating);
            $('#star_rating_box .star-item').each(function() {
                let starVal = parseInt($(this).data('val'));
                if (starVal <= selectedRating) {
                    $(this).removeClass('bi-star text-secondary-subtle').addClass('bi-star-fill text-warning');
                } else {
                    $(this).removeClass('bi-star-fill text-warning').addClass('bi-star text-secondary-subtle');
                }
            });
        }

        $(document).on('click', '.star-item', function() {
            setRating($(this).data('val'));
        });

        $(document).on('mouseenter', '.star-item', function() {
            let hoverVal = parseInt($(this).data('val'));
            $('#star_rating_box .star-item').each(function() {
                let starVal = parseInt($(this).data('val'));
                if (starVal <= hoverVal) {
                    $(this).removeClass('bi-star text-secondary-subtle').addClass('bi-star-fill text-warning');
                } else {
                    $(this).removeClass('bi-star-fill text-warning').addClass('bi-star text-secondary-subtle');
                }
            });
        });

        $('#star_rating_box').on('mouseleave', function() {
            setRating(selectedRating);
        });

        function filterByStar(star) {
            activeFilter = star;
            $('.rating-filter-btn').removeClass('btn-primary').addClass('btn-outline-secondary');
            $(`.rating-filter-btn[data-star="${star}"]`).removeClass('btn-outline-secondary').addClass('btn-primary');
            renderReviews();
        }

        function renderReviews() {
            let filtered = allReviewsData;
            if (activeFilter !== 'all') {
                let targetStar = parseInt(activeFilter);
                filtered = allReviewsData.filter(r => (parseInt(r.rating) || 0) === targetStar);
            }

            let html = '';
            if (filtered.length === 0) {
                html = '<div class="col-12 text-center py-5 text-muted"><i class="bi bi-star display-4 text-secondary-subtle d-block mb-3"></i>No reviews found in this category.</div>';
            } else {
                filtered.forEach(function(r){
                    let stars = parseInt(r.rating) || 5;
                    let starIcons = '';
                    for(let i = 1; i <= 5; i++){
                        starIcons += (i <= stars) ? '<i class="bi bi-star-fill text-warning me-1"></i>' : '<i class="bi bi-star text-secondary-subtle me-1"></i>';
                    }

                    let commentHtml = r.comment ? `<p class="text-secondary mb-3" style="font-style: italic;">"${escapeHtml(r.comment)}"</p>` : '';

                    html += `
                        <div class="col-md-6 col-lg-4">
                            <div class="review-card h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-primary-subtle text-primary border"><i class="bi bi-shop me-1"></i>${escapeHtml(r.store_name || 'Print Shop')}</span>
                                        <div class="star-rating fs-6">${starIcons}</div>
                                    </div>
                                    ${commentHtml}
                                </div>
                                <div class="border-top pt-2 d-flex justify-content-between align-items-center text-muted small">
                                    <span><i class="bi bi-person me-1"></i>${escapeHtml(r.customer_name || 'Verified Customer')}</span>
                                    <span>${escapeHtml(r.review_date || '')}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            $("#reviews_list").html(html);
        }

        function loadReviews(){
            $.ajax({
                url: 'php/review/get_reviews.php',
                type: 'GET',
                dataType: 'json',
                success: function(res){
                    if(res.status === 'success'){
                        allReviewsData = res.data || [];
                        renderReviews();
                    }
                }
            });
        }

        function submitReview(){
            let orderId = $("#review_order_id").val();
            let rating = $("#review_rating").val();
            let comment = $("#review_comment").val().trim();

            if(!orderId){
                alert("Please select an order to review.");
                return;
            }

            $.ajax({
                url: 'php/review/add_review.php',
                type: 'POST',
                data: {
                    order_id: orderId,
                    rating: rating,
                    comment: comment
                },
                dataType: 'json',
                success: function(res){
                    if(res.status === 'success'){
                        alert(res.message);
                        $("#addReviewModal").modal('hide');
                        $("#review_comment").val('');
                        setRating(5);
                        loadReviews();
                    } else {
                        alert(res.message);
                    }
                },
                error: function(){
                    alert("Error submitting review.");
                }
            });
        }

        function escapeHtml(s){
            if(!s) return '';
            return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        $(document).ready(function(){
            loadReviews();
            <?php if ($preOrderId): ?>
                $("#addReviewModal").modal('show');
            <?php endif; ?>
        });
    </script>
</body>
</html>

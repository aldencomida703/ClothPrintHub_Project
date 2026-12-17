<?php
require_once __DIR__ . '/conn.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: ../login.php");
    exit();
}

$storeId = $_SESSION['user']['details']['store']['store_id'] ?? 0;
$storeName = $_SESSION['user']['details']['store']['store_name'] ?? 'My Store';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Reviews - ClothPrintHub</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        .review-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            padding: 20px;
            transition: transform 0.2s;
        }
        .review-card:hover {
            transform: translateY(-2px);
        }
        .star-rating { color: #ffc107; }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-star-fill text-warning me-2"></i>Store Ratings & Reviews</h2>
            <p class="text-muted mb-0">Customer feedback and ratings received by <?= htmlspecialchars($storeName) ?>.</p>
        </div>
        <div>
            <button class="btn btn-outline-secondary" onclick="loadStoreReviews()"><i class="bi bi-arrow-clockwise me-1"></i> Refresh</button>
        </div>
    </div>

    <!-- Rating Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-title">Average Rating</div>
                <div class="stat-value text-warning" id="avg_rating_display">--</div>
                <div class="text-muted small mt-1" id="star_summary_display">
                    <i class="bi bi-star-fill text-warning"></i>
                    <i class="bi bi-star-fill text-warning"></i>
                    <i class="bi bi-star-fill text-warning"></i>
                    <i class="bi bi-star-fill text-warning"></i>
                    <i class="bi bi-star-fill text-warning"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-title">Total Customer Reviews</div>
                <div class="stat-value text-primary" id="total_reviews_count">0</div>
                <div class="text-muted small mt-1">Verified customer ratings</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-title">Satisfaction Rate</div>
                <div class="stat-value text-success" id="satisfaction_rate">100%</div>
                <div class="text-muted small mt-1">Positive ratings (4-5 stars)</div>
            </div>
        </div>
    </div>

    <!-- Star Rating Group Filter -->
    <div class="d-flex flex-wrap gap-2 mb-3" id="owner_rating_filter_bar">
        <button class="btn btn-sm btn-primary owner-filter-btn" data-star="all" onclick="filterOwnerReviews('all')">
            <i class="bi bi-grid-fill me-1"></i> All Ratings
        </button>
        <button class="btn btn-sm btn-outline-secondary owner-filter-btn" data-star="5" onclick="filterOwnerReviews(5)">
            5 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary owner-filter-btn" data-star="4" onclick="filterOwnerReviews(4)">
            4 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary owner-filter-btn" data-star="3" onclick="filterOwnerReviews(3)">
            3 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary owner-filter-btn" data-star="2" onclick="filterOwnerReviews(2)">
            2 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary owner-filter-btn" data-star="1" onclick="filterOwnerReviews(1)">
            1 <i class="bi bi-star-fill text-warning"></i>
        </button>
    </div>

    <!-- Reviews List -->
    <div id="reviews_container" class="row g-3">
        <div class="col-12 text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="text-muted mt-2">Loading reviews...</p>
        </div>
    </div>

    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script>
        const storeId = <?= (int)$storeId ?>;
        let ownerReviewsData = [];
        let ownerActiveFilter = 'all';

        function filterOwnerReviews(star) {
            ownerActiveFilter = star;
            $('.owner-filter-btn').removeClass('btn-primary').addClass('btn-outline-secondary');
            $(`.owner-filter-btn[data-star="${star}"]`).removeClass('btn-outline-secondary').addClass('btn-primary');
            renderOwnerReviews();
        }

        function renderOwnerReviews() {
            let filtered = ownerReviewsData;
            if (ownerActiveFilter !== 'all') {
                let targetStar = parseInt(ownerActiveFilter);
                filtered = ownerReviewsData.filter(r => (parseInt(r.rating) || 0) === targetStar);
            }

            if (filtered.length === 0) {
                $("#reviews_container").html(`
                    <div class="col-12 text-center py-5 text-muted">
                        <i class="bi bi-star display-4 text-secondary-subtle d-block mb-3"></i>
                        <h5 class="fw-bold text-dark">No reviews found</h5>
                        <p class="text-muted">No reviews in this star rating category yet.</p>
                    </div>
                `);
                return;
            }

            let cardsHtml = '';
            filtered.forEach(function(r){
                let stars = parseInt(r.rating) || 5;
                let starIcons = '';
                for(let i = 1; i <= 5; i++){
                    starIcons += (i <= stars) ? '<i class="bi bi-star-fill text-warning me-1"></i>' : '<i class="bi bi-star text-secondary-subtle me-1"></i>';
                }

                cardsHtml += `
                    <div class="col-md-6">
                        <div class="review-card">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="fw-bold text-dark"><i class="bi bi-person-circle text-primary me-2"></i>${escapeHtml(r.customer_name || 'Verified Customer')}</div>
                                <div class="star-rating fs-6">${starIcons}</div>
                            </div>
                            <p class="text-secondary mb-2" style="font-style: italic;">"${escapeHtml(r.comment || 'No comment provided.')}"</p>
                            <div class="text-muted small d-flex justify-content-between">
                                <span>Order #${r.order_id || 'N/A'}</span>
                                <span>${r.review_date || ''}</span>
                            </div>
                        </div>
                    </div>
                `;
            });
            $("#reviews_container").html(cardsHtml);
        }

        function loadStoreReviews(){
            $.ajax({
                url: 'php/review/get_reviews.php',
                type: 'GET',
                data: { store_id: storeId },
                dataType: 'json',
                success: function(res){
                    if(res.status === 'success'){
                        ownerReviewsData = res.data || [];
                        $("#total_reviews_count").text(ownerReviewsData.length);

                        if(ownerReviewsData.length === 0){
                            $("#avg_rating_display").html('<span class="text-muted" title="No rating"><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i></span>');
                            $("#star_summary_display").html('<i class="bi bi-star text-muted me-1"></i><i class="bi bi-star text-muted me-1"></i><i class="bi bi-star text-muted me-1"></i><i class="bi bi-star text-muted me-1"></i><i class="bi bi-star text-muted"></i>');
                            $("#satisfaction_rate").text("N/A");
                            $("#reviews_container").html(`
                                <div class="col-12 text-center py-5">
                                    <i class="bi bi-star display-4 text-muted d-block mb-3"></i>
                                    <h5 class="fw-bold text-dark">No reviews yet</h5>
                                    <p class="text-muted">When customers order custom prints and share their feedback, their reviews will appear here.</p>
                                </div>
                            `);
                            return;
                        }

                        let totalRating = 0;
                        let positiveCount = 0;
                        ownerReviewsData.forEach(function(r){
                            let stars = parseInt(r.rating) || 5;
                            totalRating += stars;
                            if(stars >= 4) positiveCount++;
                        });

                        let avg = (totalRating / ownerReviewsData.length).toFixed(1);
                        $("#avg_rating_display").text(avg + " / 5.0");
                        let sat = Math.round((positiveCount / ownerReviewsData.length) * 100);
                        $("#satisfaction_rate").text(sat + "%");

                        renderOwnerReviews();
                    }
                }
            });
        }

        function escapeHtml(s){
            if(!s) return '';
            return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        $(document).ready(function(){
            loadStoreReviews();
        });
    </script>
</body>
</html>

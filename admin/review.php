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
    <title>Reviews & Ratings Monitoring - Admin</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        .star-rating { color: #ffc107; }
        .review-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.05);
            padding: 20px;
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <div class="name-header">
        <div>
            <h2><i class="bi bi-star-fill text-warning me-2"></i>Reviews & Ratings Monitoring</h2>
            <p class="text-muted mb-0">Customer feedback and ratings submitted across all participating print shops.</p>
        </div>
    </div>

    <!-- Star Rating Group Filter -->
    <div class="d-flex flex-wrap gap-2 mb-3" id="admin_rating_filter_bar">
        <button class="btn btn-sm btn-primary admin-filter-btn" data-star="all" onclick="filterAdminReviews('all')">
            <i class="bi bi-grid-fill me-1"></i> All Ratings
        </button>
        <button class="btn btn-sm btn-outline-secondary admin-filter-btn" data-star="5" onclick="filterAdminReviews(5)">
            5 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary admin-filter-btn" data-star="4" onclick="filterAdminReviews(4)">
            4 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary admin-filter-btn" data-star="3" onclick="filterAdminReviews(3)">
            3 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary admin-filter-btn" data-star="2" onclick="filterAdminReviews(2)">
            2 <i class="bi bi-star-fill text-warning"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary admin-filter-btn" data-star="1" onclick="filterAdminReviews(1)">
            1 <i class="bi bi-star-fill text-warning"></i>
        </button>
    </div>

    <div id="reviews_list" class="row g-3">
        <!-- Loaded dynamically via AJAX -->
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        let adminReviewsData = [];
        let adminActiveFilter = 'all';

        function filterAdminReviews(star) {
            adminActiveFilter = star;
            $('.admin-filter-btn').removeClass('btn-primary').addClass('btn-outline-secondary');
            $(`.admin-filter-btn[data-star="${star}"]`).removeClass('btn-outline-secondary').addClass('btn-primary');
            renderAdminReviews();
        }

        function renderAdminReviews() {
            let filtered = adminReviewsData;
            if (adminActiveFilter !== 'all') {
                let targetStar = parseInt(adminActiveFilter);
                filtered = adminReviewsData.filter(r => (parseInt(r.rating) || 0) === targetStar);
            }

            let html = '';
            if (filtered.length === 0) {
                html = '<div class="col-12 text-center py-5 text-muted">No reviews found in this category.</div>';
            } else {
                filtered.forEach(function(r){
                    let ratingNum = parseInt(r.rating) || 5;
                    let starIcons = '';
                    for(let i = 1; i <= 5; i++){
                        starIcons += (i <= ratingNum) ? '<i class="bi bi-star-fill me-1"></i>' : '<i class="bi bi-star me-1 text-muted"></i>';
                    }

                    html += `
                        <div class="col-md-6 col-lg-4">
                            <div class="review-card h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark">${escapeHtml(r.store_name || 'Print Shop')}</h6>
                                            <small class="text-muted">Order #${r.order_id}</small>
                                        </div>
                                        <span class="star-rating">${starIcons}</span>
                                    </div>
                                    <p class="text-secondary small mb-3">"${escapeHtml(r.comment || 'No comment provided.')}"</p>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <div>
                                        <small class="fw-bold text-dark d-block">${escapeHtml(r.customer_name || 'Verified Customer')}</small>
                                        <small class="text-muted" style="font-size: 0.75rem;">${r.review_date || ''}</small>
                                    </div>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteReview(${r.review_id})" title="Delete non-compliant review">
                                        <i class="bi bi-trash"></i>
                                    </button>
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
                        adminReviewsData = res.data || [];
                        renderAdminReviews();
                    }
                }
            });
        }

        function escapeHtml(s){
            if(!s) return '';
            return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        function deleteReview(id){
            if(!confirm("Are you sure you want to delete this review?")) return;

            $.ajax({
                url: 'php/review/delete_review.php',
                type: 'POST',
                data: { review_id: id },
                dataType: 'json',
                success: function(res){
                    if(res.status === 'success'){
                        loadReviews();
                        alert(res.message);
                    } else {
                        alert(res.message);
                    }
                },
                error: function(err){
                    console.error(err);
                    alert("Error deleting review.");
                }
            });
        }

        $(document).ready(function(){
            loadReviews();
        });
    </script>
</body>
</html>

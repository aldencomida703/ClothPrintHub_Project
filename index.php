<?php
require_once __DIR__ . '/php/conn.php';
require_once __DIR__ . '/php/auth/auth_helper.php';

$currentUser = getCurrentUser();
$currentRole = getRole();

// Fetch active print shops
$stores = $conn->query("
    SELECT s.*, 
           (SELECT COUNT(*) FROM tb_product WHERE store_id = s.store_id) AS total_products,
           (SELECT ROUND(AVG(CAST(rating AS DECIMAL(3,1))), 1) FROM tb_review WHERE strore_id = s.store_id) AS avg_rating
    FROM tb_store s
    WHERE s.status = 'Active'
    ORDER BY s.store_id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ClothPrintHub - Custom Apparel & On-Demand Printing Platform</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .hero-banner {
            background: linear-gradient(135deg, #0d6efd 0%, #08298a 100%);
            color: #ffffff;
            padding: 85px 0 75px;
            border-bottom-left-radius: 40px;
            border-bottom-right-radius: 40px;
        }
        .feature-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
            transition: all 0.25s ease;
            border: 1px solid rgba(0,0,0,0.06);
        }
        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(0,0,0,0.1);
        }
        #home_stores_map {
            height: 420px;
            width: 100%;
            border-radius: 16px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 6px 18px rgba(0,0,0,0.06);
        }
        .tech-pill {
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            transition: all 0.2s ease;
        }
        .tech-pill:hover {
            background-color: #e0f2fe;
            border-color: #38bdf8;
            transform: translateY(-2px);
        }
        footer {
            background-color: #0f172a;
            color: #94a3b8;
        }
    </style>
</head>
<body class="bg-light">

    <!-- Top Navigation -->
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
                    <li class="nav-item"><a class="nav-link active fw-semibold" href="#stores">Print Shops</a></li>
                    <li class="nav-item"><a class="nav-link" href="#map_section">Store Locator Map</a></li>
                    <li class="nav-item"><a class="nav-link" href="tracking.php">Track Order</a></li>
                    <li class="nav-item"><a class="nav-link" href="portal.php">My Portal</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="customer/dashboard.php" class="btn btn-outline-light btn-sm px-3">
                        <i class="bi bi-cart-plus me-1"></i> Order Now
                    </a>
                    <?php if ($currentUser): ?>
                        <div class="dropdown">
                            <button class="btn btn-primary dropdown-toggle btn-sm px-3 shadow-sm" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($currentUser['username']) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li><a class="dropdown-item" href="portal.php"><i class="bi bi-speedometer2 me-2"></i>My Dashboard</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary btn-sm px-3 shadow-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-banner mb-5">
        <div class="container text-center py-4">
            <h1 class="display-4 fw-bold mb-3">Custom Apparel Made Simple,<br>With Transparent All-In Pricing</h1>
            <p class="lead text-white-50 mx-auto mb-4" style="max-width: 680px;">
                Find verified local print shops on an interactive map. Browse custom apparel bundled with your preferred printing method at a single base price—no separate service fees.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="customer/dashboard.php" class="btn btn-light text-primary fw-bold px-4 py-2 shadow">
                    <i class="bi bi-cart-check-fill me-1"></i> Place Custom Order
                </a>
                <a href="#map_section" class="btn btn-outline-light px-4 py-2">
                    <i class="bi bi-pin-map-fill me-1"></i> Explore Shop Map
                </a>
            </div>
        </div>
    </section>

    <!-- Content Container -->
    <div class="container my-5">

        <!-- Print Shops Showcase -->
        <div id="stores" class="mb-5 pt-3">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <h2 class="fw-bold text-dark mb-1"><i class="bi bi-shop text-primary me-2"></i>Verified Print Shops</h2>
                    <p class="text-muted mb-0">Browse independent printing studios and explore their physical shop locations.</p>
                </div>
                <a href="customer/dashboard.php" class="btn btn-sm btn-outline-primary">Customer Dashboard</a>
            </div>

            <div class="row g-4">
                <?php if (empty($stores)): ?>
                    <div class="col-12 text-center py-4 text-muted">No print shops registered yet.</div>
                <?php else: ?>
                    <?php foreach ($stores as $s): ?>
                        <div class="col-md-6">
                            <div class="feature-card p-4 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h4 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($s['store_name']) ?></h4>
                                        <?php if ($s['avg_rating']): ?>
                                            <span class="badge bg-warning text-dark px-2 py-1">
                                                <i class="bi bi-star-fill"></i> <?= $s['avg_rating'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted border px-2 py-1" title="No rating">
                                                <i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-secondary small mb-3"><?= htmlspecialchars($s['description']) ?></p>
                                    <div class="small mb-3">
                                        <div class="mb-1 text-muted">
                                            <i class="bi bi-geo-alt-fill text-danger me-2"></i>
                                            <strong>Address:</strong> <?= htmlspecialchars($s['location']) ?>
                                        </div>
                                        <div class="text-muted">
                                            <i class="bi bi-telephone text-primary me-2"></i>
                                            <strong>Contact:</strong> <?= htmlspecialchars($s['contact_information']) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                    <span class="badge bg-light text-dark border">
                                        <i class="bi bi-tag-fill text-primary me-1"></i><?= $s['total_products'] ?> Apparel Options
                                    </span>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary" onclick="focusStoreOnMap(<?= (!empty($s['latitude']) && is_numeric($s['latitude'])) ? (float)$s['latitude'] : 11.0553 ?>, <?= (!empty($s['longitude']) && is_numeric($s['longitude'])) ? (float)$s['longitude'] : 122.4820 ?>, '<?= addslashes($s['store_name']) ?>')">
                                            <i class="bi bi-geo-alt me-1"></i> View on Map
                                        </button>
                                        <a href="customer/dashboard.php?store_id=<?= $s['store_id'] ?>" class="btn btn-primary px-3">
                                            <i class="bi bi-cart-plus me-1"></i> Order Here
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Store Location Map Section -->
        <div id="map_section" class="mb-5 pt-3">
            <div class="d-flex justify-content-between align-items-end mb-3">
                <div>
                    <h2 class="fw-bold text-dark mb-1"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Print Shop Locations Map</h2>
                    <p class="text-muted mb-0">Pinpoint participating print shops and find the closest studio to you.</p>
                </div>
            </div>
            <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                <div id="home_stores_map"></div>
                <div class="d-flex justify-content-between align-items-center mt-2 px-1">
                    <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Click any shop marker to view details and jump directly into placing an order.</small>
                    <span class="badge bg-light text-dark border"><i class="bi bi-pin-map-fill text-danger me-1"></i>OpenStreetMap Coordinates</span>
                </div>
            </div>
        </div>

    </div>

    <!-- Footer -->
    <footer class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5 class="fw-bold text-white mb-2">Cloth<span class="text-primary">Print</span>Hub</h5>
                    <p class="small text-muted mb-3">
                        The ultimate apparel printing ecosystem connecting creators, businesses, and custom apparel shops.
                    </p>
                    <div class="small">&copy; <?= date('Y') ?> ClothPrintHub. All rights reserved.</div>
                </div>
                <div class="col-lg-2 col-6">
                    <h6 class="text-white fw-bold mb-3">Platform</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="#stores" class="text-secondary text-decoration-none">Print Shops</a></li>
                        <li class="mb-2"><a href="#map_section" class="text-secondary text-decoration-none">Store Map</a></li>
                        <li class="mb-2"><a href="tracking.php" class="text-secondary text-decoration-none">Track Order</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-6">
                    <h6 class="text-white fw-bold mb-3">My Account</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="portal.php" class="text-secondary text-decoration-none">Dashboard</a></li>
                        <li class="mb-2"><a href="customer/dashboard.php" class="text-secondary text-decoration-none">Place Order</a></li>
                        <li class="mb-2"><a href="customer/orders.php" class="text-secondary text-decoration-none">My Orders</a></li>
                        <li class="mb-2"><a href="customer/message.php" class="text-secondary text-decoration-none">Messaging</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h6 class="text-white fw-bold mb-3">Get Started Today</h6>
                    <p class="small text-muted mb-3">Ready to print custom merchandise or open your digital printing shop?</p>
                    <a href="register.php" class="btn btn-primary btn-sm px-4">Register Free Account</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let homeMap = null;
        let storeMarkers = {};

        function initHomeStoresMap() {
            let defaultLat = 11.0553;
            let defaultLng = 122.4820;

            homeMap = L.map('home_stores_map').setView([defaultLat, defaultLng], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(homeMap);

            let storesData = <?= json_encode($stores) ?>;
            let bounds = [];

            if (storesData && storesData.length > 0) {
                storesData.forEach(function(s) {
                    let lat = parseFloat(s.latitude) || defaultLat;
                    let lng = parseFloat(s.longitude) || defaultLng;

                    bounds.push([lat, lng]);

                    let marker = L.marker([lat, lng]).addTo(homeMap);
                    marker.bindPopup(`
                        <div style="min-width: 170px;">
                            <strong style="color: #0d6efd; font-size: 1rem;">${s.store_name}</strong>
                            <div style="font-size: 0.8rem; color: #475569; margin: 4px 0;">
                                <i class="bi bi-geo-alt-fill text-danger"></i> ${s.location || 'Location not set'}
                            </div>
                            <div style="font-size: 0.78rem; color: #64748b; margin-bottom: 8px;">
                                <i class="bi bi-telephone"></i> ${s.contact_information || 'N/A'}
                            </div>
                            <a href="customer/dashboard.php?store_id=${s.store_id}" class="btn btn-xs btn-primary text-white py-1 px-2 d-inline-block text-decoration-none" style="font-size: 0.75rem; border-radius: 4px;">
                                <i class="bi bi-cart-plus"></i> Order Here
                            </a>
                        </div>
                    `);

                    storeMarkers[s.store_name] = marker;
                });

                if (bounds.length > 1) {
                    homeMap.fitBounds(bounds, { padding: [40, 40] });
                } else if (bounds.length === 1) {
                    homeMap.setView(bounds[0], 14);
                }
            }
        }

        function focusStoreOnMap(lat, lng, storeName) {
            let targetSection = document.getElementById('map_section');
            if (targetSection) {
                targetSection.scrollIntoView({ behavior: 'smooth' });
            }

            if (homeMap) {
                setTimeout(function() {
                    homeMap.invalidateSize();
                    homeMap.setView([lat, lng], 15, { animate: true });
                    if (storeMarkers[storeName]) {
                        storeMarkers[storeName].openPopup();
                    }
                }, 400);
            }
        }

        $(document).ready(function() {
            initHomeStoresMap();
        });
    </script>
</body>
</html>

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
$storeName = $owner['store_name'] ?? 'My Print Shop';

$saveMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sName = trim($_POST['store_name'] ?? '');
    $sLoc = trim($_POST['location'] ?? '');
    $sLat = isset($_POST['latitude']) && is_numeric($_POST['latitude']) ? (float)$_POST['latitude'] : 11.0553;
    $sLng = isset($_POST['longitude']) && is_numeric($_POST['longitude']) ? (float)$_POST['longitude'] : 122.4820;
    $sContact = trim($_POST['contact_information'] ?? '');
    $sDesc = trim($_POST['description'] ?? '');

    if ($storeId && !empty($sName)) {
        $upd = $conn->prepare("UPDATE tb_store SET store_name = ?, location = ?, latitude = ?, longitude = ?, contact_information = ?, description = ? WHERE store_id = ?");
        $upd->execute([$sName, $sLoc, $sLat, $sLng, $sContact, $sDesc, $storeId]);
        $saveMsg = "Store profile and map location updated successfully!";
        // Refresh owner info
        $owner = getOwnerInfo($conn);
        $storeName = $owner['store_name'] ?? $sName;
    }
}

$hasSavedCoords = !empty($owner['store_lat']) && is_numeric($owner['store_lat']) && !empty($owner['store_lng']) && is_numeric($owner['store_lng']);
$currentLat = $hasSavedCoords ? (float)$owner['store_lat'] : 11.0553;
$currentLng = $hasSavedCoords ? (float)$owner['store_lng'] : 122.4820;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Profile & Location Mapping - <?= htmlspecialchars($storeName) ?></title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #store_map {
            height: 340px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            z-index: 1;
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <div class="name-header">
        <div>
            <h2><i class="bi bi-shop-window text-primary me-2"></i>Store Profile & Location Mapping</h2>
            <p class="text-muted mb-0">Update your store identity, pin your physical shop location on the map, and set contact details.</p>
        </div>
        <span class="badge <?= (($owner['store_status'] ?? '') === 'Active') ? 'bg-success' : 'bg-warning text-dark' ?> px-3 py-2">
            Status: <?= htmlspecialchars($owner['store_status'] ?? 'Active') ?>
        </span>
    </div>

    <?php if (($owner['store_status'] ?? '') === 'Pending Verification'): ?>
        <div class="alert alert-warning d-flex align-items-center mb-3" style="max-width: 960px;">
            <i class="bi bi-hourglass-split fs-5 me-2"></i>
            <div>
                <strong>Pending Admin Verification:</strong> Your shop will not appear in the participating print shops list or accept customer orders until verified by an admin.
            </div>
        </div>
    <?php endif; ?>

    <?php if ($saveMsg): ?>
        <div class="alert alert-success py-2 alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($saveMsg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="table-card" style="max-width: 960px;">
        <form method="POST" action="store.php" id="frm_store_settings">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Store / Print Shop Name :</label>
                    <input type="text" name="store_name" class="form-control" value="<?= htmlspecialchars($owner['store_name'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Customer Hotline / Contact Info :</label>
                    <input type="text" name="contact_information" class="form-control" value="<?= htmlspecialchars($owner['store_contact'] ?? '') ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Location / Workshop Address :</label>
                <div class="input-group">
                    <input type="text" id="input_location_address" name="location" class="form-control" placeholder="e.g. 123 Rizal St., Brgy. San Jose, Quezon City" value="<?= htmlspecialchars($owner['store_location'] ?? '') ?>" required>
                    <button type="button" class="btn btn-outline-primary" onclick="searchAddressOnMap()">
                        <i class="bi bi-search me-1"></i> Search & Pin on Map
                    </button>
                </div>
                <small class="text-muted">Type your street, barangay, or city/municipality — the map will automatically pin that area, or you can click/drag the pin to fine-tune.</small>
                <div id="geocode_status" class="small text-primary mt-1" style="display: none;"></div>
            </div>

            <!-- INTERACTIVE STORE LOCATION MAPPING -->
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label fw-bold text-dark mb-0">
                        <i class="bi bi-geo-alt-fill text-danger me-1"></i> Interactive Store Location Mapping
                    </label>
                    <span class="badge bg-light text-secondary border" id="coords_badge">
                        Lat: <?= number_format($currentLat, 6) ?>, Lng: <?= number_format($currentLng, 6) ?>
                    </span>
                </div>

                <div id="store_map"></div>

                <!-- Hidden coordinate inputs for form submission -->
                <input type="hidden" id="input_latitude" name="latitude" value="<?= $currentLat ?>">
                <input type="hidden" id="input_longitude" name="longitude" value="<?= $currentLng ?>">

                <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                    <span><i class="bi bi-cursor-fill me-1"></i>Click anywhere on the map or drag the pin to set your exact workshop location.</span>
                    <button type="button" class="btn btn-link btn-sm text-decoration-none p-0" onclick="useCurrentGPS()">
                        <i class="bi bi-crosshair me-1"></i> Use My Current Location
                    </button>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">Store Description & Specialties :</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Tell customers about your printing methods, turnaround time, fabric quality, and team..."><?= htmlspecialchars($owner['store_desc'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold shadow-sm">
                <i class="bi bi-save me-1"></i> Save Store Profile & Map Location
            </button>
        </form>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let map;
        let marker;
        const defaultLat = 11.0553; // Lambunao, Iloilo
        const defaultLng = 122.4820;
        const initialLat = <?= $currentLat ?>;
        const initialLng = <?= $currentLng ?>;
        const hasSavedCoords = <?= $hasSavedCoords ? 'true' : 'false' ?>;
        let lastGeocodedAddress = <?= json_encode(trim($owner['store_location'] ?? '')) ?>;
        let manualPinMoved = false;
        let addressDebounceTimer = null;
        let isSubmittingForm = false;

        function initMap() {
            map = L.map('store_map').setView([initialLat, initialLng], 14);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            marker = L.marker([initialLat, initialLng], {
                draggable: true
            }).addTo(map);

            marker.bindPopup("<strong><?= htmlspecialchars($storeName) ?></strong><br>Drag or click to adjust location.").openPopup();

            marker.on('dragend', function () {
                let pos = marker.getLatLng();
                manualPinMoved = true;
                updateCoords(pos.lat, pos.lng);
            });

            map.on('click', function(e) {
                manualPinMoved = true;
                marker.setLatLng(e.latlng);
                updateCoords(e.latlng.lat, e.latlng.lng);
            });
        }

        function updateCoords(lat, lng) {
            $("#input_latitude").val(lat.toFixed(7));
            $("#input_longitude").val(lng.toFixed(7));
            $("#coords_badge").text(`Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`);
        }

        function geocodeAddress(query, options = {}) {
            const silent = options.silent !== false;
            const onDone = typeof options.onDone === 'function' ? options.onDone : function() {};
            query = (query || '').trim();
            if (!query) {
                if (!silent) alert("Please enter an address or city to search.");
                onDone(false);
                return;
            }

            $("#geocode_status").html('<i class="bi bi-hourglass-split me-1"></i>Finding location on map...').show();

            $.ajax({
                url: 'https://nominatim.openstreetmap.org/search',
                type: 'GET',
                data: { format: 'json', limit: 1, q: query + ', Philippines' },
                dataType: 'json',
                timeout: 4000,
                success: function(data) {
                    if (data && data.length > 0) {
                        let lat = parseFloat(data[0].lat);
                        let lon = parseFloat(data[0].lon);
                        map.setView([lat, lon], 15);
                        marker.setLatLng([lat, lon]);
                        updateCoords(lat, lon);
                        lastGeocodedAddress = query;
                        marker.bindPopup(`<strong>Pinned:</strong><br>${data[0].display_name}`).openPopup();
                        $("#geocode_status").html('<i class="bi bi-check-circle-fill text-success me-1"></i>Automatically pinned to: ' + $('<div>').text(data[0].display_name).html()).show();
                        onDone(true);
                    } else {
                        $("#geocode_status").html('<i class="bi bi-info-circle text-warning me-1"></i>Exact address not found automatically; using current/Lambunao, Iloilo pin.').show();
                        if (!silent) {
                            alert("Address not found on map. You can zoom and click manually to drop your pin.");
                        }
                        onDone(false);
                    }
                },
                error: function() {
                    $("#geocode_status").hide();
                    onDone(false);
                }
            });
        }

        function searchAddressOnMap() {
            manualPinMoved = false;
            geocodeAddress($("#input_location_address").val(), { silent: false });
        }

        function useCurrentGPS() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(pos) {
                    let lat = pos.coords.latitude;
                    let lng = pos.coords.longitude;
                    manualPinMoved = true;
                    map.setView([lat, lng], 16);
                    marker.setLatLng([lat, lng]);
                    updateCoords(lat, lng);
                }, function() {
                    alert("Could not access your location. Please check browser permissions.");
                });
            } else {
                alert("Geolocation is not supported by your browser.");
            }
        }

        $(document).ready(function() {
            initMap();

            // If store has an address but no saved coordinates yet, auto-pin on load
            if (!hasSavedCoords && lastGeocodedAddress) {
                geocodeAddress(lastGeocodedAddress, { silent: true });
            }

            // Auto-pin when owner types or changes the address/city
            $("#input_location_address").on('input', function() {
                manualPinMoved = false;
                clearTimeout(addressDebounceTimer);
                let val = $(this).val().trim();
                if (val.length >= 3) {
                    addressDebounceTimer = setTimeout(function() {
                        if (val !== lastGeocodedAddress && !manualPinMoved) {
                            geocodeAddress(val, { silent: true });
                        }
                    }, 700);
                }
            });

            $("#input_location_address").on('change', function() {
                clearTimeout(addressDebounceTimer);
                let val = $(this).val().trim();
                if (val && val !== lastGeocodedAddress && !manualPinMoved) {
                    geocodeAddress(val, { silent: true });
                }
            });

            // Ensure latest address is geocoded before saving if not manually pinned
            $("#frm_store_settings").on('submit', function(e) {
                if (isSubmittingForm) return true;
                let currentAddr = $("#input_location_address").val().trim();
                if (currentAddr && currentAddr !== lastGeocodedAddress && !manualPinMoved) {
                    e.preventDefault();
                    clearTimeout(addressDebounceTimer);
                    geocodeAddress(currentAddr, {
                        silent: true,
                        onDone: function() {
                            isSubmittingForm = true;
                            $("#frm_store_settings").trigger('submit');
                        }
                    });
                    return false;
                }
            });
        });
    </script>
</body>
</html>

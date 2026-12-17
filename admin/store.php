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
    <title>Stores Verification & Monitoring - Admin</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Delete Modal -->
    <div class="modal fade" id="deletedata" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Delete Store</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to permanently delete this store?</p>
                    <small class="text-muted">This will remove its listed garments, services, and associated reviews.</small>
                    <input type="hidden" id="delete_store_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeStoreModal()">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="delete_store()">Confirm Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit / Verification Modal -->
    <div class="modal fade" id="editdata" tabindex="-1">
        <form id="frm_edit_store" onsubmit="event.preventDefault(); update_store();">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="bi bi-shield-check me-2"></i>Verify & Audit Store</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_store_id">
                        <label class="form-label fw-semibold">Store Owner :</label>
                        <select id="edit_owner_id" class="form-select mb-2" required></select>

                        <label class="form-label fw-semibold">Store Name :</label>
                        <input type="text" id="edit_store_name" class="form-control mb-2" required>

                        <label class="form-label fw-semibold">Location / Address :</label>
                        <input type="text" id="edit_location" class="form-control mb-2" required>

                        <label class="form-label fw-semibold">Contact Information :</label>
                        <input type="text" id="edit_contact_information" class="form-control mb-2" required>

                        <label class="form-label fw-semibold">Description :</label>
                        <textarea id="edit_description" class="form-control mb-2" rows="3"></textarea>

                        <label class="form-label fw-semibold text-primary">Verification Status :</label>
                        <select id="edit_status" class="form-select mb-2 fw-bold">
                            <option value="Active">Active (Verified & Open for Orders)</option>
                            <option value="Pending Verification">Pending Verification (Under Review)</option>
                            <option value="Suspended">Suspended (Hidden from Customers)</option>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeStoreModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i> Save Verification</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Add Modal -->
    <div class="modal fade" id="savedata" tabindex="-1">
        <form id="frm_store" onsubmit="event.preventDefault(); add_store();">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="bi bi-shop me-2"></i>Register New Store</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold">Store Owner :</label>
                        <select id="owner_id" class="form-select mb-2" required></select>

                        <label class="form-label fw-semibold">Store Name :</label>
                        <input type="text" id="store_name" placeholder="e.g. Metro Print Works" class="form-control mb-2" required>

                        <label class="form-label fw-semibold">Location / Address :</label>
                        <input type="text" id="location" placeholder="City or Full Address" class="form-control mb-2" required>

                        <label class="form-label fw-semibold">Contact Information :</label>
                        <input type="text" id="contact_information" placeholder="Email, phone or hotline" class="form-control mb-2" required>

                        <label class="form-label fw-semibold">Description :</label>
                        <textarea id="description" placeholder="Specialties, turnaround time, equipment..." class="form-control mb-2" rows="3"></textarea>

                        <label class="form-label fw-semibold">Initial Status :</label>
                        <select id="status" class="form-select mb-2">
                            <option value="Active">Active (Verified)</option>
                            <option value="Pending Verification" selected>Pending Verification</option>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeStoreModal()">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Register Store</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Main Header -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-shield-check text-primary me-2"></i>Stores Verification & Monitoring</h2>
            <p class="text-muted mb-0">Verify merchant store applications, audit credentials, and monitor store operational status.</p>
        </div>
        <button onclick="showAddStoreModal()" class="btn btn-primary shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Register & Verify Store
        </button>
    </div>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-secondary mb-0">Registered Stores Directory</h5>
            <div class="w-25">
                <input type="text" id="search_store" class="form-control form-control-sm" placeholder="Search stores...">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th class="text-nowrap">#</th>
                        <th style="min-width:200px;">Store Details</th>
                        <th style="min-width:150px;">Store Owner</th>
                        <th style="min-width:190px;">Contact &amp; Location</th>
                        <th style="min-width:170px;">Verification Status</th>
                        <th class="text-end pe-3 text-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody id="tb_stores"></tbody>
            </table>
        </div>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/store.js"></script>
    <script>
        $(document).ready(function(){
            get_stores();
            $("#search_store").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#tb_stores tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
</body>
</html>


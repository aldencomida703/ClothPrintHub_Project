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
    <title>Store Owners Directory - Admin</title>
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
                    <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Delete Store Owner</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this store owner permanently?</p>
                    <small class="text-muted">This will remove their merchant profile and login account.</small>
                    <input type="hidden" id="delete_owner_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeOwnerModal()">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="delete_owner()">Confirm Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editdata" tabindex="-1">
        <form id="frm_edit_owner" onsubmit="event.preventDefault(); update_owner();">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Store Owner</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_owner_id">
                        <label class="form-label fw-semibold">Last Name :</label>
                        <input type="text" id="edit_lname" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">First Name :</label>
                        <input type="text" id="edit_fname" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">Email :</label>
                        <input type="email" id="edit_email" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">Contact No :</label>
                        <input type="text" id="edit_contact" class="form-control mb-2" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeOwnerModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Owner</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Add Modal -->
    <div class="modal fade" id="savedata" tabindex="-1">
        <form id="frm_owner" onsubmit="event.preventDefault(); add_owner();">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="bi bi-person-badge me-2"></i>Register Store Owner</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold">Last Name :</label>
                        <input type="text" id="owner_lname" placeholder="Last Name" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">First Name :</label>
                        <input type="text" id="owner_fname" placeholder="First Name" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">Email :</label>
                        <input type="email" id="owner_email" placeholder="Email" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">Contact No :</label>
                        <input type="text" id="owner_contact" placeholder="Contact No" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">Username :</label>
                        <input type="text" id="owner_username" placeholder="Username" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">Password :</label>
                        <input type="password" id="owner_password" placeholder="Password" class="form-control mb-2" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeOwnerModal()">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Add Owner</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Main Header -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-person-badge text-primary me-2"></i>Store Owners Directory</h2>
            <p class="text-muted mb-0">Merchant registry of individuals managing registered apparel print shops.</p>
        </div>
        <button onclick="showAddOwnerModal()" class="btn btn-primary shadow-sm">
            <i class="bi bi-person-plus me-1"></i> Register Owner
        </button>
    </div>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-secondary mb-0">Registered Store Owners</h5>
            <div class="w-25">
                <input type="text" id="search_owner" class="form-control form-control-sm" placeholder="Search owners...">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th class="text-nowrap">#</th>
                        <th style="min-width:180px;">Owner Name</th>
                        <th style="min-width:190px;">Email</th>
                        <th class="text-nowrap" style="min-width:140px;">Contact Number</th>
                        <th class="text-nowrap">Assigned Stores</th>
                        <th class="text-nowrap">Status</th>
                        <th class="text-end pe-3 text-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody id="tb_owners"></tbody>
            </table>
        </div>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/owner.js"></script>
    <script>
        $(document).ready(function(){
            get_owners();
            $("#search_owner").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#tb_owners tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
</body>
</html>

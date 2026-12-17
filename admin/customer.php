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
    <title>Customer Directory - Admin</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Delete Modal -->
    <div class="modal fade" id="deletedata" tabindex="-1">
        <form id="frm_delete">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Confirm Delete</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-1">Are you sure you want to delete this customer account?</p>
                        <small class="text-muted">This will remove their customer profile and linked user credentials.</small>
                        <input type="hidden" id="delete_id">
                        <input type="hidden" id="delete_user_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                        <button type="button" class="btn btn-danger" onclick="delete_customer()">Confirm Delete</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editdata" tabindex="-1">
        <form id="frm_edit" onsubmit="event.preventDefault(); updateCustomer();">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Customer</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_id">
                        <label class="form-label fw-semibold">Last Name :</label>
                        <input type="text" id="edit_lname" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">First Name :</label>
                        <input type="text" id="edit_fname" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">Email :</label>
                        <input type="email" id="edit_email" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">Contact No :</label>
                        <input type="text" id="edit_contact" class="form-control mb-2" required>
                        <label class="form-label fw-semibold">Address :</label>
                        <input type="text" id="edit_address" class="form-control mb-2" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Customer</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Add Modal -->
    <div class="modal fade" id="savedata" tabindex="-1">
        <form id="customer" onsubmit="event.preventDefault(); save();">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Add Customer</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold">Last Name :</label>
                        <input class="form-control mb-2" type="text" id="txtlname" placeholder="Last Name" required>
                        <label class="form-label fw-semibold">First Name :</label>
                        <input class="form-control mb-2" type="text" id="txtfname" placeholder="First Name" required>
                        <label class="form-label fw-semibold">Email :</label>
                        <input class="form-control mb-2" type="email" id="txtemail" placeholder="Email" required>
                        <label class="form-label fw-semibold">Contact No :</label>
                        <input class="form-control mb-2" type="text" id="txtcontact" placeholder="Contact No" required>
                        <label class="form-label fw-semibold">Address :</label>
                        <input class="form-control mb-2" type="text" id="txtaddress" placeholder="Address" required>
                        <label class="form-label fw-semibold">Username :</label>
                        <input class="form-control mb-2" type="text" id="txtusername" placeholder="Username" required>
                        <label class="form-label fw-semibold">Password :</label>
                        <input class="form-control mb-2" type="password" id="txtpassword" placeholder="Password" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Add Customer</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Main Header -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-people text-primary me-2"></i>Customers Directory</h2>
            <p class="text-muted mb-0">System-wide registry of customer accounts placing custom apparel orders.</p>
        </div>
        <button onclick="showSaveModal()" class="btn btn-primary shadow-sm">
            <i class="bi bi-person-plus me-1"></i> Add Customer
        </button>
    </div>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-secondary mb-0">Registered Customers</h5>
            <div class="w-25">
                <input type="text" id="search_customer" class="form-control form-control-sm" placeholder="Search customers...">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Last Name</th>
                        <th>First Name</th>
                        <th>Email / Username</th>
                        <th>Contact No</th>
                        <th>Delivery Address</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody id="tb_customers"></tbody>
            </table>
        </div>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/customer.js"></script>
    <script>
        $(document).ready(function(){
            get_customer();
            $("#search_customer").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#tb_customers tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
</body>
</html>


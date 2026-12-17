<?php
require_once __DIR__ . '/conn.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'customer') {
    header("Location: ../login.php");
    exit();
}

$user_id = intval($_SESSION['user']['user_id'] ?? 0);
$cust    = $_SESSION['user']['details']['customer'] ?? null;
$custId  = intval($cust['customer_id'] ?? 0);

if (!$custId && $user_id) {
    $cStmt = $conn->prepare("SELECT customer_id FROM tb_customer WHERE user_id = ?");
    $cStmt->execute([$user_id]);
    $custId = intval($cStmt->fetchColumn() ?: 0);
}

// Fetch fresh details from DB
$stmt = $conn->prepare("
    SELECT c.*, u.username
    FROM tb_customer c
    INNER JOIN tb_user u ON u.user_id = c.user_id
    WHERE c.customer_id = ?
");
$stmt->execute([$custId]);
$customerData = $stmt->fetch();

if (!$customerData) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - ClothPrintHub</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-person-gear text-primary me-2"></i>My Profile &amp; Personal Info</h2>
            <p class="text-muted mb-0">Manage and update your personal details, contact information, and login credentials.</p>
        </div>
        <div>
            <a href="dashboard.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white mb-4">

                <div id="alert_box" style="display:none;" class="alert alert-dismissible fade show mb-4" role="alert">
                    <span id="alert_msg"></span>
                    <button type="button" class="btn-close" onclick="$('#alert_box').hide()"></button>
                </div>

                <form id="frm_profile" onsubmit="event.preventDefault(); submitProfileUpdate();">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="bi bi-person-lines-fill text-primary me-2"></i>Personal Details
                    </h5>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control"
                                   value="<?= htmlspecialchars($customerData['first_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control"
                                   value="<?= htmlspecialchars($customerData['last_name'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= htmlspecialchars($customerData['email'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Contact Number</label>
                            <input type="text" name="contact_no" class="form-control"
                                   placeholder="e.g. 09123456789"
                                   value="<?= htmlspecialchars($customerData['contact_no'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Delivery / Shipping Address</label>
                        <textarea name="address" class="form-control" rows="2"
                                  placeholder="Full street address, barangay, city, province"><?= htmlspecialchars($customerData['address'] ?? '') ?></textarea>
                        <small class="text-muted">This address will be pre-filled when you place custom apparel print orders.</small>
                    </div>

                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">
                        <i class="bi bi-shield-lock text-primary me-2"></i>Account &amp; Security
                    </h5>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control"
                               value="<?= htmlspecialchars($customerData['username'] ?? '') ?>" required>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">New Password</label>
                            <input type="password" id="input_password" name="password" class="form-control"
                                   placeholder="Leave blank to keep current">
                            <small class="text-muted">Only fill if you want to change your password.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Confirm New Password</label>
                            <input type="password" id="input_password_confirm" class="form-control"
                                   placeholder="Re-enter new password">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <button type="reset" class="btn btn-outline-secondary px-4">Reset</button>
                        <button type="submit" id="btn_save_profile" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script>
        function submitProfileUpdate() {
            let pass = $('#input_password').val();
            let passConfirm = $('#input_password_confirm').val();

            if (pass !== '' && pass !== passConfirm) {
                showAlert('danger', 'New passwords do not match. Please re-type.');
                $('#input_password_confirm').focus();
                return;
            }

            let btn = $('#btn_save_profile');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving…');

            $.ajax({
                url: 'php/profile/update_profile.php',
                type: 'POST',
                data: $('#frm_profile').serialize(),
                dataType: 'json',
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Save Changes');
                    if (res.status === 'success') {
                        showAlert('success', res.message);
                        $('#input_password').val('');
                        $('#input_password_confirm').val('');
                        if (res.full_name) {
                            $('.sidebar .user-info .fw-bold').text(res.full_name);
                        }
                    } else {
                        showAlert('danger', res.message);
                    }
                },
                error: function(xhr, status, error) {
                    btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Save Changes');
                    showAlert('danger', 'Error updating profile: ' + (error || 'Network error'));
                }
            });
        }

        function showAlert(type, msg) {
            let box = $('#alert_box');
            box.removeClass('alert-success alert-danger alert-warning alert-info')
               .addClass('alert-' + type)
               .show();
            $('#alert_msg').text(msg);
            $('html, body').animate({ scrollTop: box.offset().top - 80 }, 300);
        }
    </script>
</body>
</html>

<?php
require_once __DIR__ . '/conn.php';

if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? '';
    if ($role === 'admin') {
        header("Location: admin/dashboard.php");
        exit();
    } elseif ($role === 'owner') {
        header("Location: owner/dashboard.php");
        exit();
    } elseif ($role === 'customer') {
        header("Location: customer/dashboard.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - ClothPrintHub</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0d6efd 0%, #0a369d 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }
        .register-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 560px;
        }
    </style>
</head>
<body>

    <div class="register-card p-4 p-sm-5">
        <div class="text-center mb-4">
            <div class="d-inline-flex p-3 rounded-circle bg-primary-subtle text-primary mb-2">
                <i class="bi bi-person-plus-fill fs-2"></i>
            </div>
            <h3 class="fw-bold mb-1">Join Cloth<span class="text-primary">Print</span>Hub</h3>
            <p class="text-muted small">Register as a Customer or Print Shop Owner</p>
        </div>

        <div id="reg_alert" class="alert alert-danger py-2 small" style="display: none;"></div>

        <form id="frm_register" onsubmit="event.preventDefault(); doRegister();">
            <div class="mb-3">
                <label class="form-label fw-semibold">I want to register as :</label>
                <div class="d-flex gap-3">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="role" id="role_customer" value="customer" checked onchange="toggleStoreFields()">
                        <label class="form-check-label fw-semibold" for="role_customer">Customer</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="role" id="role_owner" value="owner" onchange="toggleStoreFields()">
                        <label class="form-check-label fw-semibold" for="role_owner">Shop Owner</label>
                    </div>
                </div>
            </div>

            <div class="row g-2 mb-2">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">First Name</label>
                    <input type="text" id="reg_fname" class="form-control" placeholder="First Name" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Last Name</label>
                    <input type="text" id="reg_lname" class="form-control" placeholder="Last Name" required>
                </div>
            </div>

            <div class="mb-2">
                <label class="form-label fw-semibold">Email Address (Username)</label>
                <input type="email" id="reg_email" class="form-control" placeholder="name@example.com" required>
            </div>

            <div class="mb-2">
                <label class="form-label fw-semibold">Contact Number</label>
                <input type="text" id="reg_contact" class="form-control" placeholder="0917-000-0000 (11 digits)" minlength="11" maxlength="15" required>
                <div class="form-text small text-muted">Must be at least 11 digits (e.g. 09170000000).</div>
            </div>

            <div class="mb-2">
                <label class="form-label fw-semibold">Address / City</label>
                <input type="text" id="reg_address" class="form-control" placeholder="Full address" required>
            </div>

            <div id="store_name_wrapper" class="mb-2" style="display: none;">
                <label class="form-label fw-semibold text-primary">Print Shop / Store Name</label>
                <input type="text" id="reg_store_name" class="form-control" placeholder="e.g. Apex Screen Printing">
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">Password</label>
                <input type="password" id="reg_password" class="form-control" placeholder="At least 6 characters" minlength="6" required>
                <div class="form-text small text-muted">Must be at least 6 characters long.</div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mb-3 shadow-sm">
                <i class="bi bi-check2-circle me-1"></i> Complete Registration
            </button>
        </form>

        <div class="text-center small text-muted">
            Already have an account? <a href="login.php" class="text-primary fw-semibold text-decoration-none">Sign In</a>
            <div class="mt-2"><a href="index.php" class="text-secondary text-decoration-none"><i class="bi bi-arrow-left"></i> Back to Homepage</a></div>
        </div>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleStoreFields(){
            if($("#role_owner").is(":checked")){
                $("#store_name_wrapper").slideDown();
            } else {
                $("#store_name_wrapper").slideUp();
            }
        }

        function doRegister(){
            let role = $("input[name='role']:checked").val();
            let fname = $("#reg_fname").val().trim();
            let lname = $("#reg_lname").val().trim();
            let email = $("#reg_email").val().trim();
            let contact = $("#reg_contact").val().trim();
            let address = $("#reg_address").val().trim();
            let password = $("#reg_password").val().trim();
            let store_name = $("#reg_store_name").val().trim();

            $("#reg_alert").hide();

            let cleanContact = contact.replace(/[^0-9]/g, '');
            if(cleanContact.length < 11){
                $("#reg_alert").text("Contact number must be at least 11 digits (e.g. 0917-000-0000).").fadeIn();
                $("#reg_contact").focus();
                return;
            }

            if(password.length < 6){
                $("#reg_alert").text("Password must be at least 6 characters in length.").fadeIn();
                $("#reg_password").focus();
                return;
            }

            let btn = $("#frm_register button[type='submit']");
            let origHtml = btn.html();
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Registering...');

            function submitRegistration(lat, lng) {
                let payload = {
                    role: role,
                    fname: fname,
                    lname: lname,
                    email: email,
                    contact: contact,
                    address: address,
                    password: password,
                    store_name: store_name
                };
                if (lat !== null && lng !== null) {
                    payload.latitude = lat;
                    payload.longitude = lng;
                }

                $.ajax({
                    url: 'php/auth/register.php',
                    type: 'POST',
                    data: payload,
                    dataType: 'json',
                    success: function(res){
                        btn.prop('disabled', false).html(origHtml);
                        if(res.status === 'success'){
                            alert(res.message);
                            window.location.href = 'login.php';
                        } else {
                            $("#reg_alert").text(res.message).fadeIn();
                        }
                    },
                    error: function(){
                        btn.prop('disabled', false).html(origHtml);
                        $("#reg_alert").text("Registration error.").fadeIn();
                    }
                });
            }

            if (role === 'owner' && address) {
                $.ajax({
                    url: 'https://nominatim.openstreetmap.org/search',
                    type: 'GET',
                    data: { format: 'json', limit: 1, q: address + ', Philippines' },
                    dataType: 'json',
                    timeout: 4000,
                    success: function(geo) {
                        if (geo && geo.length > 0) {
                            submitRegistration(parseFloat(geo[0].lat), parseFloat(geo[0].lon));
                        } else {
                            // Fallback to Lambunao, Iloilo default
                            submitRegistration(11.0553, 122.4820);
                        }
                    },
                    error: function() {
                        submitRegistration(11.0553, 122.4820);
                    }
                });
            } else {
                submitRegistration(null, null);
            }
        }
    </script>
</body>
</html>

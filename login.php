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

$errorMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $errorMsg = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM tb_user WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
            $extra = [];
            $role = $user['role'];
            $redirect = 'login.php';

            if ($role === 'customer') {
                $custStmt = $conn->prepare("SELECT * FROM tb_customer WHERE user_id = ?");
                $custStmt->execute([$user['user_id']]);
                $extra['customer'] = $custStmt->fetch();
                $redirect = 'customer/dashboard.php';
            } elseif ($role === 'owner') {
                $ownerStmt = $conn->prepare("SELECT * FROM tb_owner WHERE user_id = ?");
                $ownerStmt->execute([$user['user_id']]);
                $owner = $ownerStmt->fetch();
                $extra['owner'] = $owner;
                if ($owner) {
                    $storeStmt = $conn->prepare("SELECT * FROM tb_store WHERE owner_id = ? LIMIT 1");
                    $storeStmt->execute([$owner['owner_id']]);
                    $extra['store'] = $storeStmt->fetch();
                }
                $redirect = 'owner/dashboard.php';
            } elseif ($role === 'admin') {
                $redirect = 'admin/dashboard.php';
            }

            $_SESSION['user'] = [
                'user_id' => $user['user_id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'details' => $extra
            ];

            header("Location: $redirect");
            exit();
        } else {
            $errorMsg = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - ClothPrintHub</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0d6efd 0%, #0a369d 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
        }
        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 440px;
        }
    </style>
</head>
<body>

    <div class="login-card p-4 p-sm-5">
        <div class="text-center mb-4">
            <div class="d-inline-flex p-3 rounded-circle bg-primary-subtle text-primary mb-2">
                <i class="bi bi-printer-fill fs-1"></i>
            </div>
            <h3 class="fw-bold mb-1">Cloth<span class="text-primary">Print</span>Hub</h3>
            <p class="text-muted small">Sign in to manage custom prints, orders & stores</p>
        </div>

        <?php if ($errorMsg): ?>
            <div class="alert alert-danger py-2 small"><?= htmlspecialchars($errorMsg) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="mb-3">
                <label class="form-label fw-semibold">Username or Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="example@gmail.com" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mb-3 shadow-sm">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
            </button>
        </form>

        <div class="text-center small text-muted">
            Don't have an account yet? <a href="register.php" class="text-primary fw-semibold text-decoration-none">Create Account</a>
            <div class="mt-2"><a href="index.php" class="text-secondary text-decoration-none"><i class="bi bi-arrow-left"></i> Back to Homepage</a></div>
        </div>
    </div>

</body>
</html>

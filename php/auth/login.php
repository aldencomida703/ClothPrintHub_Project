<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($username) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter username and password.']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT * FROM tb_user WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid username or password.']);
        exit;
    }

    $valid = password_verify($password, $user['password']) || ($password === $user['password']);

    if (!$valid) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid username or password.']);
        exit;
    }

    // Attach role-specific metadata
    $extra = [];
    $redirect = 'dashboard.php';

    if ($user['role'] === 'customer') {
        $custStmt = $conn->prepare("SELECT * FROM tb_customer WHERE user_id = ?");
        $custStmt->execute([$user['user_id']]);
        $extra['customer'] = $custStmt->fetch();
        $redirect = 'customer_portal.php';
    } elseif ($user['role'] === 'owner') {
        $ownerStmt = $conn->prepare("SELECT * FROM tb_owner WHERE user_id = ?");
        $ownerStmt->execute([$user['user_id']]);
        $owner = $ownerStmt->fetch();
        $extra['owner'] = $owner;
        if ($owner) {
            $storeStmt = $conn->prepare("SELECT * FROM tb_store WHERE owner_id = ? LIMIT 1");
            $storeStmt->execute([$owner['owner_id']]);
            $extra['store'] = $storeStmt->fetch();
        }
        $redirect = 'owner_dashboard.php';
    } elseif ($user['role'] === 'admin') {
        $redirect = 'dashboard.php';
    }

    $_SESSION['user'] = [
        'user_id' => $user['user_id'],
        'username' => $user['username'],
        'role' => $user['role'],
        'details' => $extra
    ];

    echo json_encode([
        'status' => 'success',
        'message' => 'Login successful!',
        'role' => $user['role'],
        'redirect' => $redirect
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

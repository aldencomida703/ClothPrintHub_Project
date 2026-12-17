<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'customer') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = intval($_SESSION['user']['user_id'] ?? 0);
$cust    = $_SESSION['user']['details']['customer'] ?? null;
$custId  = intval($cust['customer_id'] ?? 0);

if (!$custId && $user_id) {
    $cStmt = $conn->prepare("SELECT customer_id FROM tb_customer WHERE user_id = ?");
    $cStmt->execute([$user_id]);
    $custId = intval($cStmt->fetchColumn() ?: 0);
}

if (!$custId || !$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Customer account not found.']);
    exit;
}

$first_name = trim($_POST['first_name'] ?? '');
$last_name  = trim($_POST['last_name']  ?? '');
$email      = trim($_POST['email']      ?? '');
$contact_no = trim($_POST['contact_no'] ?? '');
$address    = trim($_POST['address']    ?? '');
$username   = trim($_POST['username']   ?? '');
$password   = trim($_POST['password']   ?? '');

if ($first_name === '' || $last_name === '' || $email === '' || $username === '') {
    echo json_encode(['status' => 'error', 'message' => 'First name, last name, email, and username are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide a valid email address.']);
    exit;
}

try {
    // 1. Check if username is taken by another user
    $chkUser = $conn->prepare("SELECT user_id FROM tb_user WHERE username = ? AND user_id != ?");
    $chkUser->execute([$username, $user_id]);
    if ($chkUser->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Username is already taken by another user.']);
        exit;
    }

    // 2. Check if email is taken by another customer
    $chkCust = $conn->prepare("SELECT customer_id FROM tb_customer WHERE email = ? AND customer_id != ?");
    $chkCust->execute([$email, $custId]);
    if ($chkCust->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Email address is already in use by another account.']);
        exit;
    }

    $conn->beginTransaction();

    // 3. Update tb_customer
    $upCust = $conn->prepare("
        UPDATE tb_customer
        SET first_name = ?, last_name = ?, email = ?, contact_no = ?, address = ?
        WHERE customer_id = ?
    ");
    $upCust->execute([$first_name, $last_name, $email, $contact_no, $address, $custId]);

    // 4. Update tb_user (username, and optionally password)
    if ($password !== '') {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $upUser = $conn->prepare("UPDATE tb_user SET username = ?, password = ? WHERE user_id = ?");
        $upUser->execute([$username, $hashed, $user_id]);
    } else {
        $upUser = $conn->prepare("UPDATE tb_user SET username = ? WHERE user_id = ?");
        $upUser->execute([$username, $user_id]);
    }

    $conn->commit();

    // 5. Update session details immediately
    $_SESSION['user']['username'] = $username;
    if (!isset($_SESSION['user']['details']['customer'])) {
        $_SESSION['user']['details']['customer'] = [];
    }
    $_SESSION['user']['details']['customer']['customer_id'] = $custId;
    $_SESSION['user']['details']['customer']['first_name']  = $first_name;
    $_SESSION['user']['details']['customer']['last_name']   = $last_name;
    $_SESSION['user']['details']['customer']['email']       = $email;
    $_SESSION['user']['details']['customer']['contact_no']  = $contact_no;
    $_SESSION['user']['details']['customer']['address']     = $address;

    echo json_encode([
        'status' => 'success',
        'message' => 'Your personal information has been updated successfully!',
        'full_name' => $first_name . ' ' . $last_name
    ]);
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

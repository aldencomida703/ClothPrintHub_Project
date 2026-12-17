<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$role = trim($_POST['role'] ?? 'customer');
$lname = trim($_POST['lname'] ?? '');
$fname = trim($_POST['fname'] ?? '');
$email = trim($_POST['email'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$address = trim($_POST['address'] ?? '');
$password = trim($_POST['password'] ?? '');
$store_name = trim($_POST['store_name'] ?? '');

if (empty($lname) || empty($fname) || empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
    exit;
}

try {
    $conn->beginTransaction();

    $check = $conn->prepare("SELECT user_id FROM tb_user WHERE username = ?");
    $check->execute([$email]);
    if ($check->rowCount() > 0) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'An account with this email already exists.']);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $userStmt = $conn->prepare("INSERT INTO tb_user (username, password, role) VALUES (?, ?, ?)");
    $userStmt->execute([$email, $hashed, $role]);
    $user_id = $conn->lastInsertId();

    if ($role === 'owner') {
        $ownerStmt = $conn->prepare("INSERT INTO tb_owner (last_name, first_name, email, contact_no, status, user_id) VALUES (?, ?, ?, ?, 'Active', ?)");
        $ownerStmt->execute([$lname, $fname, $email, $contact, $user_id]);
        $owner_id = $conn->lastInsertId();

        if (!empty($store_name)) {
            $storeStmt = $conn->prepare("INSERT INTO tb_store (owner_id, store_name, description, location, contact_information, status) VALUES (?, ?, ?, ?, ?, 'Pending Verification')");
            $storeStmt->execute([$owner_id, $store_name, 'Custom printing and apparel shop', $address, $contact]);
        }
    } else {
        $custStmt = $conn->prepare("INSERT INTO tb_customer (last_name, first_name, email, contact_no, address, user_id) VALUES (?, ?, ?, ?, ?, ?)");
        $custStmt->execute([$lname, $fname, $email, $contact, $address, $user_id]);
    }

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Registration successful! You may now log in.']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


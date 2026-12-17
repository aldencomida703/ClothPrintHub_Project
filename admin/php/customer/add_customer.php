<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$lname = trim($_POST['lname'] ?? '');
$fname = trim($_POST['fname'] ?? '');
$email = trim($_POST['email'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$address = trim($_POST['address'] ?? '');
$password = trim($_POST['password'] ?? '');
$role = trim($_POST['role'] ?? 'customer');

if (empty($lname) || empty($fname) || empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields (Last Name, First Name, Email, Password).']);
    exit;
}

try {
    $conn->beginTransaction();

    // Check if email/username already exists in tb_user
    $checkUser = $conn->prepare("SELECT user_id FROM tb_user WHERE username = ?");
    $checkUser->execute([$email]);
    if ($checkUser->rowCount() > 0) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'An account with this email already exists.']);
        exit;
    }

    // Insert user
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $userStmt = $conn->prepare("INSERT INTO tb_user (username, password, role) VALUES (?, ?, ?)");
    $userStmt->execute([$email, $hashedPassword, $role]);
    $user_id = $conn->lastInsertId();

    // Insert customer
    $custStmt = $conn->prepare("INSERT INTO tb_customer (last_name, first_name, email, contact_no, address, user_id) VALUES (?, ?, ?, ?, ?, ?)");
    $custStmt->execute([$lname, $fname, $email, $contact, $address, $user_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Customer added successfully!']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


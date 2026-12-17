<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$lname = trim($_POST['lname'] ?? '');
$fname = trim($_POST['fname'] ?? '');
$email = trim($_POST['email'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$status = trim($_POST['status'] ?? 'Active');
$password = trim($_POST['password'] ?? '');
$username = trim($_POST['username'] ?? $email);

if (empty($lname) || empty($fname) || empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide required fields (Last Name, First Name, Email, Password).']);
    exit;
}

try {
    $conn->beginTransaction();

    $check = $conn->prepare("SELECT user_id FROM tb_user WHERE username = ?");
    $check->execute([$username]);
    if ($check->rowCount() > 0) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'An account with this username/email already exists.']);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $userStmt = $conn->prepare("INSERT INTO tb_user (username, password, role) VALUES (?, ?, 'owner')");
    $userStmt->execute([$username, $hashed]);
    $user_id = $conn->lastInsertId();

    $ownerStmt = $conn->prepare("INSERT INTO tb_owner (last_name, first_name, email, contact_no, status, user_id) VALUES (?, ?, ?, ?, ?, ?)");
    $ownerStmt->execute([$lname, $fname, $email, $contact, $status, $user_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Store Owner added successfully!']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


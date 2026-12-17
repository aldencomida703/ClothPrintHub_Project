<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$id = $_POST['id'] ?? null;
$lname = trim($_POST['lname'] ?? '');
$fname = trim($_POST['fname'] ?? '');
$email = trim($_POST['email'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$address = trim($_POST['address'] ?? '');

if (!$id || empty($lname) || empty($fname) || empty($email)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide customer ID and required fields.']);
    exit;
}

try {
    $conn->beginTransaction();

    // Get current user_id
    $stmt = $conn->prepare("SELECT user_id, email FROM tb_customer WHERE customer_id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();

    if (!$current) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Customer not found.']);
        exit;
    }

    // Check if new email is taken by another user
    if ($email !== $current['email']) {
        $check = $conn->prepare("SELECT user_id FROM tb_user WHERE username = ? AND user_id != ?");
        $check->execute([$email, $current['user_id']]);
        if ($check->rowCount() > 0) {
            $conn->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'This email is already in use by another account.']);
            exit;
        }

        // Update username in tb_user
        $upUser = $conn->prepare("UPDATE tb_user SET username = ? WHERE user_id = ?");
        $upUser->execute([$email, $current['user_id']]);
    }

    // Update tb_customer
    $upCust = $conn->prepare("
        UPDATE tb_customer 
        SET last_name = ?, first_name = ?, email = ?, contact_no = ?, address = ?
        WHERE customer_id = ?
    ");
    $upCust->execute([$lname, $fname, $email, $contact, $address, $id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Customer updated successfully!']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


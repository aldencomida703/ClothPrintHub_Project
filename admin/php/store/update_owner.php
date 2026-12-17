<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../conn.php';

$owner_id = $_POST['owner_id'] ?? $_POST['id'] ?? null;
$lname = trim($_POST['lname'] ?? '');
$fname = trim($_POST['fname'] ?? '');
$email = trim($_POST['email'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$status = trim($_POST['status'] ?? 'Active');

if (!$owner_id || empty($lname) || empty($fname) || empty($email)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide Owner ID and required fields.']);
    exit;
}

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare("SELECT user_id, email FROM tb_owner WHERE owner_id = ?");
    $stmt->execute([$owner_id]);
    $current = $stmt->fetch();

    if (!$current) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Owner not found.']);
        exit;
    }

    if ($email !== $current['email']) {
        $upUser = $conn->prepare("UPDATE tb_user SET username = ? WHERE user_id = ?");
        $upUser->execute([$email, $current['user_id']]);
    }

    $upOwner = $conn->prepare("
        UPDATE tb_owner
        SET last_name = ?, first_name = ?, email = ?, contact_no = ?, status = ?
        WHERE owner_id = ?
    ");
    $upOwner->execute([$lname, $fname, $email, $contact, $status, $owner_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Owner updated successfully!']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


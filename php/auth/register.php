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
$latitude = isset($_POST['latitude']) && is_numeric($_POST['latitude']) ? (float)$_POST['latitude'] : null;
$longitude = isset($_POST['longitude']) && is_numeric($_POST['longitude']) ? (float)$_POST['longitude'] : null;

if (empty($lname) || empty($fname) || empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
    exit;
}

$cleanContact = preg_replace('/[^0-9]/', '', $contact);
if (strlen($cleanContact) < 11) {
    echo json_encode(['status' => 'error', 'message' => 'Contact number must be at least 11 digits (e.g. 0917-000-0000).']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters in length.']);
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
            if ($latitude === null || $longitude === null) {
                $latitude = 11.0553;
                $longitude = 122.4820;
                if (!empty($address)) {
                    $geoUrl = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' . urlencode($address . ', Philippines');
                    $ctx = stream_context_create([
                        'http' => [
                            'timeout' => 3,
                            'header' => "User-Agent: ClothPrintHub/1.0\r\n"
                        ]
                    ]);
                    $geoJson = @file_get_contents($geoUrl, false, $ctx);
                    if ($geoJson !== false) {
                        $geoData = json_decode($geoJson, true);
                        if (!empty($geoData[0]['lat']) && !empty($geoData[0]['lon'])) {
                            $latitude = (float)$geoData[0]['lat'];
                            $longitude = (float)$geoData[0]['lon'];
                        }
                    }
                }
            }
            $storeStmt = $conn->prepare("INSERT INTO tb_store (owner_id, store_name, description, location, latitude, longitude, contact_information, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending Verification')");
            $storeStmt->execute([$owner_id, $store_name, 'Custom printing and apparel shop', $address, $latitude, $longitude, $contact]);
        }
    } else {
        $custStmt = $conn->prepare("INSERT INTO tb_customer (last_name, first_name, email, contact_no, address, user_id) VALUES (?, ?, ?, ?, ?, ?)");
        $custStmt->execute([$lname, $fname, $email, $contact, $address, $user_id]);
    }

    $conn->commit();
    $msg = ($role === 'owner' && !empty($store_name))
        ? 'Registration successful! Your shop is pending admin verification before it appears to customers. You may now log in.'
        : 'Registration successful! You may now log in.';
    echo json_encode(['status' => 'success', 'message' => $msg]);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../conn.php';

function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

function isLoggedIn() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']['user_id']);
}

function getRole() {
    return $_SESSION['user']['role'] ?? 'guest';
}

function requireLogin($redirect = 'login.php') {
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit;
    }
}

function requireRole($allowedRoles, $redirect = 'login.php') {
    requireLogin($redirect);
    $role = getRole();
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    if (!in_array($role, $allowedRoles)) {
        if ($role === 'admin') {
            header("Location: dashboard.php");
        } elseif ($role === 'owner') {
            header("Location: owner_dashboard.php");
        } elseif ($role === 'customer') {
            header("Location: customer_portal.php");
        } else {
            header("Location: $redirect");
        }
        exit;
    }
}

function getOwnerInfo($conn) {
    $user = getCurrentUser();
    if (!$user || $user['role'] !== 'owner') {
        return null;
    }
    $stmt = $conn->prepare("
        SELECT o.*, s.store_id, s.store_name, s.status AS store_status, s.location AS store_location, s.latitude AS store_lat, s.longitude AS store_lng, s.contact_information AS store_contact, s.description AS store_desc
        FROM tb_owner o
        LEFT JOIN tb_store s ON o.owner_id = s.owner_id
        WHERE o.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$user['user_id']]);
    return $stmt->fetch();
}

function getCustomerId($conn) {
    $user = getCurrentUser();
    if (!$user || $user['role'] !== 'customer') {
        return null;
    }
    $stmt = $conn->prepare("SELECT customer_id FROM tb_customer WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user['user_id']]);
    return $stmt->fetchColumn();
}

function getCustomerInfo($conn) {
    $user = getCurrentUser();
    if (!$user || $user['role'] !== 'customer') {
        return null;
    }
    $stmt = $conn->prepare("SELECT * FROM tb_customer WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user['user_id']]);
    return $stmt->fetch();
}
?>

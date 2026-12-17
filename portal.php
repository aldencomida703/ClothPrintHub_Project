<?php
require_once __DIR__ . '/conn.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['user']['role'] ?? '';
if ($role === 'admin') {
    header("Location: admin/dashboard.php");
} elseif ($role === 'owner') {
    header("Location: owner/dashboard.php");
} elseif ($role === 'customer') {
    header("Location: customer/dashboard.php");
} else {
    header("Location: login.php");
}
exit();

<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: app/auth/login.php');
    exit;
}

// Redirect based on role
switch ($_SESSION['role']) {
    case 'admin':
        header('Location: admin/dashboard.php');
        break;
    case 'manager':
        header('Location: app/manager/dashboard.php');
        break;
    default:
        session_destroy();
        header('Location: app/auth/login.php');
        break;
}
exit;
?>
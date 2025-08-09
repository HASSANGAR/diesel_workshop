<?php
require_once 'config.php';

// If the user is already logged in, redirect based on their role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin_dashboard.php');
        exit();
    } else {
        header('Location: employee_dashboard.php');
        exit();
    }
}

// Otherwise show the login page
header('Location: login.php');
exit();
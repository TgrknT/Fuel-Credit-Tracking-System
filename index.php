<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config/db.php';

// Eğer kullanıcı zaten giriş yapmışsa, rolüne göre yönlendir
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'superadmin':
            redirect('superadmin/dashboard.php');
            break;
        case 'admin':
            redirect('admin/dashboard.php');
            break;
        case 'user':
            redirect('user/bekleyen.php');
            break;
    }
}

// Giriş yapmamışsa login sayfasına yönlendir
redirect('login.php');
?>

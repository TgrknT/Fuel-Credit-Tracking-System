<?php
/**
 * Superadmin Çıkış Sayfası
 * Superadmin Logout Page
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/auth.php';

// Kullanıcı çıkışı yap
logout();
?>

<?php
/**
 * Kimlik Doğrulama ve Yetkilendirme Sistemi
 * Authentication and Authorization System
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

/**
 * Kullanıcı girişi yapar
 * Performs user login
 */
function login($username, $password) {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("SELECT id, name, email, password, role, company_id FROM users WHERE name = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['company_id'] = $user['company_id'];
        
        return true;
    }
    
    return false;
}

/**
 * Kullanıcı çıkışı yapar
 * Performs user logout
 */
function logout() {
    session_destroy();
    redirect('login.php');
}

/**
 * Kullanıcının giriş yapıp yapmadığını kontrol eder
 * Checks if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Kullanıcının belirli bir role sahip olup olmadığını kontrol eder
 * Checks if user has specific role
 */
function hasRole($requiredRole) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = $_SESSION['role'];
    
    // Rol hiyerarşisi: superadmin > admin > user
    $roleHierarchy = [
        'user' => 1,
        'admin' => 2,
        'superadmin' => 3
    ];
    
    return $roleHierarchy[$userRole] >= $roleHierarchy[$requiredRole];
}

/**
 * Sayfayı rol bazlı korur
 * Protects page based on role
 */
function requireRole($requiredRole) {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
    
    // Array ise herhangi bir rol yeterli
    if (is_array($requiredRole)) {
        $hasAnyRole = false;
        foreach ($requiredRole as $role) {
            if (hasRole($role)) {
                $hasAnyRole = true;
                break;
            }
        }
        if (!$hasAnyRole) {
            redirect('login.php?error=unauthorized');
        }
    } else {
        // String ise tek rol kontrolü
        if (!hasRole($requiredRole)) {
            redirect('login.php?error=unauthorized');
        }
    }
}

/**
 * Kullanıcı bilgilerini getirir
 * Gets user information
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    // Veritabanından güncel kullanıcı bilgilerini al (company_id dahil)
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, name, email, role, company_id FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        return [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'company_id' => $user['company_id']
        ];
    }
    
    return null;
}

/**
 * Güvenli şifre oluşturur
 * Creates secure password
 */
function createPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Güvenli şifre doğrular
 * Verifies secure password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * CSRF token oluşturur
 * Creates CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF token doğrular
 * Verifies CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>

<?php
/**
 * Ortak Header Dosyası
 * Common Header File
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUser = null;
if (isset($_SESSION['user_id'])) {
    $currentUser = [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role'],
        'company_id' => $_SESSION['company_id'] ?? null
    ];
}

// Rol bazlı renk kodları
$roleColors = [
    'superadmin' => 'dark',
    'admin' => 'secondary',
    'user' => 'success'
];

$currentRoleColor = isset($currentUser['role']) ? $roleColors[$currentUser['role']] : 'primary';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Veresiye Takip Sistemi</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        .navbar-brand {
            font-weight: bold;
        }
        
        .role-badge {
            font-size: 0.8em;
        }
        
        .status-beklemede {
            background-color: #fff3cd !important;
            border-color: #ffeaa7 !important;
        }
        
        .status-dolum-yapildi {
            background-color: #d1edff !important;
            border-color: #74c0fc !important;
        }
        
        .card-hover:hover {
            transform: translateY(-2px);
            transition: transform 0.2s ease-in-out;
        }
        
        .table-responsive {
            border-radius: 0.375rem;
        }
        
        .btn-group-vertical .btn {
            margin-bottom: 0.25rem;
        }
        
        @media (max-width: 768px) {
            .navbar-nav {
                text-align: center;
            }
            
            .table-responsive {
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body class="bg-light">
    <?php if ($currentUser): ?>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-<?php echo $currentRoleColor; ?> bg-<?php echo $currentRoleColor; ?>">
        <div class="container-fluid">
            <a class="navbar-brand text-white" href="<?php echo getDashboardUrl($currentUser['role']); ?>">
                <i class="fas fa-gas-pump me-2"></i>Veresiye Takip
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php echo getNavigationMenu($currentUser['role']); ?>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($currentUser['name']); ?>
                            <span class="badge bg-light text-<?php echo $currentRoleColor; ?> role-badge ms-1">
                                <?php echo ucfirst($currentUser['role']); ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?php 
                                switch($currentUser['role']) {
                                    case 'superadmin':
                                        echo url('superadmin/logout.php');
                                        break;
                                    case 'admin':
                                        echo url('admin/logout.php');
                                        break;
                                    case 'user':
                                        echo url('user/logout.php');
                                        break;
                                    default:
                                        echo url('logout.php');
                                }
                            ?>"><i class="fas fa-sign-out-alt me-2"></i>Çıkış Yap</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="container-fluid mt-4 main-content">
        <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success_message']); endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['error_message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error_message']); endif; ?>

<?php
/**
 * Rol bazlı dashboard URL'i döndürür
 * Returns dashboard URL based on role
 */
function getDashboardUrl($role) {
    switch ($role) {
        case 'superadmin':
            return url('superadmin/dashboard.php');
        case 'admin':
            return url('admin/dashboard.php');
        case 'user':
            return url('user/bekleyen.php');
        default:
            return url('login.php');
    }
}

/**
 * Rol bazlı navigasyon menüsü oluşturur
 * Creates navigation menu based on role
 */
function getNavigationMenu($role) {
    $menu = '';
    
    switch ($role) {
        case 'superadmin':
            $menu = '
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('superadmin/dashboard.php') . '">
                        <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('superadmin/companies.php') . '">
                        <i class="fas fa-building me-1"></i>Firmalar
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('superadmin/users.php') . '">
                        <i class="fas fa-users me-1"></i>Kullanıcılar
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('superadmin/records.php') . '">
                        <i class="fas fa-database me-1"></i>Kayıtlar
                    </a>
                </li>
';
            break;
            
        case 'admin':
            $menu = '
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('admin/dashboard.php') . '">
                        <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('admin/add_vehicle.php') . '">
                        <i class="fas fa-gas-pump me-1"></i>Dolum İste
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('admin/vehicles.php') . '">
                        <i class="fas fa-car me-1"></i>Araç Kaydet
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('admin/records.php') . '">
                        <i class="fas fa-list me-1"></i>Kayıtlar
                    </a>
                </li>';
            break;
            
        case 'user':
            $menu = '
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('user/bekleyen.php') . '">
                        <i class="fas fa-clock me-1"></i>Bekleyen Araçlar
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="' . url('user/dolumlar.php') . '">
                        <i class="fas fa-gas-pump me-1"></i>Dolumlarım
                    </a>
                </li>';
            break;
    }
    
    return $menu;
}
?>

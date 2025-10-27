<?php
/**
 * Superadmin Dashboard Sayfası
 * Superadmin Dashboard Page
 */

require_once '../includes/auth.php';

// Superadmin rolü kontrolü
requireRole('superadmin');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// Sistem istatistikleri
// Toplam kullanıcı sayısı
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users");
$stmt->execute();
$totalUsers = $stmt->fetchColumn();

// Admin sayısı
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
$stmt->execute();
$adminCount = $stmt->fetchColumn();

// User sayısı
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'user'");
$stmt->execute();
$userCount = $stmt->fetchColumn();

// Toplam dolum sayısı
$stmt = $pdo->prepare("SELECT COUNT(*) FROM records WHERE status = 'Dolum yapıldı'");
$stmt->execute();
$totalFuelings = $stmt->fetchColumn();

// Toplam tutar
$stmt = $pdo->prepare("SELECT SUM(price) FROM records WHERE status = 'Dolum yapıldı'");
$stmt->execute();
$totalAmount = $stmt->fetchColumn() ?: 0;

// Bekleyen araç sayısı
$stmt = $pdo->prepare("SELECT COUNT(*) FROM records WHERE status = 'Beklemede'");
$stmt->execute();
$pendingVehicles = $stmt->fetchColumn();

// Bu ayki istatistikler
$monthStart = date('Y-m-01');
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count, SUM(price) as total 
    FROM records 
    WHERE status = 'Dolum yapıldı' AND filled_at >= ?
");
$stmt->execute([$monthStart]);
$monthlyStats = $stmt->fetch();

// Bugünkü istatistikler
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count, SUM(price) as total 
    FROM records 
    WHERE status = 'Dolum yapıldı' AND DATE(filled_at) = ?
");
$stmt->execute([$today]);
$todayStats = $stmt->fetch();

// En aktif kullanıcılar
$stmt = $pdo->prepare("
    SELECT u.name, u.email, COUNT(r.id) as fueling_count, SUM(r.price) as total_spent
    FROM users u 
    LEFT JOIN records r ON u.id = r.user_id AND r.status = 'Dolum yapıldı'
    WHERE u.role = 'user'
    GROUP BY u.id 
    ORDER BY fueling_count DESC 
    LIMIT 5
");
$stmt->execute();
$topUsers = $stmt->fetchAll();

// Son aktiviteler
$stmt = $pdo->prepare("
    SELECT r.*, 
           admin.name as admin_name, 
           user.name as user_name 
    FROM records r 
    LEFT JOIN users admin ON r.admin_id = admin.id 
    LEFT JOIN users user ON r.user_id = user.id 
    ORDER BY COALESCE(r.filled_at, r.created_at) DESC 
    LIMIT 10
");
$stmt->execute();
$recentActivities = $stmt->fetchAll();

$pageTitle = 'Superadmin Dashboard';
include '../includes/header.php';
?>

<!-- Hoş Geldiniz Bölümü -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body bg-gradient-dark text-white rounded-3">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-2">
                            <i class="fas fa-crown me-2"></i>Superadmin Dashboard
                        </h2>
                        <p class="mb-0 opacity-75">
                            <i class="fas fa-user-crown me-2"></i>Hoş geldiniz, <?php echo htmlspecialchars($currentUser['name']); ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="d-flex flex-column">
                            <span class="h5 mb-0"><?php echo date('d.m.Y'); ?></span>
                            <small class="opacity-75"><?php echo date('l'); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ana İstatistik Kartları -->
<div class="row mb-4">
    <div class="col-lg-6 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-users fa-2x text-primary"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-primary"><?php echo $totalUsers; ?></h3>
                <p class="text-muted mb-0">Toplam Kullanıcı</p>
                <small class="text-muted"><?php echo $adminCount; ?> admin, <?php echo $userCount; ?> user</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-success bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-gas-pump fa-2x text-success"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-success"><?php echo number_format($totalFuelings); ?></h3>
                <p class="text-muted mb-0">Toplam Dolum</p>
                <small class="text-muted">Tüm zamanlar</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-clock fa-2x text-warning"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-warning"><?php echo $pendingVehicles; ?></h3>
                <p class="text-muted mb-0">Bekleyen Araçlar</p>
                <small class="text-muted">Dolum bekliyor</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-info bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-lira-sign fa-2x text-info"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-info"><?php echo number_format($totalAmount, 2); ?> ₺</h3>
                <p class="text-muted mb-0">Toplam Tutar</p>
                <small class="text-muted">Tüm zamanlar</small>
            </div>
        </div>
    </div>
</div>

<!-- Aylık ve Günlük Özet -->
<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-success bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-calendar-alt text-success"></i>
                    </div>
                    <h5 class="mb-0">Bu Ay</h5>
                </div>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success mb-1"><?php echo $monthlyStats['count'] ?? 0; ?></h4>
                        <small class="text-muted">Dolum Sayısı</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-success mb-1"><?php echo number_format($monthlyStats['total'] ?? 0, 2); ?> ₺</h4>
                        <small class="text-muted">Toplam Tutar</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-calendar-day text-primary"></i>
                    </div>
                    <h5 class="mb-0">Bugün</h5>
                </div>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-primary mb-1"><?php echo $todayStats['count'] ?? 0; ?></h4>
                        <small class="text-muted">Dolum Sayısı</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-primary mb-1"><?php echo number_format($todayStats['total'] ?? 0, 2); ?> ₺</h4>
                        <small class="text-muted">Toplam Tutar</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hızlı Erişim Butonları -->
<div class="row mb-4">
    <div class="col-lg-6 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="bg-primary bg-opacity-10 rounded-circle p-3 d-inline-block mb-3">
                    <i class="fas fa-users fa-2x text-primary"></i>
                </div>
                <h5 class="card-title">Kullanıcı Yönetimi</h5>
                <p class="card-text text-muted">Kullanıcı ekle, düzenle ve sil</p>
                <a href="users.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-user-plus me-1"></i>Kullanıcılar
                </a>
            </div>
        </div>
    </div>
    
    
    
    <div class="col-lg-6 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="bg-warning bg-opacity-10 rounded-circle p-3 d-inline-block mb-3">
                    <i class="fas fa-download fa-2x text-warning"></i>
                </div>
                <h5 class="card-title">Excel Export</h5>
                <p class="card-text text-muted">Raporları Excel olarak indir</p>
                <a href="total.php?export=excel" class="btn btn-warning btn-sm">
                    <i class="fas fa-file-excel me-1"></i>Excel İndir
                </a>
            </div>
        </div>
    </div>
</div>

<!-- En Aktif Kullanıcılar ve Sistem Durumu -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-warning bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-trophy text-warning"></i>
                    </div>
                    <h5 class="mb-0">En Aktif Kullanıcılar</h5>
                </div>
            </div>
            <div class="card-body">
                <?php if ($topUsers): ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0">Kullanıcı</th>
                                <th class="border-0">Dolum</th>
                                <th class="border-0">Tutar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topUsers as $index => $user): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-primary me-2"><?php echo $index + 1; ?></span>
                                        <div>
                                            <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-success">
                                        <?php echo $user['fueling_count']; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-success">
                                        <?php echo number_format($user['total_spent'] ?: 0, 2); ?> ₺
                                    </strong>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center text-muted py-4">
                    <div class="bg-light rounded-circle p-3 d-inline-block mb-3">
                        <i class="fas fa-users fa-2x text-muted"></i>
                    </div>
                    <h6>Henüz aktivite bulunmuyor</h6>
                    <p class="mb-0">Kullanıcılar dolum yapmaya başladığında burada görünecek.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Sistem Durumu -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-heartbeat text-success"></i>
                    </div>
                    <h5 class="mb-0">Sistem Durumu</h5>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="text-center p-3 bg-success bg-opacity-10 rounded">
                            <i class="fas fa-check fa-2x text-success mb-2"></i>
                            <h6 class="mb-0">Sistem Aktif</h6>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center p-3 bg-info bg-opacity-10 rounded">
                            <i class="fas fa-database fa-2x text-info mb-2"></i>
                            <h6 class="mb-0">Veritabanı OK</h6>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center p-3 bg-warning bg-opacity-10 rounded">
                            <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                            <h6 class="mb-0"><?php echo $pendingVehicles; ?> Bekleyen</h6>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center p-3 bg-primary bg-opacity-10 rounded">
                            <i class="fas fa-users fa-2x text-primary mb-2"></i>
                            <h6 class="mb-0"><?php echo $totalUsers; ?> Kullanıcı</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Son Aktiviteler -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-history text-primary"></i>
                    </div>
                    <h5 class="mb-0">Son Aktiviteler</h5>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if ($recentActivities): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0">Plaka</th>
                                <th class="border-0">Litre</th>
                                <th class="border-0">Tutar</th>
                                <th class="border-0">Durum</th>
                                <th class="border-0">Admin</th>
                                <th class="border-0">Kullanıcı</th>
                                <th class="border-0">Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentActivities as $activity): ?>
                            <tr class="<?php echo $activity['status'] == 'Beklemede' ? 'table-warning' : 'table-success'; ?>">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-car text-muted me-2"></i>
                                        <strong><?php echo htmlspecialchars($activity['plate']); ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">
                                        <?php echo number_format($activity['litre'], 1); ?> L
                                    </span>
                                </td>
                                <td>
                                    <?php if ($activity['price']): ?>
                                        <strong class="text-success"><?php echo number_format($activity['price'], 2); ?> ₺</strong>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($activity['status'] == 'Beklemede'): ?>
                                        <span class="badge bg-warning">
                                            <i class="fas fa-clock me-1"></i>Beklemede
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-check me-1"></i>Tamamlandı
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($activity['admin_name']): ?>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-user-shield text-muted me-2"></i>
                                            <?php echo htmlspecialchars($activity['admin_name']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($activity['user_name']): ?>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-user text-muted me-2"></i>
                                            <?php echo htmlspecialchars($activity['user_name']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php 
                                        $date = $activity['filled_at'] ?: $activity['created_at'];
                                        echo date('d.m.Y H:i', strtotime($date));
                                        ?>
                                    </small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center text-muted py-5">
                    <div class="bg-light rounded-circle p-4 d-inline-block mb-3">
                        <i class="fas fa-inbox fa-2x text-muted"></i>
                    </div>
                    <h5>Henüz aktivite bulunmuyor</h5>
                    <p class="mb-0">Sistem kullanılmaya başladığında aktiviteler burada görünecek.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

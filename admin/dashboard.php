<?php
/**
 * Admin Dashboard Sayfası
 * Admin Dashboard Page
 */

require_once '../includes/auth.php';

// Admin rolü kontrolü
requireRole('admin');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// Firma bazlı istatistikleri hesapla
$companyId = isset($currentUser['company_id']) ? $currentUser['company_id'] : null;

// Toplam dolum sayısı
if ($companyId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM records WHERE status = 'Dolum yapıldı' AND company_id = ?");
    $stmt->execute([$companyId]);
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM records WHERE status = 'Dolum yapıldı'");
    $stmt->execute();
}
$totalFuelings = $stmt->fetchColumn();

// Bekleyen araç sayısı
if ($companyId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM records WHERE status = 'Beklemede' AND company_id = ?");
    $stmt->execute([$companyId]);
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM records WHERE status = 'Beklemede'");
    $stmt->execute();
}
$pendingVehicles = $stmt->fetchColumn();

// Toplam tutar
if ($companyId) {
    $stmt = $pdo->prepare("SELECT SUM(price) FROM records WHERE status = 'Dolum yapıldı' AND company_id = ?");
    $stmt->execute([$companyId]);
} else {
    $stmt = $pdo->prepare("SELECT SUM(price) FROM records WHERE status = 'Dolum yapıldı'");
    $stmt->execute();
}
$totalAmount = $stmt->fetchColumn() ?: 0;

// Bu ayki dolumlar
$monthStart = date('Y-m-01');
if ($companyId) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count, SUM(price) as total 
        FROM records 
        WHERE status = 'Dolum yapıldı' AND filled_at >= ? AND company_id = ?
    ");
    $stmt->execute([$monthStart, $companyId]);
} else {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count, SUM(price) as total 
        FROM records 
        WHERE status = 'Dolum yapıldı' AND filled_at >= ?
    ");
    $stmt->execute([$monthStart]);
}
$monthlyStats = $stmt->fetch();

// Bugünkü dolumlar
$today = date('Y-m-d');
if ($companyId) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count, SUM(price) as total 
        FROM records 
        WHERE status = 'Dolum yapıldı' AND DATE(filled_at) = ? AND company_id = ?
    ");
    $stmt->execute([$today, $companyId]);
} else {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count, SUM(price) as total 
        FROM records 
        WHERE status = 'Dolum yapıldı' AND DATE(filled_at) = ?
    ");
    $stmt->execute([$today]);
}
$todayStats = $stmt->fetch();

// Son eklenen kayıtlar
if ($companyId) {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name 
        FROM records r 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.company_id = ?
        ORDER BY r.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$companyId]);
} else {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name 
        FROM records r 
        LEFT JOIN users u ON r.user_id = u.id 
        ORDER BY r.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
}
$recentRecords = $stmt->fetchAll();

$pageTitle = 'Admin Dashboard';
include '../includes/header.php';
?>

<!-- Hoş Geldiniz Bölümü -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body bg-gradient-primary text-white rounded-3">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-2">
                            <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
                        </h2>
                        <p class="mb-0 opacity-75">
                            <i class="fas fa-user-shield me-2"></i>Hoş geldiniz, <?php echo htmlspecialchars($currentUser['name']); ?>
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

<!-- İstatistik Kartları -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-gas-pump fa-2x text-primary"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-primary"><?php echo number_format($totalFuelings); ?></h3>
                <p class="text-muted mb-0">Toplam Dolum</p>
                <small class="text-muted">Tüm zamanlar</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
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
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-success bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-lira-sign fa-2x text-success"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-success"><?php echo number_format($totalAmount, 2); ?> ₺</h3>
                <p class="text-muted mb-0">Toplam Tutar</p>
                <small class="text-muted">Tüm zamanlar</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-info bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-calendar-alt fa-2x text-info"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-info"><?php echo number_format($monthlyStats['total'] ?? 0, 2); ?> ₺</h3>
                <p class="text-muted mb-0">Bu Ay</p>
                <small class="text-muted"><?php echo $monthlyStats['count'] ?? 0; ?> dolum</small>
            </div>
        </div>
    </div>
</div>

<!-- Bugünkü Özet -->
<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-success bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-calendar-day text-success"></i>
                    </div>
                    <h5 class="mb-0">Bugünkü Dolumlar</h5>
                </div>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success mb-1"><?php echo $todayStats['count'] ?? 0; ?></h4>
                        <small class="text-muted">Dolum Sayısı</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-success mb-1"><?php echo number_format($todayStats['total'] ?? 0, 2); ?> ₺</h4>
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
                    <div class="bg-warning bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-exclamation-triangle text-warning"></i>
                    </div>
                    <h5 class="mb-0">Sistem Durumu</h5>
                </div>
                <div class="d-flex flex-column">
                    <?php if ($pendingVehicles > 0): ?>
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-clock text-warning me-2"></i>
                        <span><?php echo $pendingVehicles; ?> araç dolum bekliyor</span>
                    </div>
                    <?php else: ?>
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        <span>Tüm araçlar tamamlandı</span>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-info-circle text-info me-2"></i>
                        <span>Sistem normal çalışıyor</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hızlı Erişim Butonları -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="bg-success bg-opacity-10 rounded-circle p-3 d-inline-block mb-3">
                    <i class="fas fa-gas-pump fa-2x text-success"></i>
                </div>
                <h5 class="card-title">Dolum İste</h5>
                <p class="card-text text-muted">Yakıt dolumu için istek gönderin</p>
                <a href="add_vehicle.php" class="btn btn-success btn-sm">
                    <i class="fas fa-gas-pump me-1"></i>Dolum İste
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="bg-primary bg-opacity-10 rounded-circle p-3 d-inline-block mb-3">
                    <i class="fas fa-car fa-2x text-primary"></i>
                </div>
                <h5 class="card-title">Araç Kaydet</h5>
                <p class="card-text text-muted">Yeni araçları sisteme kaydedin</p>
                <a href="vehicles.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-car me-1"></i>Araç Kaydet
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="bg-info bg-opacity-10 rounded-circle p-3 d-inline-block mb-3">
                    <i class="fas fa-list fa-2x text-info"></i>
                </div>
                <h5 class="card-title">Kayıtlar</h5>
                <p class="card-text text-muted">Tüm kayıtları görüntüleyin</p>
                <a href="records.php" class="btn btn-info btn-sm">
                    <i class="fas fa-eye me-1"></i>Kayıtları Gör
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="bg-warning bg-opacity-10 rounded-circle p-3 d-inline-block mb-3">
                    <i class="fas fa-download fa-2x text-warning"></i>
                </div>
                <h5 class="card-title">Excel İndir</h5>
                <p class="card-text text-muted">Raporları Excel olarak indirin</p>
                <a href="records.php?export=excel" class="btn btn-warning btn-sm">
                    <i class="fas fa-file-excel me-1"></i>Excel İndir
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Son Kayıtlar -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-history text-primary"></i>
                    </div>
                    <h5 class="mb-0">Son Kayıtlar</h5>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if ($recentRecords): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0">Plaka</th>
                                <th class="border-0">Litre</th>
                                <th class="border-0">Tutar</th>
                                <th class="border-0">Durum</th>
                                <th class="border-0">Kullanıcı</th>
                                <th class="border-0">Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentRecords as $record): ?>
                            <tr class="<?php echo $record['status'] == 'Beklemede' ? 'table-warning' : 'table-success'; ?>">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-car text-muted me-2"></i>
                                        <strong><?php echo htmlspecialchars($record['plate']); ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">
                                        <?php echo number_format($record['litre'], 1); ?> L
                                    </span>
                                </td>
                                <td>
                                    <?php if ($record['price']): ?>
                                        <strong class="text-success"><?php echo number_format($record['price'], 2); ?> ₺</strong>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($record['status'] == 'Beklemede'): ?>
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
                                    <?php if ($record['user_name']): ?>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-user text-muted me-2"></i>
                                            <?php echo htmlspecialchars($record['user_name']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php 
                                        $date = $record['filled_at'] ?: $record['created_at'];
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
                    <h5>Henüz kayıt bulunmuyor</h5>
                    <p class="mb-0">İlk dolum isteğini göndermek için yukarıdaki butonları kullanın.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

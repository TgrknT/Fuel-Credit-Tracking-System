<?php
/**
 * Kredi Limiti Yönetimi Sayfası
 * Credit Limit Management Page
 */

require_once '../includes/auth.php';

// Admin rolü kontrolü
requireRole('admin');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// Limit güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_limit') {
    $userId = (int)$_POST['user_id'];
    $creditLimit = floatval($_POST['credit_limit']);
    
    // Kullanıcı kontrolü
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'user'");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Limit güncelle
        $stmt = $pdo->prepare("UPDATE users SET credit_limit = ? WHERE id = ?");
        if ($stmt->execute([$creditLimit, $userId])) {
            $_SESSION['success_message'] = $user['name'] . ' kullanıcısının kredi limiti başarıyla güncellendi.';
        } else {
            $_SESSION['error_message'] = 'Limit güncellenirken hata oluştu.';
        }
    } else {
        $_SESSION['error_message'] = 'Geçersiz kullanıcı.';
    }
    
    redirect('admin/limit.php');
    exit();
}

// Kullanıcıları getir
$stmt = $pdo->prepare("
    SELECT u.*, 
           COALESCE(SUM(CASE WHEN r.status = 'Dolum yapıldı' THEN r.price ELSE 0 END), 0) as total_spent,
           COUNT(CASE WHEN r.status = 'Beklemede' THEN 1 END) as pending_count
    FROM users u 
    LEFT JOIN records r ON u.id = r.user_id 
    WHERE u.role = 'user' 
    GROUP BY u.id 
    ORDER BY u.name ASC
");
$stmt->execute();
$users = $stmt->fetchAll();

$pageTitle = 'Pompacı Yönetimi';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-users me-2"></i>Pompacı Yönetimi</h2>
            <div class="text-muted">
                <span class="badge bg-primary fs-6">
                    <?php echo count($users); ?> kullanıcı
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Bilgilendirme Kartı -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-info-circle me-2"></i>Pompacı Yönetimi Hakkında
                </h5>
                <p class="mb-0">
                    Pompacıların (user) bilgilerini bu sayfadan görüntüleyebilirsiniz. 
                    Pompacılar yakıt dolumu yapan personeldir ve kredi limiti bulunmaz.
                </p>
            </div>
        </div>
    </div>
</div>

<?php if (empty($users)): ?>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">Kullanıcı bulunamadı</h4>
                <p class="text-muted">Henüz sistem kullanıcısı bulunmuyor.</p>
                <a href="../superadmin/users.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Kullanıcı Ekle
                </a>
            </div>
        </div>
    </div>
</div>
<?php else: ?>

<!-- Kullanıcı Listesi -->
<div class="row">
    <?php foreach ($users as $user): ?>
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card card-hover">
            <div class="card-header bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">
                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($user['name']); ?>
                    </h6>
                    <span class="badge bg-light text-primary">
                        <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                    </span>
                </div>
            </div>
            
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-6">
                        <small class="text-muted">E-posta:</small><br>
                        <strong><?php echo htmlspecialchars($user['email']); ?></strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">Kayıt Tarihi:</small><br>
                        <strong class="text-primary">
                            <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                        </strong>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-6">
                        <small class="text-muted">Toplam Dolum:</small><br>
                        <strong class="text-success">
                            <?php echo number_format($user['total_spent'], 2); ?> ₺
                        </strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">Bekleyen Araç:</small><br>
                        <span class="badge bg-warning">
                            <?php echo $user['pending_count']; ?> araç
                        </span>
                    </div>
                </div>
                
                <div class="text-center">
                    <span class="badge bg-success fs-6">
                        <i class="fas fa-gas-pump me-1"></i>Pompacı
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <?php endforeach; ?>
</div>

<!-- Toplu İşlemler -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>Limit Özeti
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <h4 class="text-primary">
                            <?php echo number_format(array_sum(array_column($users, 'credit_limit')), 2); ?> ₺
                        </h4>
                        <small class="text-muted">Toplam Limit</small>
                    </div>
                    <div class="col-md-3 text-center">
                        <h4 class="text-success">
                            <?php echo number_format(array_sum(array_column($users, 'total_spent')), 2); ?> ₺
                        </h4>
                        <small class="text-muted">Toplam Harcama</small>
                    </div>
                    <div class="col-md-3 text-center">
                        <h4 class="text-info">
                            <?php 
                            $totalLimit = array_sum(array_column($users, 'credit_limit'));
                            $totalSpent = array_sum(array_column($users, 'total_spent'));
                            $avgUsage = $totalLimit > 0 ? ($totalSpent / $totalLimit) * 100 : 0;
                            echo number_format($avgUsage, 1); 
                            ?>%
                        </h4>
                        <small class="text-muted">Ortalama Kullanım</small>
                    </div>
                    <div class="col-md-3 text-center">
                        <h4 class="text-warning">
                            <?php echo array_sum(array_column($users, 'pending_count')); ?>
                        </h4>
                        <small class="text-muted">Bekleyen Araç</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>

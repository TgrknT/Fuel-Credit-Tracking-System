<?php
/**
 * Dolumlar Sayfası
 * Fuelings Page
 */

require_once '../includes/auth.php';

// Kullanıcı rolü kontrolü
requireRole('user');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

date_default_timezone_set('Europe/Istanbul');

// Vardiya sistemi - Bugünkü dolumları getir
$currentTime = date('H:i');
$currentDate = date('Y-m-d');

// Vardiya belirleme

if ($currentTime >= '00:00' && $currentTime < '07:10') {
    // Gece vardiyası: 00:00 - 07:10
    $shiftStart = date('Y-m-d 00:00:00');
    $shiftEnd = date('Y-m-d 07:10:00');
    $shiftName = 'Gece Vardiyası';
} else {
    // Gündüz vardiyası: 07:10 - 17:15
    $shiftStart = date('Y-m-d') . ' 07:10:00';
    $shiftEnd = date('Y-m-d') . ' 23:59:59';
    $shiftName = 'Gündüz Vardiyası';
}

// Özel durum: Eğer 07:10'a kadar 1 araç doldurulduysa, o kişinin kaydı 17:10'da yenilensin

if ($currentTime >= '17:10' && $currentTime <= '23:59') {
    $nightShiftStart = date('Y-m-d') . ' 00:00:00';
    $nightShiftEnd = date('Y-m-d') . ' 07:10:00';
    $isSpecialCase = true;
} else {
    $isSpecialCase = false;
}

if (!isset($currentUser['company_id']) || $currentUser['company_id'] === null) {
    // Firma atanmamış kullanıcı - vardiya dolumlarını göster
    if ($isSpecialCase) {
        // Özel durum: Hem gündüz hem gece vardiyası kayıtlarını göster
        $stmt = $pdo->prepare("
            SELECT r.*, u.name as admin_name 
            FROM records r 
            LEFT JOIN users u ON r.admin_id = u.id 
            WHERE r.user_id = ? AND r.status = 'Dolum yapıldı' 
            AND ((r.filled_at >= ? AND r.filled_at <= ?) OR (r.filled_at >= ? AND r.filled_at <= ?))
            ORDER BY r.filled_at DESC
        ");
        $stmt->execute([$currentUser['id'], $shiftStart, $shiftEnd, $nightShiftStart, $nightShiftEnd]);
    } else {
        $stmt = $pdo->prepare("
            SELECT r.*, u.name as admin_name 
            FROM records r 
            LEFT JOIN users u ON r.admin_id = u.id 
            WHERE r.user_id = ? AND r.status = 'Dolum yapıldı' 
            AND r.filled_at >= ? AND r.filled_at <= ?
            ORDER BY r.filled_at DESC
        ");
        $stmt->execute([$currentUser['id'], $shiftStart, $shiftEnd]);
    }
} else {
    // Normal kullanıcı - sadece kendi firmasının vardiya dolumları
    if ($isSpecialCase) {
        // Özel durum: Hem gündüz hem gece vardiyası kayıtlarını göster
        $stmt = $pdo->prepare("
            SELECT r.*, u.name as admin_name 
            FROM records r 
            LEFT JOIN users u ON r.admin_id = u.id 
            WHERE r.user_id = ? AND r.status = 'Dolum yapıldı' 
            AND ((r.filled_at >= ? AND r.filled_at <= ?) OR (r.filled_at >= ? AND r.filled_at <= ?)) AND r.company_id = ?
            ORDER BY r.filled_at DESC
        ");
        $stmt->execute([$currentUser['id'], $shiftStart, $shiftEnd, $nightShiftStart, $nightShiftEnd, $currentUser['company_id']]);
    } else {
        $stmt = $pdo->prepare("
            SELECT r.*, u.name as admin_name 
            FROM records r 
            LEFT JOIN users u ON r.admin_id = u.id 
            WHERE r.user_id = ? AND r.status = 'Dolum yapıldı' 
            AND r.filled_at >= ? AND r.filled_at <= ? AND r.company_id = ?
            ORDER BY r.filled_at DESC
        ");
        $stmt->execute([$currentUser['id'], $shiftStart, $shiftEnd, $currentUser['company_id']]);
    }
}
$fuelingRecords = $stmt->fetchAll();

// Toplam tutar hesapla
$totalAmount = array_sum(array_column($fuelingRecords, 'price'));

$pageTitle = 'Bugünkü Dolumlarım';
include '../includes/header.php';
?>

<!-- Başlık Bölümü -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body bg-gradient-success text-white rounded-3">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-2">
                            <i class="fas fa-gas-pump me-2"></i>Bugünkü Dolumlarım
                        </h2>
                        <p class="mb-0 opacity-75">Bugün yaptığınız dolum kayıtlarını görüntüleyin</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="badge bg-light text-dark fs-6 me-2">
                            <?php echo count($fuelingRecords); ?> dolum
                        </span>
                        <span class="badge bg-info fs-6">
                            <?php echo date('d.m.Y'); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Özet Kartları -->
<div class="row mb-4">
    <div class="col-lg-6 col-md-12 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-success bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-lira-sign fa-2x text-success"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-success"><?php echo number_format($totalAmount, 2); ?> ₺</h3>
                <p class="text-muted mb-0">Toplam Tutar</p>
                <small class="text-muted"><?php echo $shiftName; ?> toplam</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 col-md-12 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-gas-pump fa-2x text-primary"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-primary"><?php echo count($fuelingRecords); ?></h3>
                <p class="text-muted mb-0">Toplam Dolum</p>
                <small class="text-muted"><?php echo $shiftName; ?> dolum sayısı</small>
            </div>
        </div>
    </div>
</div>

<?php if (empty($fuelingRecords)): ?>
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="bg-light rounded-circle p-4 d-inline-block mb-3">
                    <i class="fas fa-gas-pump fa-3x text-muted"></i>
                </div>
                <h4 class="text-muted"><?php echo $shiftName; ?> dolum yapılmadı</h4>
                <p class="text-muted mb-3"><?php echo $shiftName; ?> henüz hiç dolum kaydı bulunmuyor.</p>
                <a href="bekleyen.php" class="btn btn-primary">
                    <i class="fas fa-clock me-2"></i>Bekleyen Araçları Görüntüle
                </a>
            </div>
        </div>
    </div>
</div>
<?php else: ?>

<!-- Dolum Listesi -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-list text-primary"></i>
                    </div>
                    <h5 class="mb-0">
                        <?php echo $shiftName; ?> Dolum Kayıtları
                        <?php if ($isSpecialCase): ?>
                            <span class="badge bg-info ms-2">Özel Durum</span>
                        <?php endif; ?>
                    </h5>
                    <span class="badge bg-primary ms-auto">
                        <?php if ($isSpecialCase): ?>
                            Gece + Gündüz Vardiyası
                        <?php else: ?>
                            <?php echo date('d.m.Y', strtotime($shiftStart)); ?> <?php echo date('H:i', strtotime($shiftStart)); ?>-<?php echo date('H:i', strtotime($shiftEnd)); ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0">Plaka</th>
                                <th class="border-0">İstenen Litre</th>
                                <th class="border-0">Yapılan Litre</th>
                                <th class="border-0">Tutar</th>
                                <th class="border-0">Dolum Tarihi</th>
                                <th class="border-0">Ekleyen</th>
                                <th class="border-0">Fiş</th>
                                <th class="border-0">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fuelingRecords as $record): ?>
                            <tr class="status-dolum-yapildi">
                                <td>
                                    <i class="fas fa-car me-1"></i>
                                    <strong><?php echo htmlspecialchars($record['plate']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-warning text-dark">
                                        <?php echo number_format($record['litre'], 1); ?> L
                                    </span>
                                    <small class="text-muted d-block">İstenen</small>
                                </td>
                                <td>
                                    <?php if ($record['ai_liters']): ?>
                                        <span class="badge bg-success">
                                            <?php echo number_format($record['ai_liters'], 1); ?> L
                                        </span>
                                        <small class="text-muted d-block">AI Analizi</small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong class="text-success">
                                        <?php echo number_format($record['price'], 2); ?> ₺
                                    </strong>
                                </td>
                                <td>
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('d.m.Y H:i', strtotime($record['filled_at'])); ?>
                                </td>
                                <td>
                                    <?php if ($record['admin_name']): ?>
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($record['admin_name']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($record['photo_path']): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary view-receipt-btn" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#photoModal<?php echo $record['id']; ?>"
                                                data-photo-path="<?php echo htmlspecialchars($record['photo_path']); ?>"
                                                data-plate="<?php echo htmlspecialchars($record['plate']); ?>">
                                            <i class="fas fa-image me-1"></i>Görüntüle
                                        </button>
                                        <a href="<?php echo url('uploads/fisler/' . $record['photo_path']); ?>" 
                                           target="_blank" 
                                           class="btn btn-sm btn-outline-primary view-receipt-mobile" 
                                           style="display: none;">
                                            <i class="fas fa-external-link-alt me-1"></i>Görüntüle
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-info" 
                                                onclick="showRecordDetails(<?php echo htmlspecialchars(json_encode($record)); ?>)">
                                            <i class="fas fa-info"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Fotoğraf Modal -->
                            <?php if ($record['photo_path']): ?>
                            <div class="modal fade" id="photoModal<?php echo $record['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">
                                                <i class="fas fa-image me-2"></i>Fiş Fotoğrafı - 
                                                <?php echo htmlspecialchars($record['plate']); ?>
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-center">
                                            <img src="../uploads/fisler/<?php echo htmlspecialchars($record['photo_path']); ?>" 
                                                 class="img-fluid rounded receipt-image" alt="Fiş Fotoğrafı">
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                <i class="fas fa-times me-2"></i>Kapat
                                            </button>
                                            <a href="../uploads/fisler/<?php echo htmlspecialchars($record['photo_path']); ?>" 
                                               class="btn btn-primary btn-download" download="<?php echo htmlspecialchars($record['plate'] . '_fis_' . date('Y-m-d', strtotime($record['created_at'])) . '.jpg'); ?>">
                                                <i class="fas fa-download me-2"></i>İndir
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="2">TOPLAM</th>
                                <th class="text-success">
                                    <strong><?php echo number_format($totalAmount, 2); ?> ₺</strong>
                                </th>
                                <th colspan="4"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<!-- Kayıt Detayları Modal -->
<div class="modal fade" id="recordDetailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-info-circle me-2"></i>Kayıt Detayları
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="recordDetailsContent">
                <!-- İçerik JavaScript ile doldurulacak -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Kapat
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function showRecordDetails(record) {
    const content = `
        <div class="row">
            <div class="col-md-6">
                <h6><i class="fas fa-car me-2"></i>Plaka:</h6>
                <p>${record.plate}</p>
                
                <h6><i class="fas fa-tint me-2"></i>Litre:</h6>
                <p>${parseFloat(record.litre).toFixed(1)} L</p>
                
                <h6><i class="fas fa-lira-sign me-2"></i>Tutar:</h6>
                <p class="text-success"><strong>${parseFloat(record.price).toFixed(2)} ₺</strong></p>
            </div>
            <div class="col-md-6">
                <h6><i class="fas fa-calendar me-2"></i>Oluşturulma Tarihi:</h6>
                <p>${formatDate(record.created_at)}</p>
                
                <h6><i class="fas fa-check me-2"></i>Tamamlanma Tarihi:</h6>
                <p>${formatDate(record.filled_at)}</p>
                
                <h6><i class="fas fa-user me-2"></i>Ekleyen:</h6>
                <p>${record.admin_name || '-'}</p>
            </div>
        </div>
    `;
    
    document.getElementById('recordDetailsContent').innerHTML = content;
    new bootstrap.Modal(document.getElementById('recordDetailsModal')).show();
}
</script>

<style>
.receipt-image {
    max-width: 500px;
    max-height: 400px;
    width: auto;
    height: auto;
    object-fit: contain;
    border: 2px solid #dee2e6;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

/* Modal boyutunu ayarla */
.modal-dialog {
    max-width: 600px;
}

/* İndir butonu hover efekti */
.btn-download {
    transition: all 0.3s ease;
}

.btn-download:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,123,255,0.3);
}

/* Responsive tasarım */
@media (max-width: 768px) {
    .receipt-image {
        max-width: 100%;
        max-height: 300px;
    }
    
    .modal-dialog {
        max-width: 95%;
        margin: 1rem auto;
    }
    
    /* Mobilde modal butonlarını gizle */
    .view-receipt-btn {
        display: none !important;
    }
    
    /* Mobilde yeni sekmede açma butonunu göster */
    .view-receipt-mobile {
        display: inline-block !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mobil cihaz kontrolü
    function isMobile() {
        return window.innerWidth <= 768 || /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    }
    
    // Fiş görüntüleme butonlarına tıklama olayı
    document.querySelectorAll('.view-receipt-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (isMobile()) {
                e.preventDefault();
                e.stopPropagation();
                
                const photoPath = this.getAttribute('data-photo-path');
                const plate = this.getAttribute('data-plate');
                
                if (photoPath) {
                    // Yeni sekmede aç
                    const fullPath = '<?php echo url("uploads/fisler/"); ?>' + photoPath;
                    window.open(fullPath, '_blank');
                }
            }
        });
    });
    
    // Mobil cihazlarda modal açıldığında backdrop temizleme
    document.querySelectorAll('.modal').forEach(function(modal) {
        modal.addEventListener('show.bs.modal', function() {
            if (isMobile()) {
                // Mevcut backdrop'ları temizle
                const existingBackdrops = document.querySelectorAll('.modal-backdrop');
                existingBackdrops.forEach(function(backdrop) {
                    backdrop.remove();
                });
            }
        });
        
        modal.addEventListener('hidden.bs.modal', function() {
            if (isMobile()) {
                // Backdrop'u temizle
                const backdrops = document.querySelectorAll('.modal-backdrop');
                backdrops.forEach(function(backdrop) {
                    backdrop.remove();
                });
                
                // Body'den modal class'larını kaldır
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
            }
        });
    });
    
    // Modal backdrop temizleme
    document.querySelectorAll('.modal').forEach(function(modal) {
        modal.addEventListener('hidden.bs.modal', function() {
            // Backdrop'u temizle
            const backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(function(backdrop) {
                backdrop.remove();
            });
            
            // Body'den modal class'larını kaldır
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>

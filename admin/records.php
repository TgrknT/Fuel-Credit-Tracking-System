<?php
/**
 * Kayıtlar Sayfası
 * Records Page
 */

require_once '../includes/auth.php';

// Admin rolü kontrolü
requireRole(['admin', 'superadmin']);

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// Excel export işlemi (HTML tablo formatında)
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    // Verileri getir
    $stmt = $pdo->prepare("
        SELECT r.*, 
               admin.name as admin_name, 
               user.name as user_name 
        FROM records r 
        LEFT JOIN users admin ON r.admin_id = admin.id 
        LEFT JOIN users user ON r.user_id = user.id 
        ORDER BY r.created_at DESC
    ");
    $stmt->execute();
    $records = $stmt->fetchAll();
    
    // Toplam tutar hesapla
    $totalAmount = array_sum(array_column($records, 'price'));
    
    // Excel dosyası oluştur
    $filename = 'veresiye_kayitlari_' . date('Y-m-d_H-i-s') . '.xls';
    
    // Headers
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    
    // BOM ekle (Türkçe karakterler için)
    echo "\xEF\xBB\xBF";
    
    // HTML tablo olarak Excel export
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    
    // Başlık satırı
    echo '<tr style="background-color: #4472C4; color: white; font-weight: bold;">';
    echo '<td>ID</td>';
    echo '<td>Plaka</td>';
    echo '<td>İstenen Litre</td>';
    echo '<td>Yapılan Litre</td>';
    echo '<td>Durum</td>';
    echo '<td>Tutar</td>';
    echo '<td>Admin</td>';
    echo '<td>Kullanıcı</td>';
    echo '<td>Fiş</td>';
    echo '<td>Oluşturulma Tarihi</td>';
    echo '<td>Tamamlanma Tarihi</td>';
    echo '</tr>';
    
    // Veri satırları
    foreach ($records as $record) {
        echo '<tr>';
        echo '<td>' . $record['id'] . '</td>';
        echo '<td>' . htmlspecialchars($record['plate']) . '</td>';
        echo '<td>' . $record['litre'] . '</td>';
        echo '<td>' . ($record['ai_liters'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($record['status']) . '</td>';
        echo '<td>' . ($record['price'] ?: 0) . '</td>';
        echo '<td>' . htmlspecialchars($record['admin_name'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($record['user_name'] ?: '-') . '</td>';
        echo '<td>' . ($record['photo_path'] ? 'Var' : 'Yok') . '</td>';
        echo '<td>' . date('d.m.Y H:i', strtotime($record['created_at'])) . '</td>';
        echo '<td>' . ($record['filled_at'] ? date('d.m.Y H:i', strtotime($record['filled_at'])) : '-') . '</td>';
        echo '</tr>';
    }
    
    // Toplam satırı
    echo '<tr style="background-color: #E7E6E6; font-weight: bold;">';
    echo '<td colspan="5">TOPLAM</td>';
    echo '<td>' . number_format($totalAmount, 2) . '</td>';
    echo '<td colspan="5"></td>';
    echo '</tr>';
    
    echo '</table>';
    exit();
}

// Fişleri toplu indirme işlemi
if (isset($_GET['export']) && $_GET['export'] == 'receipts') {
    // Verileri getir (filtrelenmiş)
    $whereConditions = ["DATE(r.created_at) BETWEEN ? AND ?"];
    $params = [$startDate, $endDate];
    
    if ($statusFilter) {
        $whereConditions[] = "r.status = ?";
        $params[] = $statusFilter;
    }
    
    if ($companyId) {
        $whereConditions[] = "r.company_id = ?";
        $params[] = $companyId;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    $stmt = $pdo->prepare("
        SELECT r.*, 
               admin.name as admin_name, 
               user.name as user_name 
        FROM records r 
        LEFT JOIN users admin ON r.admin_id = admin.id 
        LEFT JOIN users user ON r.user_id = user.id 
        WHERE $whereClause
        AND r.photo_path IS NOT NULL
        ORDER BY r.created_at DESC
    ");
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    if (empty($records)) {
        $_SESSION['error_message'] = 'İndirilecek fiş bulunamadı.';
        header('Location: records.php');
        exit();
    }
    
    // ZIP dosyası oluştur
    $zipFilename = 'fisler_' . date('Y-m-d_H-i-s') . '.zip';
    $zipPath = sys_get_temp_dir() . '/' . $zipFilename;
    
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) {
        $_SESSION['error_message'] = 'ZIP dosyası oluşturulamadı.';
        header('Location: records.php');
        exit();
    }
    
    $addedFiles = 0;
    foreach ($records as $record) {
        if ($record['photo_path']) {
            $filePath = '../uploads/fisler/' . $record['photo_path'];
            $fileName = $record['id'] . '_' . $record['plate'] . '_' . $record['photo_path'];
            
            // Debug: Dosya var mı kontrol et
            if (file_exists($filePath)) {
                $zip->addFile($filePath, $fileName);
                $addedFiles++;
            } else {
                // Debug: Dosya bulunamadı
                error_log("Fiş dosyası bulunamadı: " . $filePath);
            }
        }
    }
    
    $zip->close();
    
    if ($addedFiles == 0) {
        unlink($zipPath);
        $_SESSION['error_message'] = 'Hiçbir fiş dosyası bulunamadı. Toplam kayıt: ' . count($records) . ', Fiş yolu olan: ' . count(array_filter($records, function($r) { return !empty($r['photo_path']); }));
        header('Location: records.php');
        exit();
    }
    
    // ZIP dosyasını indir
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
    header('Content-Length: ' . filesize($zipPath));
    header('Cache-Control: max-age=0');
    
    readfile($zipPath);
    unlink($zipPath); // Geçici dosyayı sil
    exit();
}


// Tarih filtreleri
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // Ayın başı
$endDate = $_GET['end_date'] ?? date('Y-m-d'); // Bugün
$statusFilter = $_GET['status'] ?? '';

// Kayıtları getir
$whereConditions = ["DATE(r.created_at) BETWEEN ? AND ?"];
$params = [$startDate, $endDate];

if ($statusFilter) {
    $whereConditions[] = "r.status = ?";
    $params[] = $statusFilter;
}

$whereClause = implode(' AND ', $whereConditions);

$stmt = $pdo->prepare("
    SELECT r.*, 
           admin.name as admin_name, 
           user.name as user_name 
    FROM records r 
    LEFT JOIN users admin ON r.admin_id = admin.id 
    LEFT JOIN users user ON r.user_id = user.id 
    WHERE $whereClause
    ORDER BY r.created_at DESC
");
$stmt->execute($params);
$records = $stmt->fetchAll();

// Toplam tutar hesapla
$totalAmount = array_sum(array_column($records, 'price'));

$pageTitle = 'Kayıtlar';
include '../includes/header.php';
?>

<!-- Başlık Bölümü -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body bg-gradient-info text-white rounded-3">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-2">
                            <i class="fas fa-list me-2"></i>Kayıtlar
                        </h2>
                        <p class="mb-0 opacity-75">Tüm dolum kayıtlarını görüntüleyin ve yönetin</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="badge bg-light text-dark fs-6">
                            <?php echo count($records); ?> kayıt
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filtreler -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-warning bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-filter text-warning"></i>
                    </div>
                    <h5 class="mb-0">Filtreler</h5>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Başlangıç Tarihi</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?php echo htmlspecialchars($startDate); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">Bitiş Tarihi</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?php echo htmlspecialchars($endDate); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Durum</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Tümü</option>
                            <option value="Beklemede" <?php echo $statusFilter == 'Beklemede' ? 'selected' : ''; ?>>Beklemede</option>
                            <option value="Dolum yapıldı" <?php echo $statusFilter == 'Dolum yapıldı' ? 'selected' : ''; ?>>Dolum yapıldı</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search me-2"></i>Filtrele
                        </button>
                        <a href="records.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i>Temizle
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Özet Kartları -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-list fa-2x text-primary"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-primary"><?php echo count($records); ?></h3>
                <p class="text-muted mb-0">Toplam Kayıt</p>
                <small class="text-muted">Tüm kayıtlar</small>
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
                    <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-clock fa-2x text-warning"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-warning">
                    <?php echo count(array_filter($records, function($r) { return $r['status'] == 'Beklemede'; })); ?>
                </h3>
                <p class="text-muted mb-0">Bekleyen</p>
                <small class="text-muted">Dolum bekliyor</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-info bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-check fa-2x text-info"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-info">
                    <?php echo count(array_filter($records, function($r) { return $r['status'] == 'Dolum yapıldı'; })); ?>
                </h3>
                <p class="text-muted mb-0">Tamamlanan</p>
                <small class="text-muted">Dolum yapıldı</small>
            </div>
        </div>
    </div>
</div>

<!-- Excel Export Butonu -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-success bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-file-excel fa-2x text-success"></i>
                    </div>
                </div>
                <h5 class="card-title">Excel Raporu</h5>
                <p class="card-text text-muted">Tüm kayıtları Excel formatında indirin. Fiş bilgileri dahil.</p>
                <a href="records.php?export=excel" class="btn btn-success btn-lg">
                    <i class="fas fa-download me-2"></i>Excel İndir
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Kayıt Listesi -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                            <i class="fas fa-table text-primary"></i>
                        </div>
                        <h5 class="mb-0">Kayıt Listesi</h5>
                        <span class="badge bg-primary ms-3">
                            <?php echo date('d.m.Y', strtotime($startDate)); ?> - 
                            <?php echo date('d.m.Y', strtotime($endDate)); ?>
                        </span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="records.php?export=receipts&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>&status=<?php echo $statusFilter; ?>" 
                           class="btn btn-warning btn-sm" 
                           title="Filtrelenmiş kayıtlara ait fişleri ZIP olarak indir">
                            <i class="fas fa-download me-1"></i>Fişleri İndir
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($records)): ?>
                <div class="text-center text-muted py-5">
                    <div class="bg-light rounded-circle p-4 d-inline-block mb-3">
                        <i class="fas fa-inbox fa-2x text-muted"></i>
                    </div>
                    <h5>Kayıt bulunamadı</h5>
                    <p class="mb-0">Seçilen filtrelerde kayıt bulunmuyor.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0">ID</th>
                                <th class="border-0">Plaka</th>
                                <th class="border-0">İstenen Litre</th>
                                <th class="border-0">Yapılan Litre</th>
                                <th class="border-0">Durum</th>
                                <th class="border-0">Tutar</th>
                                <th class="border-0">Admin</th>
                                <th class="border-0">Kullanıcı</th>
                                <th class="border-0">Oluşturulma</th>
                                <th class="border-0">Tamamlanma</th>
                                <th class="border-0">Fiş</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): ?>
                            <tr class="<?php echo $record['status'] == 'Beklemede' ? 'status-beklemede' : 'status-dolum-yapildi'; ?>">
                                <td><?php echo $record['id']; ?></td>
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
                                    <?php if ($record['price']): ?>
                                        <strong class="text-success">
                                            <?php echo number_format($record['price'], 2); ?> ₺
                                        </strong>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($record['admin_name']): ?>
                                        <i class="fas fa-user-shield me-1"></i>
                                        <?php echo htmlspecialchars($record['admin_name']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($record['user_name']): ?>
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($record['user_name']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('d.m.Y H:i', strtotime($record['created_at'])); ?>
                                </td>
                                <td>
                                    <?php if ($record['filled_at']): ?>
                                        <i class="fas fa-check me-1"></i>
                                        <?php echo date('d.m.Y H:i', strtotime($record['filled_at'])); ?>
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
                                <th colspan="4">TOPLAM</th>
                                <th class="text-success">
                                    <strong><?php echo number_format($totalAmount, 2); ?> ₺</strong>
                                </th>
                                <th colspan="5"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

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

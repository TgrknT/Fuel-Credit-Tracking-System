<?php
/**
 * Araç Kaydetme Sayfası
 * Vehicle Registration Page
 */

require_once '../includes/auth.php';

// Admin rolü kontrolü
requireRole('admin');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// Araç ekleme işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_vehicle') {
    $plate = trim($_POST['plate'] ?? '');
    $ownerName = trim($_POST['owner_name'] ?? '');
    $ownerPhone = trim($_POST['owner_phone'] ?? '');
    
    // Validasyon
    $errors = [];
    
    if (empty($plate)) {
        $errors[] = 'Plaka alanı zorunludur.';
    } else {
        // Plaka formatı kontrolü - Türkçe karakterler hariç, sadece İngilizce harfler
        if (!preg_match('/^[0-9]{2}[A-Z]{1,3}[0-9]{2,4}$/', $plate)) {
            $errors[] = 'Plaka formatı hatalı. Doğru format: 34ABC123 (Türkçe karakter kullanmayın)';
        }
    }
    
    if (empty($ownerName)) {
        $errors[] = 'Sahip adı alanı zorunludur.';
    } else if (strlen($ownerName) > 15) {
        $errors[] = 'Sahip adı maksimum 15 karakter olabilir.';
    }
    
    if (empty($ownerPhone)) {
        $errors[] = 'Telefon numarası alanı zorunludur.';
    } else if (!preg_match('/^5[0-9]{9}$/', $ownerPhone)) {
        $errors[] = 'Telefon formatı hatalı. Doğru format: 5XXXXXXXXX (0 olmadan, 5 ile başlayan 10 haneli)';
    }
    
    if (empty($errors)) {
        // Plaka kontrolü (aynı plaka var mı?)
        $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE plate = ?");
        $stmt->execute([$plate]);
        
        if ($stmt->fetch()) {
            $errors[] = 'Bu plaka zaten kayıtlı.';
        } else {
            // Araç ekle
            $companyId = isset($currentUser['company_id']) ? $currentUser['company_id'] : null;
            
            // Debug: Company ID'yi kontrol et
            if ($companyId === null) {
                $errors[] = 'Kullanıcının firma bilgisi bulunamadı. Lütfen sistem yöneticisi ile iletişime geçin.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO vehicles (plate, owner_name, owner_phone, company_id, created_by) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                if ($stmt->execute([$plate, $ownerName, $ownerPhone, $companyId, $currentUser['id']])) {
                    $_SESSION['success_message'] = 'Araç başarıyla kaydedildi.';
                    redirect('admin/vehicles.php');
                } else {
                    $errors[] = 'Araç kaydedilirken hata oluştu.';
                }
            }
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode('<br>', $errors);
    }
}

// Araç silme işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete_vehicle') {
    $vehicleId = (int)$_POST['vehicle_id'];
    
    // Araç kontrolü
    $stmt = $pdo->prepare("SELECT plate FROM vehicles WHERE id = ?");
    $stmt->execute([$vehicleId]);
    $vehicle = $stmt->fetch();
    
    if ($vehicle) {
        // Araç sil
        $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id = ?");
        if ($stmt->execute([$vehicleId])) {
            $_SESSION['success_message'] = $vehicle['plate'] . ' plakalı araç silindi.';
        } else {
            $_SESSION['error_message'] = 'Araç silinirken hata oluştu.';
        }
    } else {
        $_SESSION['error_message'] = 'Geçersiz araç.';
    }
    
    redirect('admin/vehicles.php');
}

// Kayıtlı araçları getir (sadece adminin firmasına ait)
if (!isset($currentUser['company_id']) || $currentUser['company_id'] === null) {
    // Superadmin veya firma atanmamış kullanıcı - tüm araçları göster
    $stmt = $pdo->prepare("
        SELECT v.*, u.name as created_by_name 
        FROM vehicles v 
        LEFT JOIN users u ON v.created_by = u.id 
        ORDER BY v.created_at DESC
    ");
    $stmt->execute();
} else {
    // Normal admin - sadece kendi firmasının araçları
    $stmt = $pdo->prepare("
        SELECT v.*, u.name as created_by_name 
        FROM vehicles v 
        LEFT JOIN users u ON v.created_by = u.id 
        WHERE v.company_id = ?
        ORDER BY v.created_at DESC
    ");
    $stmt->execute([$currentUser['company_id']]);
}
$vehicles = $stmt->fetchAll();

$pageTitle = 'Araç Kaydet';
include '../includes/header.php';
?>

<!-- Başlık Bölümü -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body bg-gradient-primary text-white rounded-3">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-2">
                            <i class="fas fa-car me-2"></i>Araç Kaydet
                        </h2>
                        <p class="mb-0 opacity-75">Kayıtlı araçları yönetin ve yeni araç ekleyin</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="button" class="btn btn-light btn-lg" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
                            <i class="fas fa-plus me-2"></i>Yeni Araç Kaydet
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- İstatistik Kartları -->
<div class="row mb-4">
    <div class="col-lg-6 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-car fa-2x text-primary"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-primary"><?php echo count($vehicles); ?></h3>
                <p class="text-muted mb-0">Toplam Araç</p>
                <small class="text-muted">Kayıtlı araç sayısı</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 col-md-6 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <div class="bg-success bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-check-circle fa-2x text-success"></i>
                    </div>
                </div>
                <h3 class="mb-1 text-success">
                    <?php echo count(array_filter($vehicles, function($v) { return $v['is_active']; })); ?>
                </h3>
                <p class="text-muted mb-0">Aktif Araç</p>
                <small class="text-muted">Kullanımda olan araçlar</small>
            </div>
        </div>
    </div>
</div>

<!-- Araç Listesi -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-list text-primary"></i>
                    </div>
                    <h5 class="mb-0">Kayıtlı Araçlar</h5>
                    <span class="badge bg-primary ms-auto">
                        <?php echo count($vehicles); ?> araç
                    </span>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($vehicles)): ?>
                <div class="text-center text-muted py-5">
                    <div class="bg-light rounded-circle p-4 d-inline-block mb-3">
                        <i class="fas fa-car fa-2x text-muted"></i>
                    </div>
                    <h5>Henüz araç kaydı yok</h5>
                    <p class="mb-0">İlk aracınızı kaydetmek için yukarıdaki butona tıklayın.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0">Plaka</th>
                                <th class="border-0">Sahip</th>
                                <th class="border-0">Telefon</th>
                                <th class="border-0">Kayıt Tarihi</th>
                                <th class="border-0">Kaydeden</th>
                                <th class="border-0">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vehicles as $vehicle): ?>
                            <tr>
                                <td>
                                    <strong class="text-primary"><?php echo htmlspecialchars($vehicle['plate']); ?></strong>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($vehicle['owner_name']); ?></strong>
                                </td>
                                <td>
                                    <span class="text-muted"><?php echo htmlspecialchars($vehicle['owner_phone']); ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo date('d.m.Y H:i', strtotime($vehicle['created_at'])); ?></small>
                                </td>
                                <td>
                                    <?php if ($vehicle['created_by_name']): ?>
                                        <span class="text-muted"><?php echo htmlspecialchars($vehicle['created_by_name']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-danger" 
                                                onclick="deleteVehicle(<?php echo $vehicle['id']; ?>, '<?php echo htmlspecialchars($vehicle['plate']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Araç Ekleme Modal -->
<div class="modal fade" id="addVehicleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-car me-2"></i>Yeni Araç Kaydet
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_vehicle">
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="plate" class="form-label">
                                <i class="fas fa-car me-1"></i>Plaka *
                            </label>
                            <input type="text" class="form-control" id="plate" name="plate" 
                                   placeholder="34ABC123" maxlength="8" style="text-transform: uppercase;" required>
                            <div class="form-text">
                                <i class="fas fa-info-circle me-1"></i>
                                Türkiye plaka formatı: 2 rakam + 1-3 harf + 2-4 rakam (örn: 34ABC123)
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="owner_name" class="form-label">
                                <i class="fas fa-user me-1"></i>Sahip Adı *
                            </label>
                            <input type="text" class="form-control" id="owner_name" name="owner_name" 
                                   placeholder="Ahmet Yılmaz" maxlength="15" required>
                            <div class="form-text">
                                <i class="fas fa-info-circle me-1"></i>
                                Maksimum 15 karakter
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="owner_phone" class="form-label">
                                <i class="fas fa-phone me-1"></i>Telefon *
                            </label>
                            <input type="tel" class="form-control" id="owner_phone" name="owner_phone" 
                                   placeholder="5321234567" maxlength="10" required>
                            <div class="form-text">
                                <i class="fas fa-info-circle me-1"></i>
                                Format: 5XXXXXXXXX (0 olmadan, 5 ile başlayan 10 haneli)
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>İptal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Araç Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Araç Silme Modal -->
<div class="modal fade" id="deleteVehicleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle me-2"></i>Araç Sil
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete_vehicle">
                    <input type="hidden" name="vehicle_id" id="delete_vehicle_id">
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Dikkat!</strong> Bu işlem geri alınamaz. Araç ve tüm verileri silinecektir.
                    </div>
                    
                    <p>Şu aracı silmek istediğinizden emin misiniz?</p>
                    <div class="bg-light p-3 rounded">
                        <strong id="delete_vehicle_plate"></strong>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>İptal
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>Sil
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function deleteVehicle(vehicleId, plate) {
    document.getElementById('delete_vehicle_id').value = vehicleId;
    document.getElementById('delete_vehicle_plate').textContent = plate;
    new bootstrap.Modal(document.getElementById('deleteVehicleModal')).show();
}

document.addEventListener('DOMContentLoaded', function() {
    const plateInput = document.getElementById('plate');
    const ownerNameInput = document.getElementById('owner_name');
    const ownerPhoneInput = document.getElementById('owner_phone');
    
    // Plaka formatı kontrolü
    plateInput.addEventListener('input', function() {
        // Türkçe karakterleri temizle ve büyük harfe çevir
        this.value = this.value.replace(/[çğıöşüÇĞİÖŞÜ]/g, '').toUpperCase();
        
        const plate = this.value;
        const plateRegex = /^[0-9]{2}[A-Z]{1,3}[0-9]{2,4}$/;
        
        if (plate && !plateRegex.test(plate)) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
    });
    
    // Klavye girişi sırasında Türkçe karakterleri engelle
    plateInput.addEventListener('keypress', function(e) {
        const turkishChars = /[çğıöşüÇĞİÖŞÜ]/;
        if (turkishChars.test(e.key)) {
            e.preventDefault();
        }
    });
    
    // Sahip adı uzunluk kontrolü
    ownerNameInput.addEventListener('input', function() {
        if (this.value.length > 15) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
    });
    
    // Telefon formatı kontrolü
    ownerPhoneInput.addEventListener('input', function() {
        // Sadece rakam girişine izin ver
        this.value = this.value.replace(/[^0-9]/g, '');
        
        const phone = this.value;
        const phoneRegex = /^5[0-9]{0,9}$/;
        
        if (phone && !phoneRegex.test(phone)) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
    });
    
    // Klavye girişi sırasında sadece rakam girişine izin ver
    ownerPhoneInput.addEventListener('keypress', function(e) {
        if (!/[0-9]/.test(e.key) && e.key !== 'Backspace' && e.key !== 'Delete') {
            e.preventDefault();
        }
    });
    
    // Form submit kontrolü
    document.querySelector('form').addEventListener('submit', function(e) {
        let hasErrors = false;
        
        // Plaka kontrolü
        const plate = plateInput.value.toUpperCase();
        const plateRegex = /^[0-9]{2}[A-Z]{1,3}[0-9]{2,4}$/;
        if (!plateRegex.test(plate)) {
            e.preventDefault();
            alert('Plaka formatı hatalı! Doğru format: 34ABC123 (Türkçe karakter kullanmayın)');
            plateInput.focus();
            return false;
        }
        
        // Sahip adı kontrolü
        if (ownerNameInput.value.length > 15) {
            e.preventDefault();
            alert('Sahip adı maksimum 15 karakter olabilir!');
            ownerNameInput.focus();
            return false;
        }
        
        // Telefon kontrolü
        const phoneRegex = /^5[0-9]{9}$/;
        if (!phoneRegex.test(ownerPhoneInput.value)) {
            e.preventDefault();
            alert('Telefon formatı hatalı! Doğru format: 5XXXXXXXXX (0 olmadan, 5 ile başlayan 10 haneli)');
            ownerPhoneInput.focus();
            return false;
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>

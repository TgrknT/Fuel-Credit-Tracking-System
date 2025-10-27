<?php
/**
 * Dolum İste Sayfası
 * Fuel Request Page
 */

require_once '../includes/auth.php';

// Admin rolü kontrolü
requireRole('admin');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// Dolum isteği işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'request_fuel') {
    $plate = trim($_POST['plate'] ?? '');
    $litre = floatval($_POST['litre'] ?? 0);
    $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
    
    // Validasyon
    $errors = [];
    
    if ($vehicleId > 0) {
        // Kayıtlı araç seçildi
        $stmt = $pdo->prepare("SELECT plate FROM vehicles WHERE id = ? AND is_active = 1");
        $stmt->execute([$vehicleId]);
        $vehicle = $stmt->fetch();
        
        if (!$vehicle) {
            $errors[] = 'Geçersiz araç seçimi.';
        } else {
            $plate = $vehicle['plate'];
            
            // Bu araç için beklemede olan istek var mı kontrol et
            $stmt = $pdo->prepare("SELECT id FROM records WHERE vehicle_id = ? AND status = 'Beklemede'");
            $stmt->execute([$vehicleId]);
            if ($stmt->fetch()) {
                $errors[] = 'Bu araç için zaten beklemede olan bir istek var. Önce mevcut isteği tamamlayın.';
            }
        }
    } else {
        // Manuel plaka girişi
        if (empty($plate)) {
            $errors[] = 'Plaka alanı zorunludur.';
        } else {
            // Plaka formatı kontrolü - Türkçe karakterler hariç, sadece İngilizce harfler
            if (!preg_match('/^[0-9]{2}[A-Z]{1,3}[0-9]{2,4}$/', $plate)) {
                $errors[] = 'Plaka formatı hatalı. Doğru format: 34ABC123 (Türkçe karakter kullanmayın)';
            } else {
                // Bu plaka için beklemede olan istek var mı kontrol et
                $stmt = $pdo->prepare("SELECT id FROM records WHERE plate = ? AND status = 'Beklemede'");
                $stmt->execute([$plate]);
                if ($stmt->fetch()) {
                    $errors[] = 'Bu plaka için zaten beklemede olan bir istek var. Önce mevcut isteği tamamlayın.';
                }
            }
        }
    }
    
    if ($litre <= 0) {
        $errors[] = 'Litre değeri 0\'dan büyük olmalıdır.';
    }
    
    if (empty($errors)) {
        // Dolum isteği kaydet
        $companyId = isset($currentUser['company_id']) ? $currentUser['company_id'] : null;
        
        if ($companyId === null) {
            $errors[] = 'Kullanıcının firma bilgisi bulunamadı. Lütfen sistem yöneticisi ile iletişime geçin.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO records (vehicle_id, plate, litre, company_id, admin_id, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            if ($stmt->execute([$vehicleId > 0 ? $vehicleId : null, $plate, $litre, $companyId, $currentUser['id']])) {
                $_SESSION['success_message'] = 'Dolum isteği başarıyla gönderildi.';
                redirect('admin/add_vehicle.php');
            } else {
                $errors[] = 'Dolum isteği gönderilirken hata oluştu.';
            }
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode('<br>', $errors);
    }
}

// Kayıtlı araçları getir (sadece adminin firmasına ait)
if (!isset($currentUser['company_id']) || $currentUser['company_id'] === null) {
    // Superadmin veya firma atanmamış kullanıcı - tüm araçları göster
    $stmt = $pdo->prepare("
        SELECT v.*, 
               COUNT(r.id) as request_count,
               MAX(r.created_at) as last_request,
               CASE WHEN EXISTS(SELECT 1 FROM records WHERE vehicle_id = v.id AND status = 'Beklemede') THEN 1 ELSE 0 END as has_pending_request
        FROM vehicles v 
        LEFT JOIN records r ON v.id = r.vehicle_id 
        WHERE v.is_active = 1 
        GROUP BY v.id 
        ORDER BY v.plate ASC
    ");
    $stmt->execute();
} else {
    // Normal admin - sadece kendi firmasının araçları
    $stmt = $pdo->prepare("
        SELECT v.*, 
               COUNT(r.id) as request_count,
               MAX(r.created_at) as last_request,
               CASE WHEN EXISTS(SELECT 1 FROM records WHERE vehicle_id = v.id AND status = 'Beklemede') THEN 1 ELSE 0 END as has_pending_request
        FROM vehicles v 
        LEFT JOIN records r ON v.id = r.vehicle_id 
        WHERE v.is_active = 1 AND v.company_id = ?
        GROUP BY v.id 
        ORDER BY v.plate ASC
    ");
    $stmt->execute([$currentUser['company_id']]);
}
$vehicles = $stmt->fetchAll();

$pageTitle = 'Dolum İste';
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
                            <i class="fas fa-gas-pump me-2"></i>Dolum İste
                        </h2>
                        <p class="mb-0 opacity-75">Yakıt dolumu için istek gönderin</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="badge bg-light text-dark fs-6">
                            <?php echo count($vehicles); ?> kayıtlı araç
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bilgilendirme Kartı -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-info bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-info-circle text-info"></i>
                    </div>
                    <h5 class="mb-0">Dolum İsteği Nasıl Çalışır?</h5>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="d-flex align-items-start mb-3">
                            <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                                <i class="fas fa-list text-primary"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">1. Seçim Yapın</h6>
                                <p class="text-muted mb-0">Kayıtlı araçlardan seçim yapın veya manuel plaka girin.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-start mb-3">
                            <div class="bg-success bg-opacity-10 rounded-circle p-2 me-3">
                                <i class="fas fa-tint text-success"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">2. Litre Belirleyin</h6>
                                <p class="text-muted mb-0">Kaç litre yakıt almak istediğinizi belirtin.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-start mb-3">
                            <div class="bg-warning bg-opacity-10 rounded-circle p-2 me-3">
                                <i class="fas fa-check text-warning"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">3. İsteği Gönderin</h6>
                                <p class="text-muted mb-0">İsteğiniz sisteme kaydedilecek ve işleme alınacak.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dolum İsteği Formu -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 rounded-circle p-2 me-3">
                        <i class="fas fa-gas-pump text-success"></i>
                    </div>
                    <h5 class="mb-0">Dolum İsteği</h5>
                </div>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="request_fuel">
                    
                    <!-- Seçim Tipi -->
                    <div class="mb-4">
                        <label class="form-label">Seçim Tipi:</label>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="selection_type" 
                                           id="registered_vehicle" value="registered" checked>
                                    <label class="form-check-label" for="registered_vehicle">
                                        <i class="fas fa-list me-1"></i>Kayıtlı Araçlardan Seç
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="selection_type" 
                                           id="manual_plate" value="manual">
                                    <label class="form-check-label" for="manual_plate">
                                        <i class="fas fa-keyboard me-1"></i>Manuel Plaka Gir
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Kayıtlı Araç Seçimi -->
                    <div id="registered_vehicle_section" class="mb-3">
                        <label for="vehicle_id" class="form-label">
                            <i class="fas fa-car me-1"></i>Kayıtlı Araç Seçin
                        </label>
                        <select class="form-select" id="vehicle_id" name="vehicle_id">
                            <option value="">Araç seçin...</option>
                            <?php foreach ($vehicles as $vehicle): ?>
                            <option value="<?php echo $vehicle['id']; ?>" 
                                    <?php echo $vehicle['has_pending_request'] ? 'disabled' : ''; ?>>
                                <?php echo htmlspecialchars($vehicle['plate']); ?> - 
                                <?php echo htmlspecialchars($vehicle['owner_name']); ?>
                                <?php if ($vehicle['has_pending_request']): ?>
                                    (Beklemede)
                                <?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Manuel Plaka Girişi -->
                    <div id="manual_plate_section" class="mb-3" style="display: none;">
                        <label for="plate" class="form-label">
                            <i class="fas fa-car me-1"></i>Plaka *
                        </label>
                        <input type="text" class="form-control" id="plate" name="plate" 
                               placeholder="34ABC123" maxlength="8" style="text-transform: uppercase;">
                    </div>
                    
                    <!-- Litre Miktarı -->
                    <div class="mb-3">
                        <label for="litre" class="form-label">
                            <i class="fas fa-tint me-1"></i>Litre Miktarı *
                        </label>
                        <input type="number" class="form-control" id="litre" name="litre" 
                               step="0.1" min="0.1" max="999.9" required 
                               placeholder="Örnek: 50.5">
                        <div class="form-text">Kaç litre yakıt almak istiyorsunuz?</div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-paper-plane me-2"></i>Dolum İsteğini Gönder
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const registeredRadio = document.getElementById('registered_vehicle');
    const manualRadio = document.getElementById('manual_plate');
    const registeredSection = document.getElementById('registered_vehicle_section');
    const manualSection = document.getElementById('manual_plate_section');
    const vehicleSelect = document.getElementById('vehicle_id');
    const plateInput = document.getElementById('plate');
    
    function toggleSections() {
        if (registeredRadio.checked) {
            registeredSection.style.display = 'block';
            manualSection.style.display = 'none';
            vehicleSelect.required = true;
            plateInput.required = false;
            plateInput.value = '';
        } else {
            registeredSection.style.display = 'none';
            manualSection.style.display = 'block';
            vehicleSelect.required = false;
            plateInput.required = true;
            vehicleSelect.value = '';
        }
    }
    
    registeredRadio.addEventListener('change', toggleSections);
    manualRadio.addEventListener('change', toggleSections);
    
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
    
    // Form submit kontrolü
    document.querySelector('form').addEventListener('submit', function(e) {
        if (manualRadio.checked) {
            const plate = plateInput.value.toUpperCase();
            const plateRegex = /^[0-9]{2}[A-Z]{1,3}[0-9]{2,4}$/;
            
            if (!plateRegex.test(plate)) {
                e.preventDefault();
                alert('Plaka formatı hatalı! Doğru format: 34ABC123 (Türkçe karakter kullanmayın)');
                plateInput.focus();
                return false;
            }
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
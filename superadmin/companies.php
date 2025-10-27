<?php
/**
 * Firma Yönetimi Sayfası
 * Company Management Page
 */

require_once '../includes/auth.php';

// Superadmin rolü kontrolü
requireRole('superadmin');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// Firma ekleme işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_company') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    // Validasyon
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Firma adı alanı zorunludur.';
    } else if (strlen($name) > 100) {
        $errors[] = 'Firma adı maksimum 100 karakter olabilir.';
    }
    
    if (strlen($description) > 500) {
        $errors[] = 'Açıklama maksimum 500 karakter olabilir.';
    }
    
    if (empty($errors)) {
        // Firma adı kontrolü (aynı isim var mı?)
        $stmt = $pdo->prepare("SELECT id FROM companies WHERE name = ?");
        $stmt->execute([$name]);
        
        if ($stmt->fetch()) {
            $errors[] = 'Bu firma adı zaten kayıtlı.';
        } else {
            // Firma ekle
            $stmt = $pdo->prepare("
                INSERT INTO companies (name, description) 
                VALUES (?, ?)
            ");
            
            if ($stmt->execute([$name, $description])) {
                $_SESSION['success_message'] = 'Firma başarıyla kaydedildi.';
                redirect('superadmin/companies.php');
            } else {
                $errors[] = 'Firma kaydedilirken hata oluştu.';
            }
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode('<br>', $errors);
    }
}

// Firma silme işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete_company') {
    $companyId = (int)$_POST['company_id'];
    
    // Firma kontrolü
    $stmt = $pdo->prepare("SELECT name FROM companies WHERE id = ?");
    $stmt->execute([$companyId]);
    $company = $stmt->fetch();
    
    if ($company) {
        // Firma sil
        $stmt = $pdo->prepare("DELETE FROM companies WHERE id = ?");
        if ($stmt->execute([$companyId])) {
            $_SESSION['success_message'] = $company['name'] . ' firması silindi.';
        } else {
            $_SESSION['error_message'] = 'Firma silinirken hata oluştu.';
        }
    } else {
        $_SESSION['error_message'] = 'Geçersiz firma.';
    }
    
    redirect('superadmin/companies.php');
}

// Kayıtlı firmaları getir
$stmt = $pdo->prepare("
    SELECT c.*, 
           COUNT(u.id) as user_count,
           COUNT(v.id) as vehicle_count
    FROM companies c 
    LEFT JOIN users u ON c.id = u.company_id
    LEFT JOIN vehicles v ON c.id = v.company_id
    GROUP BY c.id 
    ORDER BY c.created_at DESC
");
$stmt->execute();
$companies = $stmt->fetchAll();

$pageTitle = 'Firma Yönetimi';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-building me-2"></i>Firma Yönetimi</h2>
                <p class="text-muted mb-0">Firmaları yönetin ve yeni firma ekleyin</p>
            </div>
            <button type="button" class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#addCompanyModal">
                <i class="fas fa-plus me-2"></i>Yeni Firma Ekle
            </button>
        </div>
    </div>
</div>

<!-- İstatistik Kartları -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card bg-primary text-white card-hover">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Toplam Firma</h6>
                        <h4 class="mb-0"><?php echo count($companies); ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-building fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card bg-success text-white card-hover">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Aktif Firma</h6>
                        <h4 class="mb-0">
                            <?php echo count(array_filter($companies, function($c) { return $c['is_active']; })); ?>
                        </h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-check-circle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card bg-info text-white card-hover">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Toplam Kullanıcı</h6>
                        <h4 class="mb-0">
                            <?php echo array_sum(array_column($companies, 'user_count')); ?>
                        </h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-users fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Firma Listesi -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-light">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-list me-2"></i>Kayıtlı Firmalar
                    </h5>
                    <span class="badge bg-primary fs-6">
                        <?php echo count($companies); ?> firma
                    </span>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($companies)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-building fa-3x mb-3"></i>
                    <h4>Henüz firma kaydı yok</h4>
                    <p>İlk firmanızı kaydetmek için yukarıdaki butona tıklayın.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th><i class="fas fa-building me-1"></i>Firma Adı</th>
                                <th><i class="fas fa-info-circle me-1"></i>Açıklama</th>
                                <th><i class="fas fa-users me-1"></i>Kullanıcı</th>
                                <th><i class="fas fa-car me-1"></i>Araç</th>
                                <th><i class="fas fa-calendar me-1"></i>Kayıt Tarihi</th>
                                <th><i class="fas fa-cogs me-1"></i>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($companies as $company): ?>
                            <tr>
                                <td>
                                    <strong class="text-primary"><?php echo htmlspecialchars($company['name']); ?></strong>
                                </td>
                                <td>
                                    <span class="text-muted">
                                        <?php echo $company['description'] ? htmlspecialchars($company['description']) : '-'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $company['user_count']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-success"><?php echo $company['vehicle_count']; ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo date('d.m.Y H:i', strtotime($company['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-danger" 
                                                onclick="deleteCompany(<?php echo $company['id']; ?>, '<?php echo htmlspecialchars($company['name']); ?>')">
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

<!-- Firma Ekleme Modal -->
<div class="modal fade" id="addCompanyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-building me-2"></i>Yeni Firma Ekle
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_company">
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="name" class="form-label">
                                <i class="fas fa-building me-1"></i>Firma Adı *
                            </label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   placeholder="Örn: ABC Lojistik" maxlength="100" required>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label for="description" class="form-label">
                                <i class="fas fa-info-circle me-1"></i>Açıklama
                            </label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="3" maxlength="500" placeholder="Firma hakkında kısa açıklama..."></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>İptal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Firma Silme Modal -->
<div class="modal fade" id="deleteCompanyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle me-2"></i>Firma Sil
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete_company">
                    <input type="hidden" name="company_id" id="delete_company_id">
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Dikkat!</strong> Bu işlem geri alınamaz. Firma ve tüm bağlı veriler silinecektir.
                    </div>
                    
                    <p>Bu firmayı silmek istediğinizden emin misiniz?</p>
                    <p><strong>Firma:</strong> <span id="delete_company_name"></span></p>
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
function deleteCompany(companyId, companyName) {
    document.getElementById('delete_company_id').value = companyId;
    document.getElementById('delete_company_name').textContent = companyName;
    new bootstrap.Modal(document.getElementById('deleteCompanyModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>

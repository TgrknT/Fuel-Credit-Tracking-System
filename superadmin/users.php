<?php
/**
 * Kullanıcı Yönetimi Sayfası
 * User Management Page
 */

require_once '../includes/auth.php';

// Superadmin rolü kontrolü
requireRole('superadmin');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// Kullanıcı ekleme işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_user') {
    $name = trim($_POST['name'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $companyId = (int)($_POST['company_id'] ?? 0);
    
    // Validasyon
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Ad alanı zorunludur.';
    }
    
    
    if (empty($password) || strlen($password) < 6) {
        $errors[] = 'Şifre en az 6 karakter olmalıdır.';
    }
    
    if (!in_array($role, ['admin', 'user'])) {
        $errors[] = 'Geçersiz rol seçimi.';
    }
    
    if ($role === 'admin' && $companyId <= 0) {
        $errors[] = 'Admin kullanıcıları için firma seçimi zorunludur.';
    }
    
    if (empty($errors)) {
        // Kullanıcı adı kontrolü
        $stmt = $pdo->prepare("SELECT id FROM users WHERE name = ?");
        $stmt->execute([$name]);
        
        if ($stmt->fetch()) {
            $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
        } else {
            // Kullanıcı ekle (email alanına name değerini koyuyoruz)
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password, role, company_id) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$name, $name, $hashedPassword, $role, $companyId > 0 ? $companyId : null])) {
                $_SESSION['success_message'] = 'Kullanıcı başarıyla eklendi.';
                redirect('superadmin/users.php');
            } else {
                $errors[] = 'Kullanıcı eklenirken hata oluştu.';
            }
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode('<br>', $errors);
    }
}

// Kullanıcı silme işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete_user') {
    $userId = (int)$_POST['user_id'];
    
    // Kendini silme kontrolü
    if ($userId == $currentUser['id']) {
        $_SESSION['error_message'] = 'Kendi hesabınızı silemezsiniz.';
    } else {
        // Kullanıcı kontrolü
        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Kullanıcıyı sil
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$userId])) {
                $_SESSION['success_message'] = $user['name'] . ' kullanıcısı başarıyla silindi.';
            } else {
                $_SESSION['error_message'] = 'Kullanıcı silinirken hata oluştu.';
            }
        } else {
            $_SESSION['error_message'] = 'Geçersiz kullanıcı.';
        }
    }
    
    redirect('superadmin/users.php');
    exit();
}

// Kullanıcıları getir
$stmt = $pdo->prepare("
    SELECT u.*, 
           c.name as company_name,
           COUNT(r.id) as record_count,
           SUM(CASE WHEN r.status = 'Dolum yapıldı' THEN r.price ELSE 0 END) as total_spent
    FROM users u 
    LEFT JOIN companies c ON u.company_id = c.id
    LEFT JOIN records r ON u.id = r.user_id 
    GROUP BY u.id 
    ORDER BY u.role ASC, u.name ASC
");
$stmt->execute();
$users = $stmt->fetchAll();

// Firmaları getir (admin oluştururken seçim için)
$stmt = $pdo->prepare("SELECT id, name FROM companies WHERE is_active = 1 ORDER BY name ASC");
$stmt->execute();
$companies = $stmt->fetchAll();

$pageTitle = 'Kullanıcı Yönetimi';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-users me-2"></i>Kullanıcı Yönetimi</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-user-plus me-2"></i>Yeni Kullanıcı
            </button>
        </div>
    </div>
</div>

<!-- İstatistik Kartları -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card bg-primary text-white card-hover">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Toplam Kullanıcı</h6>
                        <h4 class="mb-0"><?php echo count($users); ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-users fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card bg-success text-white card-hover">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Admin Sayısı</h6>
                        <h4 class="mb-0">
                            <?php echo count(array_filter($users, function($u) { return $u['role'] == 'admin'; })); ?>
                        </h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-user-shield fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card bg-info text-white card-hover">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">User Sayısı</h6>
                        <h4 class="mb-0">
                            <?php echo count(array_filter($users, function($u) { return $u['role'] == 'user'; })); ?>
                        </h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-user fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card bg-warning text-white card-hover">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Toplam Harcama</h6>
                        <h4 class="mb-0">
                            <?php echo number_format(array_sum(array_column($users, 'total_spent')), 2); ?> ₺
                        </h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-lira-sign fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Kullanıcı Listesi -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>Kullanıcı Listesi
                </h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($users)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h4>Kullanıcı bulunamadı</h4>
                    <p>Henüz sistem kullanıcısı bulunmuyor.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kullanıcı</th>
                                <th>Rol</th>
                                <th>Firma</th>
                                <th>Kayıt Sayısı</th>
                                <th>Toplam Harcama</th>
                                <th>Kayıt Tarihi</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle me-3">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                            <?php if ($user['id'] == $currentUser['id']): ?>
                                                <span class="badge bg-primary ms-2">Siz</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($user['role'] == 'superadmin'): ?>
                                        <span class="badge bg-dark">
                                            <i class="fas fa-crown me-1"></i>Superadmin
                                        </span>
                                    <?php elseif ($user['role'] == 'admin'): ?>
                                        <span class="badge bg-primary">
                                            <i class="fas fa-user-shield me-1"></i>Admin
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-user me-1"></i>User
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['company_name']): ?>
                                        <i class="fas fa-building me-1"></i>
                                        <span class="text-muted"><?php echo htmlspecialchars($user['company_name']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $user['record_count']; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-success">
                                        <?php echo number_format($user['total_spent'], 2); ?> ₺
                                    </strong>
                                </td>
                                <td>
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($user['id'] != $currentUser['id']): ?>
                                        <button type="button" class="btn btn-outline-danger" 
                                                onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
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

<!-- Kullanıcı Ekleme Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user-plus me-2"></i>Yeni Kullanıcı Ekle
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_user">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">
                            <i class="fas fa-user me-1"></i>Ad Soyad *
                        </label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock me-1"></i>Şifre *
                        </label>
                        <input type="password" class="form-control" id="password" name="password" 
                               minlength="6" required>
                        <div class="form-text">En az 6 karakter olmalıdır</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label">
                            <i class="fas fa-user-tag me-1"></i>Rol *
                        </label>
                        <select class="form-select" id="role" name="role" required onchange="toggleCompanyField()">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="company_field" style="display: none;">
                        <label for="company_id" class="form-label">
                            <i class="fas fa-building me-1"></i>Firma *
                        </label>
                        <select class="form-select" id="company_id" name="company_id">
                            <option value="">Firma Seçin</option>
                            <?php foreach ($companies as $company): ?>
                            <option value="<?php echo $company['id']; ?>">
                                <?php echo htmlspecialchars($company['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Admin kullanıcıları için firma seçimi zorunludur</div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>İptal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Kullanıcı Ekle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Kullanıcı Silme Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle me-2"></i>Kullanıcı Sil
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" id="delete_user_id">
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Dikkat!</strong> Bu işlem geri alınamaz. Kullanıcı ve tüm verileri silinecektir.
                    </div>
                    
                    <p>Şu kullanıcıyı silmek istediğinizden emin misiniz?</p>
                    <div class="bg-light p-3 rounded">
                        <strong id="delete_user_name"></strong>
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

<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #007bff;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}
</style>

<script>
function deleteUser(userId, userName) {
    document.getElementById('delete_user_id').value = userId;
    document.getElementById('delete_user_name').textContent = userName;
    new bootstrap.Modal(document.getElementById('deleteUserModal')).show();
}

function toggleCompanyField() {
    const roleSelect = document.getElementById('role');
    const companyField = document.getElementById('company_field');
    const companySelect = document.getElementById('company_id');
    
    if (roleSelect.value === 'admin') {
        companyField.style.display = 'block';
        companySelect.required = true;
    } else {
        companyField.style.display = 'none';
        companySelect.required = false;
        companySelect.value = '';
    }
}
</script>

<?php include '../includes/footer.php'; ?>

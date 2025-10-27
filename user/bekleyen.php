<?php
/**
 * Bekleyen Araçlar Sayfası
 * Pending Vehicles Page
 */

require_once '../includes/auth.php';

// Kullanıcı rolü kontrolü
requireRole('user');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// User ID ekleme işlemi (AI analizi öncesi)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_user_id') {
    $recordId = (int)$_POST['record_id'];
    $userId = (int)$_POST['user_id'];
    
    // Kayıt kontrolü
    $stmt = $pdo->prepare("SELECT id FROM records WHERE id = ? AND status = 'Beklemede'");
    $stmt->execute([$recordId]);
    
    if ($stmt->fetch()) {
        // user_id'yi kayıt tablosuna ekle
        $stmt = $pdo->prepare("UPDATE records SET user_id = ? WHERE id = ?");
        if ($stmt->execute([$userId, $recordId])) {
            echo json_encode(['success' => true, 'message' => 'User ID added to record']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add user ID']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Record not found']);
    }
    exit();
}

// Fotoğraf yükleme işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'upload_receipt') {
    $recordId = (int)$_POST['record_id'];
    $price = floatval($_POST['price'] ?? 0);
    $aiLiters = floatval($_POST['ai_liters'] ?? 0);
    
    // Kayıt kontrolü
    $stmt = $pdo->prepare("SELECT id FROM records WHERE id = ? AND status = 'Beklemede'");
    $stmt->execute([$recordId]);
    
    if ($stmt->fetch()) {
        // Fotoğraf yükleme
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $uploadDir = '../uploads/fisler/';
            
            // Klasör yoksa oluştur
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileName = 'receipt_' . $recordId . '_' . time() . '.jpg';
            $uploadPath = $uploadDir . $fileName;
            
            // Dosya boyutu kontrolü (5MB max)
            if ($_FILES['photo']['size'] <= 5 * 1024 * 1024) {
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadPath)) {
                    // Kayıt güncelle - AI litre bilgisini de ekle
                    $stmt = $pdo->prepare("
                        UPDATE records 
                        SET status = 'Dolum yapıldı', 
                            photo_path = ?, 
                            price = ?, 
                            ai_liters = ?,
                            filled_at = NOW(), 
                            user_id = ? 
                        WHERE id = ?
                    ");
                    
                    if ($stmt->execute([$fileName, $price, $aiLiters, $currentUser['id'], $recordId])) {
                        $_SESSION['success_message'] = 'Fiş başarıyla yüklendi ve kayıt güncellendi. Dosya: ' . $fileName;
                        error_log("Fiş yüklendi: " . $uploadPath);
                    } else {
                        $_SESSION['error_message'] = 'Kayıt güncellenirken hata oluştu.';
                        error_log("Kayıt güncellenemedi: " . print_r($stmt->errorInfo(), true));
                    }
                } else {
                    $_SESSION['error_message'] = 'Fotoğraf yüklenirken hata oluştu.';
                    error_log("Dosya yüklenemedi: " . $uploadPath);
                }
            } else {
                $_SESSION['error_message'] = 'Fotoğraf boyutu çok büyük. Maksimum 5MB olmalıdır.';
            }
        } else {
            $_SESSION['error_message'] = 'Lütfen bir fotoğraf seçin.';
        }
    } else {
        $_SESSION['error_message'] = 'Geçersiz kayıt.';
    }
    
    redirect('user/bekleyen.php');
    exit();
}

// Bekleyen araçları getir (sadece kullanıcının firmasına ait) - ESKİ MANTIK
if (!isset($currentUser['company_id']) || $currentUser['company_id'] === null) {
    // Firma atanmamış kullanıcı - tüm bekleyen araçları göster
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as admin_name 
        FROM records r 
        LEFT JOIN users u ON r.admin_id = u.id 
        WHERE r.status = 'Beklemede' 
        ORDER BY r.created_at ASC
    ");
    $stmt->execute();
} else {
    // Normal kullanıcı - sadece kendi firmasının bekleyen araçları
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as admin_name 
        FROM records r 
        LEFT JOIN users u ON r.admin_id = u.id 
        WHERE r.status = 'Beklemede' AND r.company_id = ?
        ORDER BY r.created_at ASC
    ");
    $stmt->execute([$currentUser['company_id']]);
}
$pendingRecords = $stmt->fetchAll();

$pageTitle = 'Bekleyen Araçlar';
include '../includes/header.php';
?>

<!-- Başlık Bölümü -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body bg-gradient-warning text-dark rounded-3">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-2">
                            <i class="fas fa-clock me-2"></i>Bekleyen Araçlar
                        </h2>
                        <p class="mb-0 opacity-75">Dolum bekleyen araçları görüntüleyin ve işlem yapın</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="badge bg-dark fs-6">
                            <?php echo count($pendingRecords); ?> araç bekliyor
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (empty($pendingRecords)): ?>
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="bg-success bg-opacity-10 rounded-circle p-4 d-inline-block mb-3">
                    <i class="fas fa-check-circle fa-3x text-success"></i>
                </div>
                <h4 class="text-success">Tüm araçlar tamamlandı!</h4>
                <p class="text-muted mb-0">Şu anda dolum bekleyen araç bulunmuyor.</p>
            </div>
        </div>
    </div>
</div>
<?php else: ?>

<div class="row">
    <?php foreach ($pendingRecords as $record): ?>
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card border-0 shadow-sm card-hover" data-record-id="<?php echo $record['id']; ?>">
            <div class="card-header bg-warning text-dark border-0">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">
                        <i class="fas fa-car me-1"></i><?php echo htmlspecialchars($record['plate']); ?>
                    </h6>
                    <span class="badge bg-dark">
                        <?php echo number_format($record['litre'], 1); ?> L
                    </span>
                </div>
            </div>
            
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-6">
                        <small class="text-muted">Litre:</small><br>
                        <strong><?php echo number_format($record['litre'], 1); ?> L</strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">Tarih:</small><br>
                        <strong><?php echo date('d.m.Y H:i', strtotime($record['created_at'])); ?></strong>
                    </div>
                </div>
                
                <?php if ($record['admin_name']): ?>
                <div class="mb-3">
                    <small class="text-muted">Ekleyen:</small><br>
                    <strong><?php echo htmlspecialchars($record['admin_name']); ?></strong>
                </div>
                <?php endif; ?>
                
                <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" 
                        data-bs-target="#uploadModal<?php echo $record['id']; ?>">
                    <i class="fas fa-camera me-2"></i>Fiş Yükle
                </button>
            </div>
        </div>
    </div>
    
    <!-- Fiş Yükleme Modal -->
    <div class="modal fade" id="uploadModal<?php echo $record['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-camera me-2"></i>Fiş Yükle - <?php echo htmlspecialchars($record['plate']); ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <form method="POST" enctype="multipart/form-data" id="form<?php echo $record['id']; ?>" action="bekleyen.php">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="upload_receipt">
                        <input type="hidden" name="record_id" value="<?php echo $record['id']; ?>">
                        <input type="hidden" name="user_id" value="<?php echo $currentUser['id']; ?>">
                        
                        <!-- Tutar alanı AI tarafından otomatik doldurulacak -->
                        <input type="hidden" id="price<?php echo $record['id']; ?>" name="price" value="">
                        
                        <div class="mb-3">
                            <label for="photo<?php echo $record['id']; ?>" class="form-label">
                                <i class="fas fa-image me-1"></i>Fiş Fotoğrafı
                            </label>
                            <input type="file" class="form-control" id="photo<?php echo $record['id']; ?>" 
                                   name="photo" accept="image/*" required 
                                   onchange="previewImage(this, 'preview<?php echo $record['id']; ?>')">
                            <div class="form-text">Maksimum 5MB, JPG/PNG formatında</div>
                        </div>
                        
                        <div class="text-center mb-3">
                            <img id="preview<?php echo $record['id']; ?>" class="img-thumbnail" 
                                 style="display: none; max-width: 200px; max-height: 200px;">
                        </div>
                        
                        <!-- Yükleme Animasyonu -->
                        <div id="loadingAnimation<?php echo $record['id']; ?>" class="text-center" style="display: none;">
                            <div class="spinner-border text-primary mb-3" role="status">
                                <span class="visually-hidden">Yükleniyor...</span>
                            </div>
                            <h6 class="text-primary">
                                <i class="fas fa-robot me-2"></i>AI fişi analiz ediyor...
                            </h6>
                            <p class="text-muted">Lütfen bekleyin, bu işlem birkaç saniye sürebilir.</p>
                        </div>
                        
                        <!-- Analiz Sonucu -->
                        <div id="analysisResult<?php echo $record['id']; ?>" class="alert" style="display: none;">
                            <div id="analysisContent<?php echo $record['id']; ?>"></div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>İptal
                        </button>
                        <button type="button" class="btn btn-success" id="submitBtn<?php echo $record['id']; ?>" onclick="handleFormSubmit(<?php echo $record['id']; ?>, '<?php echo $record['plate']; ?>', '<?php echo date('Y-m-d', strtotime($record['created_at'])); ?>')">
                            <i class="fas fa-upload me-2"></i>Yükle ve Tamamla
                        </button>
                        
                        <!-- Gizli form submit butonu -->
                        <button type="submit" id="hiddenSubmitBtn<?php echo $record['id']; ?>" style="display: none;"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<!-- Toplu İşlemler -->
<?php if (!empty($pendingRecords)): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>Bilgilendirme
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="fas fa-camera me-2"></i>Fiş Yükleme:</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i>Fotoğraf net ve okunabilir olmalı</li>
                            <li><i class="fas fa-check text-success me-2"></i>Maksimum dosya boyutu: 5MB</li>
                            <li><i class="fas fa-check text-success me-2"></i>Desteklenen formatlar: JPG, PNG</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fas fa-robot me-2"></i>AI Analizi:</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i>Fiş yükleyip "Yükle ve Tamamla" butonuna tıklayın</li>
                            <li><i class="fas fa-check text-success me-2"></i>AI otomatik olarak tutar, litre ve plaka bilgilerini çıkaracak</li>
                            <li><i class="fas fa-check text-success me-2"></i>Plaka ve tarih uyumsuzluğunda uyarı alacaksınız</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Akıllı yenileme sistemi - Sadece yeni kayıt varsa yenile -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    let checkInterval;
    let isFormActive = false;
    let lastRecordId = 0;
    
    // Yenileme butonu
    const refreshButton = document.createElement('button');
    refreshButton.className = 'btn btn-outline-primary btn-sm me-2';
    refreshButton.innerHTML = '<i class="fas fa-sync-alt me-1"></i>Yenile';
    refreshButton.onclick = function() {
        if (!isFormActive) {
            window.location.reload();
        } else {
            alert('Form doldurulurken yenileme yapılamaz!');
        }
    };
    
    // Sayfanın en üstüne ekle
    const container = document.querySelector('.container-fluid');
    if (container) {
        // Yenileme butonunu header'a ekle
        const headerRow = container.querySelector('.row:first-child');
        if (headerRow) {
            const col = headerRow.querySelector('.col-12');
            if (col) {
                col.appendChild(refreshButton);
            }
        }
    }
    
    // Mevcut son kayıt ID'sini al
    function getCurrentLastRecordId() {
        const recordCards = document.querySelectorAll('.card[data-record-id]');
        if (recordCards.length === 0) return 0;
        
        let maxId = 0;
        recordCards.forEach(card => {
            const recordId = parseInt(card.getAttribute('data-record-id'));
            if (recordId > maxId) {
                maxId = recordId;
            }
        });
        
        return maxId;
    }
    
    // Form aktivite kontrolü
    function checkFormActivity() {
        // Modal açık mı kontrol et
        const openModal = document.querySelector('.modal.show');
        if (openModal) {
            isFormActive = true;
            return true;
        }
        
        // File input'ta dosya seçili mi kontrol et
        const fileInputs = document.querySelectorAll('input[type="file"]');
        for (let input of fileInputs) {
            if (input.files && input.files.length > 0) {
                isFormActive = true;
                return true;
            }
        }
        
        // Text input'larda yazı var mı kontrol et
        const textInputs = document.querySelectorAll('input[type="text"], input[type="number"], textarea');
        for (let input of textInputs) {
            if (input.value.trim() !== '') {
                isFormActive = true;
                return true;
            }
        }
        
        isFormActive = false;
        return false;
    }
    
    // Yeni kayıt kontrolü
    function checkForNewRecords() {
        if (isFormActive) {
            // Form aktifken kontrol etme
            return;
        }
        
        // AJAX ile kayıt sayısını kontrol et
        fetch('check_new_records.php', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Kayıt ID kontrolü:', {
                    mevcut: lastRecordId,
                    yeni: data.last_record_id,
                    fark: data.last_record_id - lastRecordId
                });
                
                if (data.last_record_id > lastRecordId || data.last_record_id < lastRecordId) {
                    // Yeni kayıt var veya kayıt silinmiş, sayfayı yenile
                    if (data.last_record_id > lastRecordId) {
                        console.log('Yeni kayıt tespit edildi! Yenileniyor...');
                    } else {
                        console.log('Kayıt silinmiş tespit edildi! Yenileniyor...');
                    }
                    window.location.reload();
                } else {
                    // Değişiklik yok, sadece durumu güncelle
                    console.log('Değişiklik yok, kontrol devam ediyor...');
                }
                
                // lastRecordId'yi güncelle
                lastRecordId = data.last_record_id;
            } else {
                console.error('Kontrol hatası:', data.message);
            }
        })
        .catch(error => {
            console.error('AJAX hatası:', error);
        });
    }
    
    
    // İlk kontrol - mevcut son ID'yi al ve AJAX ile karşılaştır
    lastRecordId = getCurrentLastRecordId();
    console.log('Sayfa yüklendi, mevcut son ID:', lastRecordId);
    checkForNewRecords();
    
    // Her 10 saniyede bir kontrol et
    checkInterval = setInterval(checkForNewRecords, 10000);
    
    // Her 2 saniyede bir form durumunu kontrol et
    setInterval(function() {
        const wasActive = isFormActive;
        checkFormActivity();
        
        // Form durumu değiştiyse kontrol et
        if (wasActive !== isFormActive && !isFormActive) {
            setTimeout(checkForNewRecords, 1000);
        }
    }, 2000);
    
    // Sayfa kapatılırken interval'i temizle
    window.addEventListener('beforeunload', function() {
        if (checkInterval) {
            clearInterval(checkInterval);
        }
    });
    
});

    // Form gönderim işlemi - Global scope
    function handleFormSubmit(recordId, expectedPlate, expectedDate) {
        // Modal'ın tamamen yüklendiğinden emin ol
        setTimeout(() => {
            processFormSubmission(recordId, expectedPlate, expectedDate, 0); // retry count = 0
        }, 500); // Daha uzun bekleme süresi
    }
    
    function processFormSubmission(recordId, expectedPlate, expectedDate, retryCount = 0) {
        // Elementleri tekrar bul (modal açıldıktan sonra)
        const fileInput = document.getElementById('photo' + recordId);
        const submitBtn = document.getElementById('submitBtn' + recordId);
        const loadingAnimation = document.getElementById('loadingAnimation' + recordId);
        const analysisResult = document.getElementById('analysisResult' + recordId);
        const analysisContent = document.getElementById('analysisContent' + recordId);
        
        // Kritik elementlerin varlığını kontrol et
        if (!fileInput) {
            console.error('File input bulunamadı:', 'photo' + recordId);
            alert('Form elementi bulunamadı! Sayfayı yenileyin.');
            return false;
        }
        if (!submitBtn) {
            console.error('Submit button bulunamadı:', 'submitBtn' + recordId);
            alert('Submit button bulunamadı! Sayfayı yenileyin.');
            return false;
        }
        
        // Eksik elementleri dinamik olarak oluştur
        if (!loadingAnimation) {
            console.warn('Loading animation bulunamadı, oluşturuluyor:', 'loadingAnimation' + recordId);
            const modalBody = document.querySelector('#uploadModal' + recordId + ' .modal-body');
            if (modalBody) {
                const loadingDiv = document.createElement('div');
                loadingDiv.id = 'loadingAnimation' + recordId;
                loadingDiv.className = 'text-center';
                loadingDiv.style.display = 'none';
                loadingDiv.innerHTML = `
                    <div class="spinner-border text-primary mb-3" role="status">
                        <span class="visually-hidden">Yükleniyor...</span>
                    </div>
                    <h6 class="text-primary">
                        <i class="fas fa-robot me-2"></i>AI fişi analiz ediyor...
                    </h6>
                    <p class="text-muted">Lütfen bekleyin, bu işlem birkaç saniye sürebilir.</p>
                `;
                modalBody.appendChild(loadingDiv);
            }
        }
        
        if (!analysisResult || !analysisContent) {
            console.warn('Analysis elements bulunamadı, oluşturuluyor:', 'analysisResult' + recordId);
            const modalBody = document.querySelector('#uploadModal' + recordId + ' .modal-body');
            if (modalBody) {
                const analysisDiv = document.createElement('div');
                analysisDiv.id = 'analysisResult' + recordId;
                analysisDiv.className = 'alert';
                analysisDiv.style.display = 'none';
                
                const contentDiv = document.createElement('div');
                contentDiv.id = 'analysisContent' + recordId;
                analysisDiv.appendChild(contentDiv);
                
                modalBody.appendChild(analysisDiv);
            }
        }
        
        console.log('Element durumu:', {
            fileInput: !!fileInput,
            submitBtn: !!submitBtn,
            loadingAnimation: !!document.getElementById('loadingAnimation' + recordId),
            analysisResult: !!document.getElementById('analysisResult' + recordId),
            analysisContent: !!document.getElementById('analysisContent' + recordId)
        });
        
        // Fotoğraf kontrolü
        if (!fileInput.files[0]) {
            alert('Lütfen fiş fotoğrafını yükleyin!');
            return false;
        }
        
        // Dosya boyutu kontrolü (5MB)
        const fileSize = fileInput.files[0].size;
        const maxSize = 5 * 1024 * 1024; // 5MB
        if (fileSize > maxSize) {
            alert('Dosya boyutu çok büyük! Maksimum 5MB olmalıdır.');
            return false;
        }
        
        // Dosya boyutunu logla
        const fileSizeKB = Math.round(fileSize / 1024);
        console.log(`Uploading file: ${fileSizeKB} KB`);
        
        // Yükleme animasyonunu göster
        const currentLoadingAnimation = document.getElementById('loadingAnimation' + recordId);
        if (currentLoadingAnimation) {
            currentLoadingAnimation.style.display = 'block';
        }
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Analiz ediliyor...';
        
         // ÖNCE user_id'yi records tablosuna yaz
         const userData = new FormData();
         userData.append('action', 'add_user_id');
         userData.append('record_id', recordId);
         userData.append('user_id', <?php echo $currentUser['id']; ?>);
         
         fetch('bekleyen.php', {
             method: 'POST',
             body: userData
         })
         .then(response => {
             return response.text().then(text => {
                 try {
                     return JSON.parse(text);
                 } catch (e) {
                     console.error('User ID JSON Parse Error:', e);
                     console.error('Response Text:', text);
                     return {
                         success: false,
                         error: 'Server returned invalid JSON',
                         details: text.substring(0, 200) + '...'
                     };
                 }
             });
         })
         .then(data => {
             console.log('User ID added to record:', data);
             
             // User ID ekleme başarısızsa hata göster
             if (!data.success) {
                 throw new Error(data.message || 'Failed to add user ID to record');
             }
             
             // Şimdi AI analizi yap
             const aiFormData = new FormData();
             aiFormData.append('photo', fileInput.files[0]);
             aiFormData.append('record_id', recordId);
             
             return fetch('analyze_receipt.php', {
                 method: 'POST',
                 body: aiFormData
             });
         })
         .then(response => {
             console.log('API Response Status:', response.status);
             
             // Response'u text olarak oku, sonra JSON'a çevir
             return response.text().then(text => {
                 try {
                     return JSON.parse(text);
                 } catch (e) {
                     console.error('JSON Parse Error:', e);
                     console.error('Response Text:', text);
                     return {
                         success: false,
                         error: 'Server returned invalid JSON',
                         details: text.substring(0, 200) + '...'
                     };
                 }
             });
         })
        .then(data => {
            console.log('API Response Data:', data);
            // Loading animation'ı gizle
            const currentLoadingAnimation = document.getElementById('loadingAnimation' + recordId);
            if (currentLoadingAnimation) {
                currentLoadingAnimation.style.display = 'none';
            }
            
            // 429 hatası kontrolü - Rate limiting
            if (data.http_code === 429) {
                if (currentAnalysisResult && currentAnalysisContent) {
                    currentAnalysisResult.className = 'alert alert-warning';
                    currentAnalysisContent.innerHTML = `
                        <h6><i class="fas fa-clock me-2"></i>Çok Fazla İstek Gönderildi</h6>
                        <p class="mb-2">${data.details}</p>
                        <small class="text-muted">Lütfen ${data.retry_after || 60} saniye bekleyip tekrar deneyin.</small>
                    `;
                    currentAnalysisResult.style.display = 'block';
                }
                
                // Butonu yeniden etkinleştir
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-upload me-2"></i>Yükle ve Tamamla';
                return;
            }
            
             // 503 hatası kontrolü - Retry mekanizması
             if (data.http_code === 503) {
                 const maxRetries = 3;
                 const retryDelay = (retryCount + 1) * 10; // 10, 20, 30 saniye
                 
                 if (retryCount < maxRetries) {
                     // Retry yap
                     console.log(`API 503 hatası - ${retryDelay} saniye sonra tekrar denenecek (${retryCount + 1}/${maxRetries})`);
                     
                     if (currentAnalysisResult && currentAnalysisContent) {
                         currentAnalysisResult.className = 'alert alert-info';
                         currentAnalysisContent.innerHTML = `
                             <h6><i class="fas fa-spinner fa-spin me-2"></i>API Aşırı Yüklü - Tekrar Deneniyor</h6>
                             <p class="mb-2">${retryDelay} saniye sonra otomatik olarak tekrar denenecek...</p>
                             <div class="progress mb-2" style="height: 6px;">
                                 <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                      style="width: ${((retryCount + 1) / maxRetries) * 100}%"></div>
                             </div>
                             <small class="text-muted">Deneme: ${retryCount + 1}/${maxRetries}</small>
                         `;
                         currentAnalysisResult.style.display = 'block';
                     }
                     
                     // Retry için bekle
                     setTimeout(() => {
                         processFormSubmission(recordId, expectedPlate, expectedDate, retryCount + 1);
                     }, retryDelay * 1000);
                     return;
                 } else {
                     // Maksimum retry sayısına ulaşıldı
                     if (currentAnalysisResult && currentAnalysisContent) {
                         currentAnalysisResult.className = 'alert alert-danger';
                         currentAnalysisResult.style.display = 'block';
                         currentAnalysisContent.innerHTML = `
                             <div class="text-center">
                                 <i class="fas fa-exclamation-triangle fa-2x text-danger mb-2"></i>
                                 <h6 class="text-danger">API Geçici Olarak Kullanılamıyor</h6>
                                 <p class="mb-2">${data.details}</p>
                                 <p class="mb-2">Maksimum deneme sayısına ulaşıldı.</p>
                                 <p class="text-muted">Lütfen daha sonra tekrar deneyin.</p>
                                 <p class="text-info small">
                                     <i class="fas fa-info-circle me-1"></i>
                                     Hesaplama yapılmadan form gönderilemez.
                                 </p>
                             </div>
                         `;
                         currentAnalysisResult.style.display = 'block';
                     }
                     
                     // Butonu yeniden etkinleştir
                     submitBtn.disabled = false;
                     submitBtn.innerHTML = '<i class="fas fa-redo me-2"></i>Tekrar Dene';
                     return;
                 }
             }
            
            // Analysis result'ı bul veya oluştur
            let currentAnalysisResult = document.getElementById('analysisResult' + recordId);
            let currentAnalysisContent = document.getElementById('analysisContent' + recordId);
            
            if (!currentAnalysisResult) {
                // Analysis result yoksa modal body'ye ekle
                const modalBody = document.querySelector('#uploadModal' + recordId + ' .modal-body');
                if (modalBody) {
                    const analysisDiv = document.createElement('div');
                    analysisDiv.id = 'analysisResult' + recordId;
                    analysisDiv.className = 'alert';
                    analysisDiv.style.display = 'none';
                    
                    const contentDiv = document.createElement('div');
                    contentDiv.id = 'analysisContent' + recordId;
                    analysisDiv.appendChild(contentDiv);
                    
                    modalBody.appendChild(analysisDiv);
                    
                    currentAnalysisResult = analysisDiv;
                    currentAnalysisContent = contentDiv;
                }
            }
            
            if (data.success && data.analysis.receipts && data.analysis.receipts.length > 0) {
                // Plaka ve tarih kontrolü
                const analysis = data.analysis.receipts[0];
                
                // Plaka karşılaştırmasında O/0 normalizasyonu yap
                const normalizePlate = (plate) => {
                    return plate.toUpperCase()
                        .replace(/O/g, '0')  // O harfini 0 rakamına çevir
                        .replace(/I/g, '1')  // I harfini 1 rakamına çevir
                        .replace(/S/g, '5'); // S harfini 5 rakamına çevir (opsiyonel)
                };
                
                const normalizedAnalysisPlate = normalizePlate(analysis.plate || '');
                const normalizedExpectedPlate = normalizePlate(expectedPlate);
                
                const plateMatch = analysis.plate && normalizedAnalysisPlate === normalizedExpectedPlate;
                
                // Tarih kontrolü - veritabanındaki created_at tarihine göre
                let dateMatch = false;
                if (analysis.date) {
                    const receiptDate = new Date(analysis.date + 'T00:00:00');
                    const expectedDateObj = new Date(expectedDate + 'T00:00:00');
                    
                    // Fiş tarihi, beklenen tarihten 0-2 gün sonra olmalı
                    const daysDiff = (receiptDate - expectedDateObj) / (1000 * 60 * 60 * 24);
                    dateMatch = daysDiff >= 0 && daysDiff <= 2; // 0-2 gün ilerisi
                    
                    console.log('Tarih kontrolü:', {
                        receiptDate: analysis.date,
                        expectedDate: expectedDate,
                        daysDiff: daysDiff,
                        dateMatch: dateMatch
                    });
                }
                
                if (!plateMatch || !dateMatch) {
                    // Yanlış fiş uyarısı
                    if (currentAnalysisResult && currentAnalysisContent) {
                        currentAnalysisResult.className = 'alert alert-danger';
                        currentAnalysisResult.style.display = 'block';
                        currentAnalysisContent.innerHTML = `
                        <div class="text-center">
                            <i class="fas fa-exclamation-triangle fa-3x text-danger mb-3"></i>
                            <h5 class="text-danger">Yanlış Fiş!</h5>
                            <p class="mb-2">Bu fiş bu araç için uygun değil:</p>
                            
                            ${!plateMatch ? `
                                <div class="alert alert-warning mb-2">
                                    <i class="fas fa-car me-2"></i><strong>Plaka Uyuşmuyor!</strong><br>
                                    Beklenen: ${expectedPlate} → ${normalizedExpectedPlate}<br>
                                    Fişteki: ${analysis.plate || 'Bulunamadı'} → ${normalizedAnalysisPlate}
                                </div>
                            ` : ''}
                            
                            ${!dateMatch ? `
                                <div class="alert alert-warning mb-2">
                                    <i class="fas fa-calendar me-2"></i><strong>Tarih Uyuşmuyor!</strong><br>
                                    Beklenen: ${expectedDate}<br>
                                    Fişteki: ${analysis.date || 'Bulunamadı'}
                                </div>
                            ` : ''}
                            
                            <p class="text-muted">Lütfen doğru fişi yükleyin veya manuel olarak devam edin.</p>
                            <p class="text-info small">
                                <i class="fas fa-info-circle me-1"></i>
                                Tarih toleransı: Kayıt tarihi + 2 gün kabul edilir.
                            </p>
                        </div>
                    `;
                    }
                    
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-upload me-2"></i>Yükle ve Tamamla';
                    return false;
                }
                
                 // Doğru fiş - tutarı ve litre bilgisini doldur
                 let totalPrice = 0;
                 let totalLiters = 0;
                 data.analysis.receipts.forEach(receipt => {
                     totalPrice += parseFloat(receipt.price) || 0;
                     totalLiters += parseFloat(receipt.liters) || 0;
                 });
                 
                 document.getElementById('price' + recordId).value = totalPrice.toFixed(2);
                 
                 // AI litre bilgisini gizli input'a ekle
                 let aiLitersInput = document.getElementById('ai_liters' + recordId);
                 if (!aiLitersInput) {
                     // Gizli input oluştur
                     const form = document.getElementById('form' + recordId);
                     const hiddenInput = document.createElement('input');
                     hiddenInput.type = 'hidden';
                     hiddenInput.id = 'ai_liters' + recordId;
                     hiddenInput.name = 'ai_liters';
                     form.appendChild(hiddenInput);
                     aiLitersInput = hiddenInput;
                 }
                 aiLitersInput.value = totalLiters.toFixed(2);
                
                // Başarı mesajı
                if (currentAnalysisResult && currentAnalysisContent) {
                    currentAnalysisResult.className = 'alert alert-success';
                    currentAnalysisResult.style.display = 'block';
                    currentAnalysisContent.innerHTML = `
                     <div class="text-center">
                         <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                         <h6 class="text-success">Analiz Başarılı!</h6>
                         <p class="mb-1"><strong>Plaka:</strong> ${analysis.plate}</p>
                         <p class="mb-1"><strong>AI Litre:</strong> ${totalLiters.toFixed(2)} L</p>
                         <p class="mb-1"><strong>Tutar:</strong> ${totalPrice.toFixed(2)} ₺</p>
                         <p class="mb-0"><strong>Yakıt:</strong> ${analysis.fuel_type}</p>
                     </div>
                `;
                }
                
                // Formu otomatik gönder - AI analizi başarılı olduktan sonra
                setTimeout(() => {
                    const hiddenSubmitBtn = document.getElementById('hiddenSubmitBtn' + recordId);
                    if (hiddenSubmitBtn) {
                        hiddenSubmitBtn.click();
                    }
                }, 2000);
                
             } else {
                 // Analiz başarısız - Manuel gönder butonu yok
                 if (currentAnalysisResult && currentAnalysisContent) {
                     currentAnalysisResult.className = 'alert alert-danger';
                     currentAnalysisResult.style.display = 'block';
                     currentAnalysisContent.innerHTML = `
                     <div class="text-center">
                         <i class="fas fa-exclamation-triangle fa-2x text-danger mb-2"></i>
                         <h6 class="text-danger">Analiz Başarısız!</h6>
                         <p class="mb-2">${data.error || 'Fiş analiz edilemedi.'}</p>
                         <p class="text-muted">Lütfen farklı bir fiş fotoğrafı deneyin.</p>
                         <p class="text-info small">
                             <i class="fas fa-info-circle me-1"></i>
                             Hesaplama yapılmadan form gönderilemez.
                         </p>
                     </div>
                 `;
                 }
                 
                 // Butonu yeniden etkinleştir - yeni deneme için
                 submitBtn.disabled = false;
                 submitBtn.innerHTML = '<i class="fas fa-redo me-2"></i>Tekrar Dene';
             }
        })
        .catch(error => {
            console.error('Analiz hatası:', error);
            const currentLoadingAnimation = document.getElementById('loadingAnimation' + recordId);
            if (currentLoadingAnimation) {
                currentLoadingAnimation.style.display = 'none';
            }
            
            // Analysis result'ı bul veya oluştur
            let currentAnalysisResult = document.getElementById('analysisResult' + recordId);
            let currentAnalysisContent = document.getElementById('analysisContent' + recordId);
            
            if (!currentAnalysisResult) {
                const modalBody = document.querySelector('#uploadModal' + recordId + ' .modal-body');
                if (modalBody) {
                    const analysisDiv = document.createElement('div');
                    analysisDiv.id = 'analysisResult' + recordId;
                    analysisDiv.className = 'alert';
                    analysisDiv.style.display = 'none';
                    
                    const contentDiv = document.createElement('div');
                    contentDiv.id = 'analysisContent' + recordId;
                    analysisDiv.appendChild(contentDiv);
                    
                    modalBody.appendChild(analysisDiv);
                    
                    currentAnalysisResult = analysisDiv;
                    currentAnalysisContent = contentDiv;
                }
            }
            
             if (currentAnalysisResult && currentAnalysisContent) {
                 currentAnalysisResult.className = 'alert alert-danger';
                 currentAnalysisResult.style.display = 'block';
                 currentAnalysisContent.innerHTML = `
                     <div class="text-center">
                         <i class="fas fa-times-circle fa-2x text-danger mb-2"></i>
                         <h6 class="text-danger">Hata Oluştu!</h6>
                         <p class="mb-2">Analiz sırasında hata oluştu: ${error.message}</p>
                         <p class="text-muted">Lütfen farklı bir fiş fotoğrafı deneyin.</p>
                         <p class="text-info small">
                             <i class="fas fa-info-circle me-1"></i>
                             Hesaplama yapılmadan form gönderilemez.
                         </p>
                     </div>
                 `;
             }
             
             // Butonu yeniden etkinleştir - yeni deneme için
             submitBtn.disabled = false;
             submitBtn.innerHTML = '<i class="fas fa-redo me-2"></i>Tekrar Dene';
        });
        
        // Form gönderimini manuel olarak yapacağız
    }

// Dosya seçildiğinde preview göster - Global scope
function previewImage(input, previewId) {
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById(previewId).src = e.target.result;
            document.getElementById(previewId).style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}
</script>

<?php include '../includes/footer.php'; ?>

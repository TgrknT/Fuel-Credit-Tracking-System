<?php
/**
 * Fiş Analizi - Gemini AI Entegrasyonu
 * Receipt Analysis with Gemini AI
 */

require_once '../includes/auth.php';
require_once '../config/gemini.php';

// User rolü kontrolü
requireRole('user');

$currentUser = getCurrentUser();
$pdo = getDBConnection();

// Sadece POST isteklerini kabul et
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Dosya yükleme kontrolü
if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded or upload error']);
    exit;
}

$recordId = $_POST['record_id'] ?? null;

if (!$recordId) {
    http_response_code(400);
    echo json_encode(['error' => 'Record ID is required']);
    exit;
}

// Record'u kontrol et
$stmt = $pdo->prepare("SELECT * FROM records WHERE id = ? AND user_id = ? AND status = 'Beklemede'");
$stmt->execute([$recordId, $currentUser['id']]);
$record = $stmt->fetch();

if (!$record) {
    http_response_code(404);
    echo json_encode(['error' => 'Record not found or not accessible']);
    exit;
}

// Dosya bilgilerini al
$file = $_FILES['photo'];
$fileName = $file['name'];
$fileTmpName = $file['tmp_name'];
$fileSize = $file['size'];
$fileType = $file['type'];

// Dosya boyutu kontrolü (5MB)
if ($fileSize > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['error' => 'File size too large. Maximum 5MB allowed.']);
    exit;
}

// Dosya türü kontrolü
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
if (!in_array($fileType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid file type. Only JPG and PNG allowed.']);
    exit;
}

// Uploads klasörünü oluştur
$uploadDir = '../uploads/fisler/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Benzersiz dosya adı oluştur
$fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
$uniqueFileName = 'receipt_' . $recordId . '_' . time() . '.' . $fileExtension;
$filePath = $uploadDir . $uniqueFileName;

// Resim sıkıştırma fonksiyonu - GD kütüphanesi kontrolü ile
function compressImage($source, $destination, $quality = 85, $maxWidth = 1920, $maxHeight = 1080) {
    // GD kütüphanesi kontrolü
    if (!extension_loaded('gd')) {
        error_log('GD extension not loaded, skipping image compression');
        return false;
    }
    
    // GD fonksiyonları kontrolü
    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagejpeg')) {
        error_log('GD image functions not available, skipping image compression');
        return false;
    }
    
    $imageInfo = getimagesize($source);
    if (!$imageInfo) {
        return false;
    }
    
    $mimeType = $imageInfo['mime'];
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    
    // Resim boyutunu kontrol et ve gerekirse küçült
    if ($width > $maxWidth || $height > $maxHeight) {
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $newWidth = intval($width * $ratio);
        $newHeight = intval($height * $ratio);
    } else {
        $newWidth = $width;
        $newHeight = $height;
    }
    
    // Kaynak resmi yükle
    switch ($mimeType) {
        case 'image/jpeg':
            $sourceImage = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $sourceImage = imagecreatefrompng($source);
            break;
        default:
            return false;
    }
    
    if (!$sourceImage) {
        return false;
    }
    
    // Yeni boyutlarda resim oluştur
    $newImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // PNG şeffaflığını koru
    if ($mimeType === 'image/png') {
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
    }
    
    // Resmi yeniden boyutlandır
    imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Sıkıştırılmış resmi kaydet
    $result = false;
    switch ($mimeType) {
        case 'image/jpeg':
            $result = imagejpeg($newImage, $destination, $quality);
            break;
        case 'image/png':
            // PNG için kalite 0-9 arası (9 en yüksek sıkıştırma)
            $pngQuality = intval(9 - ($quality / 100) * 9);
            $result = imagepng($newImage, $destination, $pngQuality);
            break;
    }
    
    // Belleği temizle
    imagedestroy($sourceImage);
    imagedestroy($newImage);
    
    return $result;
}

// Dosyayı sıkıştırarak kaydet
$compressedFilePath = $filePath;
if (!compressImage($fileTmpName, $compressedFilePath, IMAGE_COMPRESSION_QUALITY, IMAGE_MAX_WIDTH, IMAGE_MAX_HEIGHT)) {
    // Sıkıştırma başarısız olursa orijinal dosyayı kullan
    error_log('Image compression failed, using original file');
    if (!move_uploaded_file($fileTmpName, $filePath)) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save file']);
        exit;
    }
} else {
    // Sıkıştırma başarılı, orijinal dosyayı sil
    unlink($fileTmpName);
    error_log('Image compression successful');
}

// Gemini API anahtarı kontrolü
if (GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY_HERE') {
    // API anahtarı yoksa manuel analiz yap
    echo json_encode([
        'success' => false,
        'error' => 'Gemini API key not configured. Please update config/gemini.php file.',
        'manual_mode' => true
    ]);
    exit;
}

// Rate limiting - Son 60 saniyede aynı kullanıcıdan kaç istek geldi
$stmt = $pdo->prepare("
    SELECT COUNT(*) as request_count 
    FROM receipt_analysis 
    WHERE record_id IN (
        SELECT id FROM records WHERE user_id = ?
    ) AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)
");
$stmt->execute([$currentUser['id']]);
$rateLimit = $stmt->fetch();

if ($rateLimit['request_count'] >= 5) { // 60 saniyede maksimum 5 istek
    http_response_code(429);
    echo json_encode([
        'error' => 'Çok fazla istek gönderildi',
        'details' => 'Lütfen 1 dakika bekleyip tekrar deneyin.',
        'retry_after' => 60
    ]);
    exit;
}

// API aşırı yüklenmesini önlemek için kısa bekleme
usleep(500000); // 0.5 saniye bekle

// Sıkıştırılmış dosya boyutunu logla
$compressedFileSize = filesize($filePath);
$compressedFileSizeKB = round($compressedFileSize / 1024, 2);
error_log("Compressed file size: {$compressedFileSizeKB} KB");

// Dosya boyutu hala çok büyükse uyarı ver (GD yoksa sıkıştırma yapamayız)
if ($compressedFileSizeKB > IMAGE_MAX_SIZE_KB) {
    error_log("File size ({$compressedFileSizeKB} KB) exceeds recommended size ({IMAGE_MAX_SIZE_KB} KB)");
    error_log("GD extension not available for compression, using original file");
}

// Gemini API'ye gönder
$imageData = base64_encode(file_get_contents($filePath));
$mimeType = mime_content_type($filePath);

// Base64 veri boyutunu logla
$base64Size = strlen($imageData);
$base64SizeKB = round($base64Size / 1024, 2);
error_log("Base64 data size: {$base64SizeKB} KB");

$prompt = "Bu yakıt fişini DİKKATLİCE inceleyin ve SADECE JSON formatında yanıt verin. Başka hiçbir metin eklemeyin.

ÖNEMLİ TALİMATLAR:
1. Fişi yakınlaştırıp dikkatlice inceleyin
2. Plaka numarasını TAM OLARAK okuyun (O/0, I/1 karışıklığına dikkat edin)
3. Tarihi TAM OLARAK belirleyin (YYYY-MM-DD formatında)
4. Tutarı ve litre miktarını DOĞRU okuyun

Çıkarılacak bilgiler:
- Plaka numarası (tam olarak)
- Toplam litre miktarı  
- Toplam fiyat
- Yakıt türü (benzin, dizel, LPG)
- Tarih (YYYY-MM-DD formatında)

ZORUNLU JSON FORMATI:
{
  \"receipts\": [
    {
      \"plate\": \"34ABC123\",
      \"liters\": 25.5,
      \"price\": 125.50,
      \"fuel_type\": \"benzin\",
      \"date\": \"2024-01-15\"
    }
  ]
}

SADECE BU JSON FORMATINI DÖNDÜRÜN, BAŞKA HİÇBİR METİN EKLEMEYİN.";

$url = GEMINI_API_URL . '?key=' . GEMINI_API_KEY;


$data = [
    'contents' => [
        [
            'parts' => [
                [
                    'text' => $prompt
                ],
                [
                    'inline_data' => [
                        'mime_type' => $mimeType,
                        'data' => $imageData
                    ]
                ]
            ]
        ]
    ],
    'generationConfig' => [
        'temperature' => GEMINI_TEMPERATURE,
        'topK' => GEMINI_TOP_K,
        'topP' => GEMINI_TOP_P,
        'maxOutputTokens' => GEMINI_MAX_OUTPUT_TOKENS
    ]
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// Debug logları
error_log('Gemini API Request - Record ID: ' . $recordId);
error_log('Gemini API Response Code: ' . $httpCode);
error_log('Gemini API Response Length: ' . strlen($response));
error_log('Gemini API Response (first 500 chars): ' . substr($response, 0, 500));

if ($curlError) {
    error_log('cURL Error: ' . $curlError);
    http_response_code(500);
    echo json_encode(['error' => 'cURL Error', 'details' => $curlError]);
    exit;
}

if ($httpCode !== 200) {
    error_log('HTTP Error: ' . $httpCode . ' - Response: ' . $response);
    
    // 503 hatası için özel mesaj
    if ($httpCode === 503) {
        http_response_code(503);
        echo json_encode([
            'error' => 'Gemini API geçici olarak kullanılamıyor',
            'details' => 'API aşırı yüklü. Lütfen birkaç dakika sonra tekrar deneyin.',
            'retry_after' => 60, // 60 saniye sonra tekrar deneyin
            'http_code' => $httpCode
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Gemini API error', 'details' => $response, 'http_code' => $httpCode]);
    }
    exit;
}

$result = json_decode($response, true);

if (!isset($result['candidates'][0]['content']['parts'][0]['text'])) {
    http_response_code(500);
    echo json_encode(['error' => 'Invalid response from Gemini API']);
    exit;
}

$aiResponse = $result['candidates'][0]['content']['parts'][0]['text'];

// Markdown JSON bloklarını temizle
$cleanResponse = $aiResponse;
if (strpos($aiResponse, '```json') !== false) {
    // ```json ile başlayan ve ``` ile biten blokları temizle
    $cleanResponse = preg_replace('/```json\s*/', '', $aiResponse);
    $cleanResponse = preg_replace('/```\s*$/', '', $cleanResponse);
    $cleanResponse = trim($cleanResponse);
}

// JSON'u parse et
$analysisResult = json_decode($cleanResponse, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    // JSON parse hatası, raw response'u döndür
    error_log('Gemini AI Raw Response: ' . $aiResponse);
    error_log('Cleaned Response: ' . $cleanResponse);
    echo json_encode([
        'success' => false,
        'raw_response' => $aiResponse,
        'cleaned_response' => $cleanResponse,
        'error' => 'Failed to parse AI response as JSON',
        'json_error' => json_last_error_msg()
    ]);
    exit;
}

// Analiz sonuçlarını veritabanına kaydet
try {
    $pdo->beginTransaction();
    
    // Önceki analizleri sil
    $stmt = $pdo->prepare("DELETE FROM receipt_analysis WHERE record_id = ?");
    $stmt->execute([$recordId]);
    
    // Yeni analiz sonuçlarını kaydet
    if (isset($analysisResult['receipts']) && is_array($analysisResult['receipts'])) {
        foreach ($analysisResult['receipts'] as $receipt) {
            $stmt = $pdo->prepare("
                INSERT INTO receipt_analysis 
                (record_id, plate, liters, price, fuel_type, analysis_date, raw_analysis) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $recordId,
                $receipt['plate'] ?? '',
                $receipt['liters'] ?? 0,
                $receipt['price'] ?? 0,
                $receipt['fuel_type'] ?? '',
                $receipt['date'] ?? date('Y-m-d'),
                $aiResponse
            ]);
        }
    }
    
    $pdo->commit();
    
    // Başarılı analiz sonucu
    echo json_encode([
        'success' => true,
        'analysis' => $analysisResult,
        'file_path' => $filePath
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>

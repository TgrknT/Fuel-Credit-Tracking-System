<?php
/**
 * Yeni kayıt kontrolü için AJAX endpoint
 * AJAX endpoint for checking new records
 */

// Hata raporlamayı aç
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/auth.php';

// Kullanıcı rolü kontrolü
requireRole('user');

// Veritabanı bağlantısını al
$pdo = getDBConnection();

// AJAX isteği kontrolü
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
    exit;
}

try {
    // Bekleyen kayıtların en son ID'sini al
    $stmt = $pdo->prepare("SELECT id FROM records WHERE status = 'Beklemede' ORDER BY id DESC LIMIT 1");
    $stmt->execute();
    $lastRecordId = $stmt->fetchColumn();
    
    // Başarılı yanıt
    echo json_encode([
        'success' => true,
        'last_record_id' => $lastRecordId ? (int)$lastRecordId : 0,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    // Hata yanıtı
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Veritabanı hatası: ' . $e->getMessage()
    ]);
}
?>

<?php
/**
 * Kurulum Scripti
 * Installation Script
 */

// Hata raporlamayı aç
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Veresiye Takip Sistemi - Kurulum</h1>";

// Composer kontrolü
if (!file_exists('vendor/autoload.php')) {
    echo "<div style='color: red;'>❌ Composer bağımlılıkları yüklenmemiş!</div>";
    echo "<p>Lütfen terminal'de şu komutu çalıştırın:</p>";
    echo "<code>composer install</code>";
    exit;
}

echo "<div style='color: green;'>✅ Composer bağımlılıkları yüklü</div>";

// Veritabanı bağlantısını test et
try {
    require_once 'config/db.php';
    $pdo = getDBConnection();
    echo "<div style='color: green;'>✅ Veritabanı bağlantısı başarılı</div>";
} catch (Exception $e) {
    echo "<div style='color: red;'>❌ Veritabanı bağlantı hatası: " . $e->getMessage() . "</div>";
    echo "<p>Lütfen config/db.php dosyasındaki veritabanı bilgilerini kontrol edin.</p>";
    exit;
}

// Klasör izinlerini kontrol et
$uploadsDir = 'uploads/fisler/';
if (!is_writable($uploadsDir)) {
    echo "<div style='color: red;'>❌ uploads/fisler/ klasörü yazılabilir değil!</div>";
    echo "<p>Lütfen klasör izinlerini ayarlayın:</p>";
    echo "<code>chmod 755 uploads/fisler/</code>";
} else {
    echo "<div style='color: green;'>✅ uploads/fisler/ klasörü yazılabilir</div>";
}

// Tabloları kontrol et
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        echo "<div style='color: orange;'>⚠️ Veritabanı tabloları oluşturuluyor...</div>";
        // Tablolar otomatik olarak config/db.php'de oluşturulacak
    } else {
        echo "<div style='color: green;'>✅ Veritabanı tabloları mevcut</div>";
    }
} catch (Exception $e) {
    echo "<div style='color: red;'>❌ Veritabanı tablo kontrolü hatası: " . $e->getMessage() . "</div>";
}

// Varsayılan kullanıcı kontrolü
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'superadmin'");
    $stmt->execute();
    $superadminCount = $stmt->fetchColumn();
    
    if ($superadminCount == 0) {
        echo "<div style='color: orange;'>⚠️ Varsayılan superadmin kullanıcısı oluşturuluyor...</div>";
    } else {
        echo "<div style='color: green;'>✅ Varsayılan superadmin kullanıcısı mevcut</div>";
    }
} catch (Exception $e) {
    echo "<div style='color: red;'>❌ Kullanıcı kontrolü hatası: " . $e->getMessage() . "</div>";
}

echo "<hr>";
echo "<h2>Kurulum Tamamlandı!</h2>";
echo "<p><strong>Varsayılan giriş bilgileri:</strong></p>";
echo "<ul>";
echo "<li><strong>E-posta:</strong> admin@veresiye.com</li>";
echo "<li><strong>Şifre:</strong> admin123</li>";
echo "</ul>";
echo "<p><strong>⚠️ Güvenlik:</strong> İlk girişten sonra mutlaka şifreyi değiştirin!</p>";
echo "<p><a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Giriş Yap</a></p>";

echo "<hr>";
echo "<h3>Sistem Bilgileri</h3>";
echo "<ul>";
echo "<li><strong>PHP Sürümü:</strong> " . PHP_VERSION . "</li>";
echo "<li><strong>MySQL Sürümü:</strong> " . $pdo->query('SELECT VERSION()')->fetchColumn() . "</li>";
echo "<li><strong>Web Sunucusu:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "</li>";
echo "<li><strong>Dosya Yükleme Limiti:</strong> " . ini_get('upload_max_filesize') . "</li>";
echo "</ul>";

echo "<hr>";
echo "<p><em>Bu kurulum scriptini güvenlik için silmeyi unutmayın!</em></p>";
?>

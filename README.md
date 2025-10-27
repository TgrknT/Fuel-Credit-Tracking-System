# Fuel Credit Tracking System (Yakıt Veresiye Takip Sistemi)

Modern, responsive and user-friendly fuel credit tracking system with AI-powered receipt analysis. Built with PHP 8+, MySQL, Bootstrap 5, and Google Gemini AI.

## 🌟 Features

### 🤖 AI-Powered Receipt Analysis
- **Google Gemini AI** integration for automatic receipt processing
- Intelligent plate number, date, and amount extraction
- Multi-receipt support
- Image compression for optimal API usage
- Automatic validation and matching

### 🔐 Security
- Role-based access control (Superadmin, Admin, User)
- Secure password hashing (bcrypt)
- CSRF protection
- SQL injection protection (PDO prepared statements)
- Secure file upload system

### 👥 User Roles

#### **Superadmin**
- System administrator
- Manage companies and users
- View all records across companies
- Company-based filtering

#### **Admin**
- Add vehicles and fueling requests
- Set credit limits
- View records and reports
- Excel export and bulk receipt download
- Manage vehicle fleet

#### **User**
- View pending fueling requests
- Upload receipts with AI analysis
- Track personal fueling history
- Shift-based view system (Night/Day shifts)
- Automatic receipt validation

### 📱 Modern Interface
- Fully responsive Bootstrap 5 design
- Mobile-friendly interface
- Hamburger menu
- Modern icons (Font Awesome)
- Toast notifications
- Modal-based interactions

### 📊 Reporting & Export
- Excel export functionality
- Date-based filtering
- Receipt presence tracking ("Var"/"Yok")
- Bulk receipt download (ZIP)
- Detailed statistics
- Shift-based viewing (for users)

### 🚗 Vehicle Management
- Plate-based tracking
- Requested vs analyzed liters display
- Photo upload system
- Status tracking (Pending/Completed)
- Automatic plate normalization (O/0, I/1 handling)

### 🔄 Shift System (User Panel)
- **Night Shift**: 00:00 - 07:10
- **Day Shift**: 07:10 - 24:00
- Special 17:10 refresh for early morning records
- Automatic shift-based filtering

## 🚀 Installation

### Requirements
- **PHP**: 8.0 or higher
- **MySQL**: 5.7+ or MariaDB 10.3+
- **Apache/Nginx** web server
- **Composer** for dependencies
- **GD Library** (optional, for image compression)
- **Google Gemini API Key** (for AI features)

### Step 1: Clone Repository
```bash
git clone https://github.com/yourusername/veresiye.git
cd veresiye
```

### Step 2: Install Dependencies
```bash
composer install --no-dev --optimize-autoloader
```

### Step 3: Create Database
Create a new MySQL database:
```sql
CREATE DATABASE veresiye_takip CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Step 4: Configure Database
Edit `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'veresiye_takip');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### Step 5: Configure Gemini AI
Edit `config/gemini.php`:
```php
define('GEMINI_API_KEY', 'YOUR_GEMINI_API_KEY');
```

### Step 6: Set File Permissions
```bash
chmod 755 uploads/
chmod 777 uploads/fisler/
```

### Step 7: Configure Web Server

For **Apache**, create or update `.htaccess`:
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]

# Security
<Files "config/*.php">
    Order Allow,Deny
    Deny from all
</Files>

# PHP settings
php_value upload_max_filesize 10M
php_value post_max_size 10M
php_value max_execution_time 300
php_value memory_limit 256M
```

### Step 8: Access Install Page
Visit: `http://yourdomain.com/install.php`

Follow the installation wizard to:
- Create database tables
- Create initial superadmin user
- Set up system configuration

### Step 9: Login
- **URL**: `http://yourdomain.com/login.php`
- **Username**: (created during installation)
- **Password**: (set during installation)

## 📁 Project Structure

```
veresiye/
├── index.php                 # Home page
├── login.php                 # Login page
├── install.php               # Installation wizard
├── config/
│   ├── db.php               # Database configuration
│   └── gemini.php           # Gemini AI configuration
├── includes/
│   ├── auth.php             # Authentication functions
│   ├── header.php           # Common header
│   └── footer.php           # Common footer
├── admin/
│   ├── dashboard.php        # Admin dashboard
│   ├── add_vehicle.php     # Add vehicle/fueling request
│   ├── vehicles.php         # Vehicle management
│   ├── limit.php           # Credit limit management
│   └── records.php         # Records and reports
├── user/
│   ├── bekleyen.php        # Pending vehicles
│   ├── dolumlar.php        # User's fuelings (shift-based)
│   ├── analyze_receipt.php # AI receipt analysis
│   └── check_new_records.php # Real-time updates
├── superadmin/
│   ├── dashboard.php       # Superadmin dashboard
│   ├── users.php           # User management
│   ├── companies.php       # Company management
│   └── records.php         # All records view
└── uploads/
    └── fisler/             # Receipt uploads
```

## 💾 Database Schema

### users Table
- `id`: Primary key
- `name`: Username
- `password`: Bcrypt hash
- `role`: superadmin/admin/user
- `company_id`: Foreign key (admins)
- `credit_limit`: Credit limit amount
- `created_at`: Creation timestamp

### companies Table
- `id`: Primary key
- `name`: Company name
- `created_at`: Creation timestamp

### vehicles Table
- `id`: Primary key
- `plate`: Vehicle plate number
- `owner_name`: Owner name
- `owner_phone`: Owner phone
- `company_id`: Foreign key
- `created_at`: Creation timestamp

### records Table
- `id`: Primary key
- `vehicle_id`: Foreign key (vehicles)
- `plate`: Plate number
- `litre`: Requested liters
- `ai_liters`: AI-analyzed liters
- `status`: Beklemede/Dolum yapıldı
- `price`: Total price
- `photo_path`: Receipt photo path
- `company_id`: Foreign key
- `admin_id`: Foreign key (users)
- `user_id`: Foreign key (users)
- `created_at`: Creation timestamp
- `filled_at`: Completion timestamp

## 🎯 Key Features

### AI Receipt Analysis
- Automatic plate number extraction
- Date extraction (with 2-day forward tolerance)
- Amount and liter extraction
- Fuel type detection
- Automatic validation against database records

### Plate Normalization
- Handles `O` vs `0` confusion
- Handles `I` vs `1` confusion
- Automatic character mapping for better matching

### Excel Export
- Requested vs analyzed liters
- Receipt presence info ("Var"/"Yok")
- Date-based filtering
- Company-based filtering (superadmin)
- UTF-8 encoding for Turkish characters

### Bulk Receipt Download
- Filter-based download
- ZIP archive creation
- Company-specific archives (superadmin)
- Missing file handling

### Shift System
- **Night Shift** (00:00-07:10): Records created before 07:10
- **Day Shift** (07:10-24:00): Records created after 07:10
- **Special Case**: Records created before 07:10 refresh at 17:10
- Only applies to "My Fuelings" (User) page

## 🔧 Configuration

### Gemini AI Settings
Edit `config/gemini.php`:
```php
define('GEMINI_API_KEY', 'your_key');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent');
define('GEMINI_TEMPERATURE', 0.1);
define('GEMINI_MAX_OUTPUT_TOKENS', 2048);

// Image compression
define('IMAGE_COMPRESSION_QUALITY', 85);
define('IMAGE_MAX_WIDTH', 1920);
define('IMAGE_MAX_HEIGHT', 1080);
define('IMAGE_MAX_SIZE_KB', 500);
```

### PHP Settings
Edit `php.ini`:
```ini
upload_max_filesize = 10M
post_max_size = 10M
max_file_uploads = 20
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
```

## 🛡️ Security Features

- **Password Hashing**: bcrypt with 10 rounds
- **SQL Injection**: PDO prepared statements
- **XSS Protection**: htmlspecialchars() usage
- **CSRF Protection**: Token-based protection
- **File Upload**: Secure validation and storage
- **Role Control**: Page-level access control
- **Session Security**: HttpOnly and Secure cookies
- **Input Validation**: Server and client-side validation

## 🐛 Troubleshooting

### Common Issues

#### 1. Database Connection Error
- Check database credentials in `config/db.php`
- Ensure MySQL service is running
- Verify user permissions

#### 2. File Upload Error
- Check `uploads/fisler/` folder permissions (777)
- Verify PHP upload limits
- Check disk space

#### 3. Gemini AI Error
- Verify API key in `config/gemini.php`
- Check internet connection
- Monitor rate limits (5 requests/60 seconds)
- Check API quota

#### 4. Excel Export Error
- Ensure Composer packages are installed
- Check PHP GD extension
- Increase memory limit

#### 5. Image Compression Error
- Enable GD extension in PHP: `extension=gd`
- Restart web server
- Fallback to original file if GD not available

## 📊 Performance Optimization

- **Image Compression**: Automatic resizing and compression
- **Rate Limiting**: 5 AI requests per minute per user
- **Database Indexing**: Proper indexes on foreign keys
- **Caching**: Session-based caching
- **Lazy Loading**: Optimized queries

## 🌐 Multi-Language Support

The system is prepared for multi-language support:
- Turkish (default)
- English (ready)

## 📝 License

This project is licensed under the MIT License.

## 🤝 Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📧 Contact

For questions or support: [Your Contact Info]

## 🎉 Acknowledgments

- Bootstrap 5 for UI components
- Font Awesome for icons
- Google Gemini AI for intelligent receipt analysis
- PHP community for great tools and libraries

---

**Made with ❤️ for efficient fuel credit management**

---

# Yakıt Veresiye Takip Sistemi

Modern, responsive ve kullanıcı dostu yakıt veresiye takip sistemi. AI destekli fiş analizi özelliği ile PHP 8+, MySQL, Bootstrap 5 ve Google Gemini AI kullanılarak geliştirilmiştir.

## 🌟 Özellikler

### 🤖 AI Destekli Fiş Analizi
- **Google Gemini AI** entegrasyonu ile otomatik fiş işleme
- Akıllı plaka numarası, tarih ve tutar çıkarma
- Çoklu fiş desteği
- Resim sıkıştırma ile optimize API kullanımı
- Otomatik doğrulama ve eşleştirme

### 🔐 Güvenlik
- Rol bazlı erişim kontrolü (Süperadmin, Admin, Kullanıcı)
- Güvenli şifre hashleme (bcrypt)
- CSRF koruması
- SQL injection koruması (PDO prepared statements)
- Güvenli dosya yükleme sistemi

### 👥 Kullanıcı Rolleri

#### **Süperadmin**
- Sistem yöneticisi
- Firma ve kullanıcı yönetimi
- Tüm kayıtları görüntüleme
- Firma bazlı filtreleme

#### **Admin**
- Araç ve dolum talebi ekleme
- Kredi limiti belirleme
- Kayıt ve rapor görüntüleme
- Excel export ve toplu fiş indirme
- Araç filosunu yönetme

#### **Kullanıcı**
- Bekleyen dolum taleplerini görüntüleme
- AI destekli fiş yükleme
- Kişisel dolum geçmişi
- Vardiya bazlı görüntüleme (Gece/Gündüz)
- Otomatik fiş doğrulama

### 📱 Modern Arayüz
- Tamamen responsive Bootstrap 5 tasarım
- Mobil uyumlu arayüz
- Hamburger menü
- Modern ikonlar (Font Awesome)
- Bildirim mesajları
- Modal tabanlı etkileşimler

### 📊 Raporlama ve Export
- Excel export işlevselliği
- Tarih bazlı filtreleme
- Fiş varlık takibi ("Var"/"Yok")
- Toplu fiş indirme (ZIP)
- Detaylı istatistikler
- Vardiya bazlı görüntüleme (kullanıcı için)

### 🚗 Araç Yönetimi
- Plaka bazlı takip
- İstenen ve yapılan litre gösterimi
- Fotoğraf yükleme sistemi
- Durum takibi (Beklemede/Tamamlandı)
- Otomatik plaka normalizasyonu (O/0, I/1 işleme)

### 🔄 Vardiya Sistemi (Kullanıcı Paneli)
- **Gece Vardiyası**: 00:00 - 07:10
- **Gündüz Vardiyası**: 07:10 - 24:00
- Erken saat kayıtları için özel 17:10 yenileme
- Otomatik vardiya bazlı filtreleme

## 🚀 Kurulum

### Gereksinimler
- **PHP**: 8.0 veya üzeri
- **MySQL**: 5.7+ veya MariaDB 10.3+
- **Apache/Nginx** web sunucusu
- **Composer** (bağımlılıklar için)
- **GD Kütüphanesi** (opsiyonel, resim sıkıştırma için)
- **Google Gemini API Anahtarı** (AI özellikleri için)

### Adım 1: Repoyu Klonlayın
```bash
git clone https://github.com/yourusername/veresiye.git
cd veresiye
```

### Adım 2: Bağımlılıkları Yükleyin
```bash
composer install --no-dev --optimize-autoloader
```

### Adım 3: Veritabanını Oluşturun
Yeni bir MySQL veritabanı oluşturun:
```sql
CREATE DATABASE veresiye_takip CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Adım 4: Veritabanını Yapılandırın
`config/db.php` dosyasını düzenleyin:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'veresiye_takip');
define('DB_USER', 'kullanici_adi');
define('DB_PASS', 'sifre');
```

### Adım 5: Gemini AI'yi Yapılandırın
`config/gemini.php` dosyasını düzenleyin:
```php
define('GEMINI_API_KEY', 'GEMINI_API_ANAHTARINIZ');
```

### Adım 6: Dosya İzinlerini Ayarlayın
```bash
chmod 755 uploads/
chmod 777 uploads/fisler/
```

### Adım 7: Web Sunucusunu Yapılandırın

**Apache** için `.htaccess` oluşturun veya güncelleyin:
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]

# Güvenlik
<Files "config/*.php">
    Order Allow,Deny
    Deny from all
</Files>

# PHP ayarları
php_value upload_max_filesize 10M
php_value post_max_size 10M
php_value max_execution_time 300
php_value memory_limit 256M
```

### Adım 8: Kurulum Sayfasına Erişin
Ziyaret edin: `http://domain.com/install.php`

Kurulum sihirbazını takip ederek:
- Veritabanı tablolarını oluşturun
- İlk süperadmin kullanıcısını oluşturun
- Sistem yapılandırmasını tamamlayın

### Adım 9: Giriş Yapın
- **URL**: `http://domain.com/login.php`
- **Kullanıcı Adı**: (kurulum sırasında oluşturulan)
- **Şifre**: (kurulum sırasında belirlenen)

## 📁 Proje Yapısı

```
veresiye/
├── index.php                 # Ana sayfa
├── login.php                 # Giriş sayfası
├── install.php               # Kurulum sihirbazı
├── config/
│   ├── db.php               # Veritabanı yapılandırması
│   └── gemini.php           # Gemini AI yapılandırması
├── includes/
│   ├── auth.php             # Kimlik doğrulama fonksiyonları
│   ├── header.php           # Ortak başlık
│   └── footer.php           # Ortak alt bilgi
├── admin/
│   ├── dashboard.php        # Admin paneli
│   ├── add_vehicle.php     # Araç/dolum talebi ekleme
│   ├── vehicles.php        # Araç yönetimi
│   ├── limit.php           # Kredi limiti yönetimi
│   └── records.php         # Kayıtlar ve raporlar
├── user/
│   ├── bekleyen.php        # Bekleyen araçlar
│   ├── dolumlar.php        # Kullanıcının dolumları (vardiya bazlı)
│   ├── analyze_receipt.php # AI fiş analizi
│   └── check_new_records.php # Gerçek zamanlı güncellemeler
├── superadmin/
│   ├── dashboard.php       # Süperadmin paneli
│   ├── users.php          # Kullanıcı yönetimi
│   ├── companies.php      # Firma yönetimi
│   └── records.php        # Tüm kayıtlar görünümü
└── uploads/
    └── fisler/            # Fiş yüklemeleri
```

## 💾 Veritabanı Şeması

### users Tablosu
- `id`: Birincil anahtar
- `name`: Kullanıcı adı
- `password`: Bcrypt hash
- `role`: superadmin/admin/user
- `company_id`: Yabancı anahtar (adminler için)
- `credit_limit`: Kredi limiti tutarı
- `created_at`: Oluşturulma zaman damgası

### companies Tablosu
- `id`: Birincil anahtar
- `name`: Firma adı
- `created_at`: Oluşturulma zaman damgası

### vehicles Tablosu
- `id`: Birincil anahtar
- `plate`: Araç plakası
- `owner_name`: Sahip adı
- `owner_phone`: Sahip telefonu
- `company_id`: Yabancı anahtar
- `created_at`: Oluşturulma zaman damgası

### records Tablosu
- `id`: Birincil anahtar
- `vehicle_id`: Yabancı anahtar (araçlar)
- `plate`: Plaka numarası
- `litre`: İstenen litre
- `ai_liters`: AI ile analiz edilen litre
- `status`: Beklemede/Dolum yapıldı
- `price`: Toplam fiyat
- `photo_path`: Fiş fotoğrafı yolu
- `company_id`: Yabancı anahtar
- `admin_id`: Yabancı anahtar (kullanıcılar)
- `user_id`: Yabancı anahtar (kullanıcılar)
- `created_at`: Oluşturulma zaman damgası
- `filled_at`: Tamamlanma zaman damgası

## 🎯 Temel Özellikler

### AI Fiş Analizi
- Otomatik plaka numarası çıkarma
- Tarih çıkarma (2 gün ileri tolerans)
- Tutar ve litre çıkarma
- Yakıt türü algılama
- Veritabanı kayıtlarına göre otomatik doğrulama

### Plaka Normalizasyonu
- `O` vs `0` karışıklığını ele alır
- `I` vs `1` karışıklığını ele alır
- Daha iyi eşleştirme için otomatik karakter eşleştirme

### Excel Export
- İstenen ve yapılan litreler
- Fiş varlık bilgisi ("Var"/"Yok")
- Tarih bazlı filtreleme
- Firma bazlı filtreleme (süperadmin)
- Türkçe karakterler için UTF-8 kodlama

### Toplu Fiş İndirme
- Filtre bazlı indirme
- ZIP arşiv oluşturma
- Firma bazlı arşivler (süperadmin)
- Eksik dosya işleme

### Vardiya Sistemi
- **Gece Vardiyası** (00:00-07:10): 07:10'dan önce oluşturulan kayıtlar
- **Gündüz Vardiyası** (07:10-24:00): 07:10'dan sonra oluşturulan kayıtlar
- **Özel Durum**: 07:10'dan önce oluşturulan kayıtlar 17:10'da yenilenir
- Sadece "Dolumlarım" (Kullanıcı) sayfasında geçerlidir

## 🔧 Yapılandırma

### Gemini AI Ayarları
`config/gemini.php` dosyasını düzenleyin:
```php
define('GEMINI_API_KEY', 'anahtar');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent');
define('GEMINI_TEMPERATURE', 0.1);
define('GEMINI_MAX_OUTPUT_TOKENS', 2048);

// Resim sıkıştırma
define('IMAGE_COMPRESSION_QUALITY', 85);
define('IMAGE_MAX_WIDTH', 1920);
define('IMAGE_MAX_HEIGHT', 1080);
define('IMAGE_MAX_SIZE_KB', 500);
```

### PHP Ayarları
`php.ini` dosyasını düzenleyin:
```ini
upload_max_filesize = 10M
post_max_size = 10M
max_file_uploads = 20
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
```

## 🛡️ Güvenlik Özellikleri

- **Şifre Hashleme**: 10 round bcrypt
- **SQL Injection**: PDO hazırlıklı ifadeler
- **XSS Koruması**: htmlspecialchars() kullanımı
- **CSRF Koruması**: Token tabanlı koruma
- **Dosya Yükleme**: Güvenli doğrulama ve depolama
- **Rol Kontrolü**: Sayfa seviyesi erişim kontrolü
- **Oturum Güvenliği**: HttpOnly ve Secure çerezler
- **Girdi Doğrulama**: Sunucu ve istemci tarafı doğrulama

## 🐛 Sorun Giderme

### Yaygın Sorunlar

#### 1. Veritabanı Bağlantı Hatası
- `config/db.php` dosyasındaki bilgileri kontrol edin
- MySQL servisinin çalıştığından emin olun
- Kullanıcı izinlerini doğrulayın

#### 2. Dosya Yükleme Hatası
- `uploads/fisler/` klasör izinlerini kontrol edin (777)
- PHP upload limitlerini doğrulayın
- Disk alanını kontrol edin

#### 3. Gemini AI Hatası
- `config/gemini.php` dosyasında API anahtarını doğrulayın
- İnternet bağlantısını kontrol edin
- Rate limitlerini izleyin (5 istek/60 saniye)
- API kotasını kontrol edin

#### 4. Excel Export Hatası
- Composer paketlerinin yüklendiğinden emin olun
- PHP GD uzantısını kontrol edin
- Bellek limitini artırın

#### 5. Resim Sıkıştırma Hatası
- PHP'de GD uzantısını etkinleştirin: `extension=gd`
- Web sunucusunu yeniden başlatın
- GD mevcut değilse orijinal dosyaya geri dönüş yapılır

## 📊 Performans Optimizasyonu

- **Resim Sıkıştırma**: Otomatik yeniden boyutlandırma ve sıkıştırma
- **Rate Limiting**: Kullanıcı başına dakikada 5 AI isteği
- **Veritabanı İndeksleme**: Yabancı anahtarlarda uygun indeksler
- **Önbellekleme**: Oturum tabanlı önbellekleme
- **Lazy Loading**: Optimize edilmiş sorgular

## 🌐 Çoklu Dil Desteği

Sistem çoklu dil desteği için hazırdır:
- Türkçe (varsayılan)
- İngilizce (hazır)

## 📝 Lisans

Bu proje MIT lisansı altında lisanslanmıştır.

## 🤝 Katkıda Bulunma

1. Repoyu fork edin
2. Özellik dalı oluşturun (`git checkout -b feature/HarikaOzellik`)
3. Değişikliklerinizi commit edin (`git commit -m 'Harika özellik ekle'`)
4. Dal'a push edin (`git push origin feature/HarikaOzellik`)
5. Pull Request açın

## 📧 İletişim

Sorular veya destek için: [İletişim Bilginiz]

## 🎉 Teşekkürler

- Bootstrap 5 - UI bileşenleri için
- Font Awesome - İkonlar için
- Google Gemini AI - Akıllı fiş analizi için
- PHP topluluğu - Harika araçlar ve kütüphaneler için

---

**Verimli yakıt veresiye yönetimi için ❤️ ile yapıldı**

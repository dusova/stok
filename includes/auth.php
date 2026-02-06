<?php
/**
 * Cemil Çalışkan Stok Takip Sistemi
 * Kimlik Doğrulama Kontrolü
 */

// Cache önleme - her zaman sunucudan çek
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Session timeout kontrolü
$timeoutDuration = 600; // Varsayılan 10 dakika

// Veritabanı bağlantısı varsa ayarı çekmeyi dene
if (isset($db) || (function_exists('getDB') && ($db = getDB()))) {
    try {
        $stmt = $db->query("SELECT deger FROM ayarlar WHERE anahtar = 'oturum_suresi'");
        if ($row = $stmt->fetch()) {
            $timeoutDuration = intval($row['deger']);
        }
    } catch (Exception $e) {
        // Hata durumunda varsayılanı kullan
    }
}

if (isset($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $timeoutDuration) {
        // Oturumu sonlandır
        session_unset();
        session_destroy();
        session_start(); // Yeni session başlat (timeout mesajı için)
        $_SESSION['timeout_message'] = 'Oturum süreniz doldu. Lütfen tekrar giriş yapın.';
        
        // Login sayfasına yönlendir
        $loginUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/login.php';
        if (strpos($loginUrl, 'includes') !== false || strpos($loginUrl, 'api') !== false) {
            $loginUrl = dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/login.php';
        }
        header('Location: ' . $loginUrl);
        exit;
    }
}

// Son aktivite zamanını güncelle
$_SESSION['last_activity'] = time();

// Session kontrolü
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    // Script'in bulunduğu dizini bul ve login.php'ye yönlendir
    $loginUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/login.php';
    // Eğer includes klasöründen çağrılıyorsa bir üst dizine git
    if (strpos($loginUrl, 'includes') !== false || strpos($loginUrl, 'api') !== false) {
        $loginUrl = dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/login.php';
    }
    header('Location: ' . $loginUrl);
    exit;
}

// Kullanıcı bilgilerini al
$currentUser = [
    'id' => $_SESSION['user_id'],
    'username' => $_SESSION['username'] ?? '',
    'name' => $_SESSION['user_name'] ?? 'Kullanıcı',
    'role' => $_SESSION['user_role'] ?? 'kullanici'
];

// Admin kontrolü fonksiyonu
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Kullanıcı adını döndür
function getCurrentUserName() {
    return $_SESSION['user_name'] ?? 'Kullanıcı';
}

// ============================================
// YETKİ YÖNETİM SİSTEMİ
// ============================================

/**
 * Admin yetkilerine ait izinler matrisi
 * Normal kullanıcıların yapamayacağı işlemler
 */
function getAdminPermissions() {
    return [
        'manage_users',           // Kullanıcı ekleme/düzenleme/silme
        'manage_settings',        // Firma ayarlarını değiştirme
        'manage_products',        // Ürün ekleme/düzenleme/silme
        'manage_categories',      // Kategori ekleme/düzenleme/silme
        'delete_transactions',    // İşlem silme
        'view_financials',        // Kar marjı, alış fiyatı, stok değeri görme
        'manage_customer_balance',// Bakiye ayarlama, ödeme alma
        'delete_customers',       // Müşteri silme
        'export_reports',         // Rapor PDF indirme
        'backup_database',        // Veritabanı yedekleme
    ];
}

/**
 * Belirli bir izne sahip olup olmadığını kontrol eder
 * @param string $permission İzin adı
 * @return bool
 */
function hasPermission($permission) {
    // Admin her şeyi yapabilir
    if (isAdmin()) {
        return true;
    }
    
    // Normal kullanıcılar admin izinlerine sahip değil
    $adminOnly = getAdminPermissions();
    return !in_array($permission, $adminOnly);
}

/**
 * İzin gerektiren işlem için kontrol yapar
 * Yetkisiz ise hata mesajı döner veya yönlendirir
 * @param string $permission İzin adı
 * @param bool $redirect Yönlendirme yapılsın mı
 * @param string $redirectUrl Yönlendirme URL'i
 * @return bool|void
 */
function requirePermission($permission, $redirect = false, $redirectUrl = 'index.php') {
    if (!hasPermission($permission)) {
        if ($redirect) {
            $_SESSION['permission_error'] = 'Bu işlem için yetkiniz bulunmamaktadır.';
            header('Location: ' . $redirectUrl);
            exit;
        }
        return false;
    }
    return true;
}

/**
 * JSON API istekleri için yetki kontrolü
 * Yetkisiz ise 403 döner
 * @param string $permission İzin adı
 */
function requirePermissionApi($permission) {
    if (!hasPermission($permission)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => 'Bu işlem için yetkiniz bulunmamaktadır.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/**
 * Sadece admin erişebilen sayfaların listesi
 * @return array
 */
function getAdminOnlyPages() {
    return ['kategoriler', 'ayarlar', 'raporlar'];
}

/**
 * Sayfa erişim kontrolü yapar
 * @param string $pageName Sayfa adı (uzantısız)
 */
function checkPageAccess($pageName) {
    $adminOnlyPages = getAdminOnlyPages();
    
    if (in_array($pageName, $adminOnlyPages) && !isAdmin()) {
        $_SESSION['permission_error'] = 'Bu sayfaya erişim yetkiniz bulunmamaktadır.';
        header('Location: index.php');
        exit;
    }
}

/**
 * Kullanıcı rolünü döndürür
 * @return string
 */
function getUserRole() {
    return $_SESSION['user_role'] ?? 'kullanici';
}

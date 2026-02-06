<?php
/**
 * Cemil Çalışkan Stok Takip Sistemi
 * Session Ping API - Oturum süresini kontrol ve yenileme
 */

require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Session timeout süresini al
$timeoutDuration = 600; // Varsayılan 10 dakika

try {
    $db = getDB();
    $stmt = $db->query("SELECT deger FROM ayarlar WHERE anahtar = 'oturum_suresi'");
    if ($row = $stmt->fetch()) {
        $timeoutDuration = intval($row['deger']);
    }
} catch (Exception $e) {
    // Varsayılanı kullan
}

// Session kontrolü
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'expired' => true,
        'message' => 'Oturum bulunamadı'
    ]);
    exit;
}

// Timeout kontrolü
if (isset($_SESSION['last_activity'])) {
    $elapsed = time() - $_SESSION['last_activity'];
    
    if ($elapsed > $timeoutDuration) {
        // Oturum zaman aşımına uğramış
        session_unset();
        session_destroy();
        
        echo json_encode([
            'success' => false,
            'expired' => true,
            'message' => 'Oturum süresi doldu'
        ]);
        exit;
    }
}

// Son aktivite zamanını güncelle
$_SESSION['last_activity'] = time();

// Kalan süreyi hesapla
$remaining = $timeoutDuration;

echo json_encode([
    'success' => true,
    'expired' => false,
    'remaining' => $remaining,
    'timeout' => $timeoutDuration,
    'message' => 'Oturum yenilendi'
]);

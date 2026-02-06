<?php
/**
 * Cemil Çalışkan Stok Takip Sistemi
 * Kurulum / Kullanıcı Oluşturma
 */

require_once 'config/database.php';

$message = '';
$messageType = '';

try {
    $db = getDB();
    
    // Şifreyi hashle (şifre: 123456)
    $sifre = password_hash('123456', PASSWORD_DEFAULT);
    
    // Önce mevcut kullanıcıyı kontrol et
    $stmt = $db->prepare("SELECT id FROM kullanicilar WHERE kullanici_adi = ?");
    $stmt->execute(['cemilcaliskan']);
    $exists = $stmt->fetch();
    
    if ($exists) {
        // Kullanıcı varsa şifresini güncelle
        $stmt = $db->prepare("UPDATE kullanicilar SET sifre = ?, durum = 'aktif' WHERE kullanici_adi = ?");
        $stmt->execute([$sifre, 'cemilcaliskan']);
        $message = "Kullanıcı güncellendi!";
    } else {
        // Yeni kullanıcı oluştur
        $stmt = $db->prepare("
            INSERT INTO kullanicilar (kullanici_adi, sifre, ad_soyad, eposta, rol, durum) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'cemilcaliskan',
            $sifre,
            'Cemil Çalışkan',
            'cemil@example.com',
            'admin',
            'aktif'
        ]);
        $message = "Kullanıcı oluşturuldu!";
    }
    
    // Admin kullanıcısını da güncelle
    $stmt = $db->prepare("SELECT id FROM kullanicilar WHERE kullanici_adi = ?");
    $stmt->execute(['admin']);
    $adminExists = $stmt->fetch();
    
    if ($adminExists) {
        $stmt = $db->prepare("UPDATE kullanicilar SET sifre = ?, durum = 'aktif' WHERE kullanici_adi = ?");
        $stmt->execute([$sifre, 'admin']);
    }
    
    $messageType = 'success';
    
} catch (PDOException $e) {
    $message = "Hata: " . $e->getMessage();
    $messageType = 'danger';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kurulum - Stok Takip</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .setup-card {
            background: #fff;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .success-icon {
            font-size: 4rem;
            color: #06d6a0;
        }
        .user-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        .user-info p {
            margin: 5px 0;
            font-size: 1.1rem;
        }
        .user-info strong {
            color: #4361ee;
        }
    </style>
</head>
<body>
    <div class="setup-card text-center">
        <?php if ($messageType === 'success'): ?>
            <div class="success-icon">✓</div>
            <h2 class="mt-3 mb-4"><?= $message ?></h2>
            
            <div class="user-info text-start">
                <h5 class="mb-3">Giriş Bilgileri:</h5>
                <p><strong>Kullanıcı Adı:</strong> cemilcaliskan</p>
                <p><strong>Şifre:</strong> 123456</p>
                <hr>
                <p class="text-muted small">Alternatif: admin / 123456</p>
            </div>
            
            <a href="login.php" class="btn btn-primary btn-lg w-100 mt-3">
                Giriş Yap
            </a>
            
            <p class="text-danger mt-4 small">
                <strong>Güvenlik:</strong> Bu dosyayı giriş yaptıktan sonra silin!
            </p>
        <?php else: ?>
            <div class="text-danger">
                <h2>Hata!</h2>
                <p><?= htmlspecialchars($message) ?></p>
                <p class="mt-3">Veritabanının oluşturulduğundan emin olun.</p>
                <a href="setup.php" class="btn btn-primary mt-3">Tekrar Dene</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

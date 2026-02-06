<?php
/**
 * Cemil Çalışkan Stok Takip Sistemi
 * Giriş Sayfası
 */

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

// Cache önleme
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$error = '';

// Zaten giriş yapmışsa dashboard'a yönlendir
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Giriş işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Kullanıcı adı ve şifre gereklidir.';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM kullanicilar WHERE kullanici_adi = ? AND durum = 'aktif'");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['sifre'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['kullanici_adi'];
                $_SESSION['user_name'] = $user['ad_soyad'];
                $_SESSION['user_role'] = $user['rol'];
                $_SESSION['login_time'] = time();
                
                $stmt = $db->prepare("UPDATE kullanicilar SET son_giris = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                header('Location: index.php');
                exit;
            } else {
                $error = 'Kullanıcı adı veya şifre hatalı.';
            }
        } catch (PDOException $e) {
            $error = 'Veritabanı hatası. Lütfen tekrar deneyin.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş - <?= APP_NAME ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/umbrel-ui.css" rel="stylesheet">
    <style>
        /* Login Specific overrides */
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            padding: 40px;
            border-radius: var(--card-radius);
            position: relative;
            z-index: 1;
        }
        .login-logo {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, var(--primary), var(--success));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            margin: 0 auto 24px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="theme-auto">
    
    <div class="login-card glass">
        <div class="text-center mb-4">
            <div class="login-logo">
                <i class="bi bi-box-seam-fill"></i>
            </div>
            <h1 class="h3 fw-bold mb-1"><?= APP_NAME ?></h1>
            <p class="text-muted small">Belediye Envanter Yönetim Sistemi</p>
        </div>

        <?php if (isset($_SESSION['timeout_message'])): ?>
            <div class="alert alert-warning mb-4">
                <i class="bi bi-clock-history me-2"></i><?= htmlspecialchars($_SESSION['timeout_message']) ?>
            </div>
            <?php unset($_SESSION['timeout_message']); ?>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger mb-4">
                <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">Kullanıcı Adı</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-person text-muted"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" name="username" 
                           placeholder="Kullanıcı adınızı girin" 
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                           required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Şifre</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" class="form-control border-start-0 ps-0" name="password" id="password"
                           placeholder="Şifrenizi girin" required>
                    <button class="btn btn-outline-secondary border-start-0" type="button" onclick="togglePassword()">
                        <i class="bi bi-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fs-6">
                <i class="bi bi-box-arrow-in-right me-2"></i>Giriş Yap
            </button>
        </form>

        <div class="text-center mt-4 text-muted small">
            Güvenli bağlantı &middot; v<?= defined('APP_VERSION') ? APP_VERSION : '1.0' ?>
        </div>
        
        <!-- Theme Toggle Absolute Positioned -->
        <button id="themeToggle" class="btn btn-sm btn-link position-absolute top-0 end-0 m-3 text-muted">
             <i class="bi bi-circle-half fs-5"></i>
        </button>
    </div>

    <!-- Scripts -->
    <script src="assets/js/umbrel-ui.js"></script>
    <script>
        function togglePassword() {
            const password = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    </script>
</body>
</html>

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    <!-- Umbrel UI CSS -->
    <link href="assets/css/umbrel-ui.css" rel="stylesheet">
</head>
<body class="theme-auto">
    <div class="app">
        
        <!-- Main Content Area -->
        <div class="main">
            <!-- Glass Topbar -->
            <div class="topbar glass">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                         <i class="bi bi-box-seam-fill text-primary fs-4"></i>
                         <span class="topbar-title"><?= APP_NAME ?></span>
                    </div>
                </div>

                <div class="d-flex align-items-center ms-auto gap-3">
                    <span class="d-none d-md-inline small text-muted font-monospace">
                        <?= date('d M Y') ?>
                    </span>
                    
                    <!-- Session Timer -->
                    <div id="sessionTimer" class="small fw-bold px-2"></div>
                    
                    <!-- Theme Toggle -->
                    <button id="themeToggle" class="theme-toggle-btn" title="Temayı Değiştir">
                        <i class="bi bi-circle-half"></i>
                    </button>

                    <?php if (isAdmin()): ?>
                    <button type="button" id="balanceToggle" class="theme-toggle-btn" title="Bakiyeleri Göster/Gizle">
                        <i class="bi bi-eye" id="balanceToggleIcon"></i>
                    </button>
                    <?php endif; ?>

                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-link dropdown-toggle text-decoration-none d-flex align-items-center gap-2 p-0" type="button" data-bs-toggle="dropdown">
                            <div style="width:34px;height:34px;border-radius:12px;background:linear-gradient(135deg, var(--primary), var(--success));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.8rem;">
                                <?= mb_substr(getCurrentUserName(), 0, 1) ?>
                            </div>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="px-3 pt-2 pb-1"><span class="small fw-bold text-muted">HESAP</span></li>
                            <li><span class="dropdown-item-text small"><i class="bi bi-person me-2"></i><?= htmlspecialchars($_SESSION['username'] ?? '') ?></span></li>
                            <li><span class="dropdown-item-text small"><i class="bi bi-shield me-2"></i><?= isAdmin() ? 'Yönetici' : 'Personel' ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php if (isAdmin()): ?>
                            <li><a class="dropdown-item" href="ayarlar.php"><i class="bi bi-gear me-2"></i>Ayarlar</a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Çıkış Yap</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Page Content Container -->
            <div class="content container-fluid px-4">

<?php if (isset($_SESSION['permission_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
        <i class="bi bi-shield-exclamation me-2"></i><?= htmlspecialchars($_SESSION['permission_error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['permission_error']); ?>
<?php endif; ?>

<script>
// Session Timer & Logic
(function() {
    const timerDisplay = document.getElementById('sessionTimer');
    if (!timerDisplay) return;

    // PHP'den gelen süre (saniye cinsinden)
    // auth.php içinde tanımlanan $timeoutDuration değişkenini kullanıyoruz
    let remainingSeconds = <?= isset($timeoutDuration) ? $timeoutDuration : 600 ?>;
    
    // Style for pointer
    timerDisplay.style.cursor = 'pointer';
    timerDisplay.title = 'Süreyi uzatmak için tıklayın';

    function formatTime(sec) {
        if (sec < 0) sec = 0;
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s);
    }

    function updateDisplay() {
        // İkon değişimi: Süre azaldıkça ikon değişebilir veya sabit kalabilir
        // Normal: hourglass-split, Son 60s: hourglass-bottom
        const iconClass = remainingSeconds < 60 ? 'bi-hourglass-bottom' : 'bi-hourglass-split';
        const colorClass = remainingSeconds < 60 ? 'text-danger' : 'text-warning';
        
        timerDisplay.innerHTML = `<i class="bi ${iconClass} ${colorClass} me-1"></i>` + formatTime(remainingSeconds);
        
        // Text rengi güncelleme
        if (remainingSeconds < 60) {
            timerDisplay.classList.add('text-danger');
        } else {
            timerDisplay.classList.remove('text-danger');
        }
    }

    // Geri sayım
    const interval = setInterval(() => {
        remainingSeconds--;
        if (remainingSeconds <= 0) {
            // Süre doldu, sayfayı yenile (auth.php logout yapacak)
            clearInterval(interval);
            window.location.reload();
        }
        updateDisplay();
    }, 1000);

    // Tıklama ile süre uzatma
    timerDisplay.addEventListener('click', function() {
        // Loading durumu
        const oldContent = timerDisplay.innerHTML;
        timerDisplay.innerHTML = '<i class="bi bi-arrow-clockwise fa-spin text-primary"></i>';
        
        fetch('api/session_ping.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'ping' })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Sunucudan dönen yeni süreyi al (genellikle timeout süresi kadar)
                remainingSeconds = data.timeout;
                updateDisplay();
                
                // Görsel başarı efekti
                const originalColor = timerDisplay.style.color;
                timerDisplay.style.color = '#198754'; // Success green
                setTimeout(() => timerDisplay.style.color = originalColor, 500);
            } else {
                // Hata veya oturum bitmiş
                timerDisplay.innerHTML = oldContent;
                if (data.expired) window.location.reload();
            }
        })
        .catch(err => {
            console.error('Session update error:', err);
            timerDisplay.innerHTML = oldContent;
        });
    });

    // İlk gösterim
    updateDisplay();
})();

// Balance Hide Logic preserved
(function() {
    const toggleBtn = document.getElementById('balanceToggle');
    if (!toggleBtn) return;
    const icon = document.getElementById('balanceToggleIcon');
    const STORAGE_KEY = 'balanceHidden';
    
    function updateBalanceVisibility(hidden) {
        const statValues = document.querySelectorAll('.stat-card .value, .balance-value, td strong[class*="text-"]');
        statValues.forEach(el => {
            if (hidden) {
                if (!el.dataset.originalText) el.dataset.originalText = el.textContent;
                if (el.textContent.includes('₺') || el.classList.contains('balance-value') || el.parentElement.tagName === 'TD') {
                    el.textContent = '********';
                }
            } else {
                if (el.dataset.originalText) el.textContent = el.dataset.originalText;
            }
        });
        icon.className = hidden ? 'bi bi-eye-slash' : 'bi bi-eye';
    }
    
    const isHidden = localStorage.getItem(STORAGE_KEY) === 'true';
    if (isHidden) setTimeout(() => updateBalanceVisibility(true), 100);
    
    toggleBtn.addEventListener('click', function() {
        const currentlyHidden = localStorage.getItem(STORAGE_KEY) === 'true';
        localStorage.setItem(STORAGE_KEY, !currentlyHidden);
        updateBalanceVisibility(!currentlyHidden);
    });
})();
</script>

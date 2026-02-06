<?php
/**
 * Cemil Çalışkan Stok Takip Sistemi
 * Ayarlar Sayfası
 */

require_once 'includes/header.php';

// Sadece admin erişebilir
checkPageAccess('ayarlar');

$db = getDB();
$message = '';
$messageType = '';

// Ayarları çek
try {
    $stmt = $db->query("SELECT anahtar, deger FROM ayarlar");
    $rows = $stmt->fetchAll();
    $ayarlar = [];
    foreach ($rows as $row) {
        $ayarlar[$row['anahtar']] = $row['deger'];
    }
} catch (PDOException $e) {
    $ayarlar = [];
}

// Form işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'save_settings') {
            $settings = [
                'firma_adi' => sanitize($_POST['firma_adi']),
                'firma_adres' => sanitize($_POST['firma_adres']),
                'firma_telefon' => sanitize($_POST['firma_telefon']),
                'firma_eposta' => sanitize($_POST['firma_eposta']),
                'kdv_orani' => intval($_POST['kdv_orani']),
                'kritik_stok_varsayilan' => intval($_POST['kritik_stok_varsayilan']),
                'oturum_suresi' => intval($_POST['oturum_suresi'])
            ];
            
            foreach ($settings as $key => $value) {
                $stmt = $db->prepare("INSERT INTO ayarlar (anahtar, deger) VALUES (?, ?) ON DUPLICATE KEY UPDATE deger = ?");
                $stmt->execute([$key, $value, $value]);
            }
            
            $message = 'Ayarlar başarıyla kaydedildi.';
            $messageType = 'success';
            
            // Ayarları yeniden çek
            $stmt = $db->query("SELECT anahtar, deger FROM ayarlar");
            $rows = $stmt->fetchAll();
            $ayarlar = [];
            foreach ($rows as $row) {
                $ayarlar[$row['anahtar']] = $row['deger'];
            }
            
        } elseif ($action === 'change_password') {
            $currentPassword = $_POST['current_password'];
            $newPassword = $_POST['new_password'];
            $confirmPassword = $_POST['confirm_password'];
            
            if ($newPassword !== $confirmPassword) {
                throw new Exception('Yeni şifreler eşleşmiyor.');
            }
            
            if (strlen($newPassword) < 6) {
                throw new Exception('Şifre en az 6 karakter olmalıdır.');
            }
            
            // Mevcut şifreyi kontrol et
            $stmt = $db->prepare("SELECT sifre FROM kullanicilar WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($currentPassword, $user['sifre'])) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE kullanicilar SET sifre = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $_SESSION['user_id']]);
                
                $message = 'Şifre başarıyla değiştirildi.';
                $messageType = 'success';
            } else {
                throw new Exception('Mevcut şifre yanlış.');
            }
            
        } elseif ($action === 'add_user' || $action === 'edit_user') {
            $username = sanitize($_POST['username']);
            $fullName = sanitize($_POST['full_name']);
            $role = sanitize($_POST['role']);
            $password = $_POST['password'] ?? '';
            
            // Kullanıcı adı kontrolü
            $checkSql = "SELECT id FROM kullanicilar WHERE kullanici_adi = ?";
            $checkParams = [$username];
            
            if ($action === 'edit_user') {
                $userId = intval($_POST['user_id']);
                $checkSql .= " AND id != ?";
                $checkParams[] = $userId;
            }
            
            $stmt = $db->prepare($checkSql);
            $stmt->execute($checkParams);
            if ($stmt->rowCount() > 0) {
                throw new Exception('Bu kullanıcı adı zaten kullanılıyor.');
            }
            
            if ($action === 'add_user') {
                if (empty($password)) {
                    throw new Exception('Şifre gereklidir.');
                }
                
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO kullanicilar (kullanici_adi, ad_soyad, sifre, rol, durum) VALUES (?, ?, ?, ?, 'aktif')");
                $stmt->execute([$username, $fullName, $hashedPassword, $role]);
                $message = 'Kullanıcı başarıyla eklendi.';
                
            } else {
                $sql = "UPDATE kullanicilar SET kullanici_adi = ?, ad_soyad = ?, rol = ?";
                $params = [$username, $fullName, $role];
                
                if (!empty($password)) {
                    $sql .= ", sifre = ?";
                    $params[] = password_hash($password, PASSWORD_DEFAULT);
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $userId;
                
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $message = 'Kullanıcı başarıyla güncellendi.';
            }
            $messageType = 'success';
            
        } elseif ($action === 'delete_user') {
            $userId = intval($_POST['user_id']);
            if ($userId == $_SESSION['user_id']) { throw new Exception('Kendinizi silemezsiniz.'); }
            $stmt = $db->prepare("DELETE FROM kullanicilar WHERE id = ?");
            $stmt->execute([$userId]);
            $message = 'Kullanıcı başarıyla silindi.';
            $messageType = 'success';
            
        } elseif ($action === 'toggle_user_status') {
            $userId = intval($_POST['user_id']);
            if ($userId == $_SESSION['user_id']) { throw new Exception('Kendi durumunuzu değiştiremezsiniz.'); }
            
            // Mevcut durumu al ve tersine çevir
            $stmt = $db->prepare("SELECT durum FROM kullanicilar WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            $newStatus = ($user['durum'] === 'aktif') ? 'pasif' : 'aktif';
            $stmt = $db->prepare("UPDATE kullanicilar SET durum = ? WHERE id = ?");
            $stmt->execute([$newStatus, $userId]);
            
            $message = 'Kullanıcı durumu ' . ($newStatus === 'aktif' ? 'aktif' : 'pasif') . ' olarak güncellendi.';
            $messageType = 'success';
            
        } elseif ($action === 'backup') {
            // phpMyAdmin formatında veritabanı yedeği
            $tables = ['kategoriler', 'urunler', 'musteriler', 'islemler', 'odemeler', 'stok_hareketleri', 'ayarlar', 'kullanicilar'];
            
            // Header
            $backup = "-- phpMyAdmin SQL Dump\n";
            $backup .= "-- Cemil Çalışkan Stok Takip Sistemi Yedeği\n";
            $backup .= "-- Tarih: " . date('d M Y, H:i:s') . "\n";
            $backup .= "-- Sunucu sürümü: MariaDB\n";
            $backup .= "-- PHP Sürümü: " . phpversion() . "\n\n";
            $backup .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
            $backup .= "START TRANSACTION;\n";
            $backup .= "SET time_zone = \"+00:00\";\n\n";
            $backup .= "/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;\n";
            $backup .= "/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;\n";
            $backup .= "/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;\n";
            $backup .= "/*!40101 SET NAMES utf8mb4 */;\n\n";
            $backup .= "--\n-- Veritabanı: `" . DB_NAME . "`\n--\n\n";
            
            foreach ($tables as $table) {
                // Tablo yapısını al
                try {
                    $stmt = $db->query("SHOW CREATE TABLE `$table`");
                    $createTable = $stmt->fetch();
                    
                    $backup .= "-- --------------------------------------------------------\n\n";
                    $backup .= "--\n-- Tablo için tablo yapısı `$table`\n--\n\n";
                    $backup .= "DROP TABLE IF EXISTS `$table`;\n";
                    $backup .= $createTable['Create Table'] . ";\n\n";
                    
                    // Tablo verilerini al
                    $stmt = $db->query("SELECT * FROM `$table`");
                    $rows = $stmt->fetchAll();
                    
                    if (!empty($rows)) {
                        $backup .= "--\n-- Tablo döküm verisi `$table`\n--\n\n";
                        foreach ($rows as $row) {
                            $columns = '`' . implode('`, `', array_keys($row)) . '`';
                            $values = implode(', ', array_map(function($v) use ($db) {
                                return $v === null ? 'NULL' : $db->quote($v);
                            }, array_values($row)));
                            $backup .= "INSERT INTO `$table` ($columns) VALUES ($values);\n";
                        }
                        $backup .= "\n";
                    }
                } catch (PDOException $e) {
                    // Tablo yoksa atla
                    continue;
                }
            }
            
            // Footer
            $backup .= "COMMIT;\n\n";
            $backup .= "/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;\n";
            $backup .= "/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;\n";
            $backup .= "/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;\n";
            
            // Dosyayı indir
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="stok_takip_' . date('Y-m-d_H-i-s') . '.sql"');
            header('Pragma: no-cache');
            header('Expires: 0');
            echo $backup;
            exit;
        }
    } catch (Exception $e) {
        $message = 'Hata: ' . $e->getMessage();
        $messageType = 'danger';
    }
}
?>

<!-- Page Title -->
<div class="page-title d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <h1>Ayarlar</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Ayarlar</li>
            </ol>
        </nav>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Firma Bilgileri -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-building me-2"></i>Firma Bilgileri</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="save_settings">
                    <div class="mb-3">
                        <label class="form-label">Firma Adı</label>
                        <input type="text" class="form-control" name="firma_adi" value="<?= htmlspecialchars($ayarlar['firma_adi'] ?? 'Cemil Çalışkan') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Adres</label>
                        <textarea class="form-control" name="firma_adres" rows="2"><?= htmlspecialchars($ayarlar['firma_adres'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefon</label>
                        <input type="tel" class="form-control" name="firma_telefon" value="<?= htmlspecialchars($ayarlar['firma_telefon'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">E-posta</label>
                        <input type="email" class="form-control" name="firma_eposta" value="<?= htmlspecialchars($ayarlar['firma_eposta'] ?? '') ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Varsayılan KDV Oranı (%)</label>
                            <select class="form-select" name="kdv_orani">
                                <option value="0" <?= ($ayarlar['kdv_orani'] ?? '18') == '0' ? 'selected' : '' ?>>%0</option>
                                <option value="1" <?= ($ayarlar['kdv_orani'] ?? '18') == '1' ? 'selected' : '' ?>>%1</option>
                                <option value="8" <?= ($ayarlar['kdv_orani'] ?? '18') == '8' ? 'selected' : '' ?>>%8</option>
                                <option value="10" <?= ($ayarlar['kdv_orani'] ?? '18') == '10' ? 'selected' : '' ?>>%10</option>
                                <option value="18" <?= ($ayarlar['kdv_orani'] ?? '18') == '18' ? 'selected' : '' ?>>%18</option>
                                <option value="20" <?= ($ayarlar['kdv_orani'] ?? '18') == '20' ? 'selected' : '' ?>>%20</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Varsayılan Kritik Stok</label>
                            <input type="number" class="form-control" name="kritik_stok_varsayilan" value="<?= $ayarlar['kritik_stok_varsayilan'] ?? '10' ?>" min="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Oturum Süresi (Saniye)</label>
                        <input type="number" class="form-control" name="oturum_suresi" value="<?= htmlspecialchars($ayarlar['oturum_suresi'] ?? '600') ?>" min="60">
                        <div class="form-text">600 = 10 dakika. En az 60 saniye.</div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Kaydet
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Şifre Değiştir & Yedekleme -->
    <div class="col-lg-6 mb-4">
        <!-- Şifre Değiştir -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Şifre Değiştir</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label class="form-label">Mevcut Şifre</label>
                        <input type="password" class="form-control" name="current_password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Yeni Şifre</label>
                        <input type="password" class="form-control" name="new_password" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Yeni Şifre (Tekrar)</label>
                        <input type="password" class="form-control" name="confirm_password" required minlength="6">
                    </div>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key me-2"></i>Şifreyi Değiştir
                    </button>
                </form>
            </div>
        </div>

        <!-- Yedekleme -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-cloud-download me-2"></i>Yedekleme</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Veritabanı yedeğini SQL formatında indirin.</p>
                <form method="POST">
                    <input type="hidden" name="action" value="backup">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-download me-2"></i>Yedeği İndir
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Kullanıcı Yönetimi -->
<?php
$stmt = $db->query("SELECT * FROM kullanicilar ORDER BY ad_soyad ASC");
$users = $stmt->fetchAll();
$totalUsers = count($users);
$activeUsers = count(array_filter($users, fn($u) => $u['durum'] === 'aktif'));
$adminUsers = count(array_filter($users, fn($u) => $u['rol'] === 'admin'));
?>


<!-- Kullanıcı Yönetimi -->
<?php
$stmt = $db->query("SELECT * FROM kullanicilar ORDER BY ad_soyad ASC");
$users = $stmt->fetchAll();
?>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-dark"><i class="bi bi-people me-2"></i>Kullanıcı Yönetimi</h5>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="bi bi-person-plus me-1"></i>Yeni Kullanıcı
                </button>
            </div>
            <div class="card-body p-0">
                <!-- Kullanıcı Listesi -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 text-muted small text-uppercase fw-bold" style="width: 60px;">#</th>
                                <th class="text-muted small text-uppercase fw-bold">Kullanıcı</th>
                                <th class="text-muted small text-uppercase fw-bold">Rol & Erişim</th>
                                <th class="text-muted small text-uppercase fw-bold">Son Aktivite</th>
                                <th class="text-end pe-4 text-muted small text-uppercase fw-bold">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody class="border-top-0">
                            <?php foreach ($users as $user): ?>
                                <?php 
                                    $initials = mb_substr($user['ad_soyad'], 0, 1);
                                    $bgClass = $user['rol'] === 'admin' ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary';
                                    $opacityClass = $user['durum'] !== 'aktif' ? 'opacity-50' : '';
                                ?>
                                <tr class="<?= $opacityClass ?>">
                                    <td class="ps-4">
                                        <div class="avatar rounded-circle d-flex align-items-center justify-content-center fw-bold <?= $bgClass ?>" style="width: 36px; height: 36px;">
                                            <?= $initials ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($user['ad_soyad']) ?></div>
                                        <div class="small text-muted">@<?= htmlspecialchars($user['kullanici_adi']) ?></div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($user['rol'] === 'admin'): ?>
                                                <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle">
                                                    Admin
                                                </span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill bg-info-subtle text-info border border-info-subtle">
                                                    Personel
                                                </span>
                                            <?php endif; ?>

                                            <?php if ($user['durum'] === 'aktif'): ?>
                                                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">
                                                    Aktif
                                                </span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle">
                                                    Pasif
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($user['son_giris']): ?>
                                            <div class="d-flex align-items-center text-muted small">
                                                <i class="bi bi-clock me-1"></i>
                                                <?= date('d.m.Y H:i', strtotime($user['son_giris'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small fst-italic">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-link text-decoration-none text-secondary p-0 me-3" onclick="editUser(<?= htmlspecialchars(json_encode($user)) ?>)" title="Düzenle">
                                                <i class="bi bi-pencil-square fs-6"></i>
                                            </button>
                                            
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 me-3 <?= $user['durum'] === 'aktif' ? 'text-warning' : 'text-success' ?>" onclick="toggleUserStatus(<?= $user['id'] ?>, '<?= $user['durum'] ?>')" title="<?= $user['durum'] === 'aktif' ? 'Erişimi Durdur' : 'Erişimi Aç' ?>">
                                                    <i class="bi bi-<?= $user['durum'] === 'aktif' ? 'pause-circle' : 'play-circle' ?> fs-6"></i>
                                                </button>
                                                
                                                <button type="button" class="btn btn-sm btn-link text-decoration-none text-danger p-0" onclick="deleteUser(<?= $user['id'] ?>, '<?= htmlspecialchars($user['ad_soyad']) ?>')" title="Sil">
                                                    <i class="bi bi-trash fs-6"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Kullanıcı Ekleme/Düzenleme Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-secondary" id="userModalTitle">
                    Yeni Kullanıcı
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="userForm">
                <div class="modal-body pt-4">
                    <input type="hidden" name="action" id="userFormAction" value="add_user">
                    <input type="hidden" name="user_id" id="userId">
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small text-uppercase text-muted fw-bold">Ad Soyad</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                                <input type="text" class="form-control border-start-0 ps-0" name="full_name" id="userFullName" required placeholder="Ad Soyad">
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label small text-uppercase text-muted fw-bold">Kullanıcı Adı</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-at text-muted"></i></span>
                                <input type="text" class="form-control border-start-0 ps-0" name="username" id="userUsername" required placeholder="kullanici.adi">
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-uppercase text-muted fw-bold">Yetki Rolü</label>
                            <div class="d-flex gap-2">
                                <input type="radio" class="btn-check" name="role" id="rolePersonel" value="personel" checked>
                                <label class="btn btn-outline-secondary w-50" for="rolePersonel">Personel</label>

                                <input type="radio" class="btn-check" name="role" id="roleAdmin" value="admin">
                                <label class="btn btn-outline-danger w-50" for="roleAdmin">Yönetici (Admin)</label>
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label small text-uppercase text-muted fw-bold" id="passwordLabel">Şifre</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-key text-muted"></i></span>
                                <input type="password" class="form-control border-start-0 ps-0" name="password" id="userPassword" minlength="6" placeholder="******">
                                <button class="btn btn-outline-secondary border-start-0" type="button" onclick="togglePasswordVisibility()">
                                    <i class="bi bi-eye" id="togglePasswordIcon"></i>
                                </button>
                            </div>
                            <div class="form-text small" id="passwordHint">En az 6 karakter.</div>
                            <div class="progress mt-2" style="height: 4px;">
                                <div class="progress-bar" id="passwordStrength" role="progressbar" style="width: 0%"></div>
                            </div>
                            <small class="text-muted" id="passwordStrengthText"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0 pb-4 pe-4">
                    <button type="button" class="btn btn-light text-muted" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-dark px-4" id="userSubmitBtn">Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Silme Onay Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-body text-center p-4">
                <div class="avatar bg-danger-subtle text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <i class="bi bi-trash fs-3"></i>
                </div>
                <h5 class="fw-bold mb-2">Emin misiniz?</h5>
                <p class="text-muted small mb-4">
                    <strong id="deleteUserName" class="text-dark"></strong> kullanıcısı silinecek. Bu işlem geri alınamaz.
                </p>
                <form method="POST">
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" id="deleteUserId">
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-danger">Evet, Sil</button>
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Vazgeç</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Durum Değiştirme Onay Modal -->
<div class="modal fade" id="toggleStatusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
             <div class="modal-body text-center p-4">
                <div id="statusIconContainer" class="avatar rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <i class="bi" id="toggleStatusIcon" style="font-size: 1.5rem;"></i>
                </div>
                <h5 class="fw-bold mb-2" id="toggleStatusTitle">Durum Değiştir</h5>
                <p class="text-muted small mb-4" id="toggleStatusMessage"></p>
                
                <form method="POST">
                    <input type="hidden" name="action" value="toggle_user_status">
                    <input type="hidden" name="user_id" id="toggleUserId">
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn" id="toggleStatusBtn">Onayla</button>
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Vazgeç</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Şifre görünürlüğünü değiştir
function togglePasswordVisibility() {
    const passwordInput = document.getElementById('userPassword');
    const icon = document.getElementById('togglePasswordIcon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}

// Şifre güç kontrolü
document.getElementById('userPassword').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('passwordStrength');
    const strengthText = document.getElementById('passwordStrengthText');
    
    let strength = 0;
    let text = '';
    let color = '';
    
    if (password.length >= 6) strength += 25;
    if (password.length >= 8) strength += 15;
    if (/[a-z]/.test(password)) strength += 15;
    if (/[A-Z]/.test(password)) strength += 15;
    if (/[0-9]/.test(password)) strength += 15;
    if (/[^a-zA-Z0-9]/.test(password)) strength += 15;
    
    if (password.length === 0) {
        text = '';
        color = '';
    } else if (strength < 30) {
        text = 'Çok Zayıf';
        color = 'bg-danger';
    } else if (strength < 50) {
        text = 'Zayıf';
        color = 'bg-warning';
    } else if (strength < 70) {
        text = 'Orta';
        color = 'bg-info';
    } else if (strength < 90) {
        text = 'Güçlü';
        color = 'bg-primary';
    } else {
        text = 'Çok Güçlü';
        color = 'bg-success';
    }
    
    strengthBar.style.width = strength + '%';
    strengthBar.className = 'progress-bar ' + color;
    strengthText.textContent = text;
});

// Kullanıcı düzenleme
function editUser(user) {
    document.getElementById('userModalTitle').innerText = 'Kullanıcı Düzenle';
    document.getElementById('userFormAction').value = 'edit_user';
    document.getElementById('userId').value = user.id;
    document.getElementById('userFullName').value = user.ad_soyad;
    document.getElementById('userUsername').value = user.kullanici_adi;
    
    // Rol seçimi
    if (user.rol === 'admin') {
        document.getElementById('roleAdmin').checked = true;
    } else {
        document.getElementById('rolePersonel').checked = true;
    }
    
    // Şifre alanı opsiyonel olur
    const passInput = document.getElementById('userPassword');
    passInput.required = false;
    passInput.value = '';
    passInput.placeholder = 'Değiştirmek için yeni şifre girin';
    document.getElementById('passwordLabel').innerText = 'Yeni Şifre (İsteğe Bağlı)';
    document.getElementById('passwordHint').innerText = 'Boş bırakılırsa şifre değişmez.';
    
    // Şifre güç göstergesini sıfırla
    document.getElementById('passwordStrength').style.width = '0%';
    document.getElementById('passwordStrengthText').textContent = '';
    
    document.getElementById('userSubmitBtn').innerText = 'Güncelle';
    
    new bootstrap.Modal(document.getElementById('addUserModal')).show();
}

// Modal kapandığında formu sıfırla
document.getElementById('addUserModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('userModalTitle').innerText = 'Yeni Kullanıcı';
    document.getElementById('userFormAction').value = 'add_user';
    document.getElementById('userId').value = '';
    document.getElementById('userForm').reset();
    
    const passInput = document.getElementById('userPassword');
    passInput.required = true;
    passInput.placeholder = '******';
    document.getElementById('passwordLabel').innerText = 'Şifre';
    document.getElementById('passwordHint').innerText = 'En az 6 karakter.';
    document.getElementById('userSubmitBtn').innerText = 'Kaydet';
    
    // Şifre güç göstergesini sıfırla
    document.getElementById('passwordStrength').style.width = '0%';
    document.getElementById('passwordStrengthText').textContent = '';
    
    // Şifre görünürlüğünü sıfırla
    passInput.type = 'password';
    document.getElementById('togglePasswordIcon').classList.remove('bi-eye-slash');
    document.getElementById('togglePasswordIcon').classList.add('bi-eye');
});

// Kullanıcı silme
function deleteUser(id, name) {
    document.getElementById('deleteUserId').value = id;
    document.getElementById('deleteUserName').textContent = name;
    new bootstrap.Modal(document.getElementById('deleteUserModal')).show();
}

// Kullanıcı durumu değiştirme
function toggleUserStatus(id, currentStatus) {
    const iconContainer = document.getElementById('statusIconContainer');
    const icon = document.getElementById('toggleStatusIcon');
    const title = document.getElementById('toggleStatusTitle');
    const message = document.getElementById('toggleStatusMessage');
    const btn = document.getElementById('toggleStatusBtn');
    
    document.getElementById('toggleUserId').value = id;
    
    if (currentStatus === 'aktif') {
        // Pasif yapma modali
        iconContainer.className = 'avatar rounded-circle d-inline-flex align-items-center justify-content-center mb-3 bg-warning-subtle text-warning';
        icon.className = 'bi bi-pause-circle';
        title.innerText = 'Erişimi Durdur?';
        message.innerHTML = 'Bu kullanıcı <strong>pasif</strong> yapılacak ve sisteme giriş yapamayacak.';
        
        btn.className = 'btn btn-warning px-4';
        btn.innerText = 'Pasif Yap';
    } else {
        // Aktif yapma modali
        iconContainer.className = 'avatar rounded-circle d-inline-flex align-items-center justify-content-center mb-3 bg-success-subtle text-success';
        icon.className = 'bi bi-play-circle';
        title.innerText = 'Erişimi Aç?';
        message.innerHTML = 'Bu kullanıcı <strong>aktif</strong> yapılacak ve sisteme tekrar giriş yapabilecek.';
        
        btn.className = 'btn btn-success px-4';
        btn.innerText = 'Aktif Yap';
    }
    
    new bootstrap.Modal(document.getElementById('toggleStatusModal')).show();
}
</script>

<!-- Sistem Bilgileri -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Sistem Bilgileri</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <strong>Uygulama Sürümü:</strong>
                        <p class="text-muted mb-0"><?= APP_VERSION ?></p>
                    </div>
                    <div class="col-md-3">
                        <strong>PHP Sürümü:</strong>
                        <p class="text-muted mb-0"><?= phpversion() ?></p>
                    </div>
                    <div class="col-md-3">
                        <strong>Sunucu:</strong>
                        <p class="text-muted mb-0"><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Bilinmiyor' ?></p>
                    </div>
                    <div class="col-md-3">
                        <strong>Zaman Dilimi:</strong>
                        <p class="text-muted mb-0"><?= date_default_timezone_get() ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

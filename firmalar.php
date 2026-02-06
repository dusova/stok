<?php
/**
 * Cemil Çalışkan Stok Takip Sistemi
 * Firma (Tedarikçi) Yönetimi
 */

require_once 'includes/header.php';

// Sadece admin erişimi
if (!requirePermission('manage_products')) {
    header('Location: index.php');
    exit;
}

$db = getDB();
$message = '';
$messageType = '';

// Form İşlemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        // Firma Ekleme
        if ($action === 'add_firma') {
            $stmt = $db->prepare("
                INSERT INTO firmalar (firma_adi, yetkili_adi, telefon, eposta, adres, vergi_no, iban, baslangic_bakiye, mevcut_bakiye, not_aciklama)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $baslangicBakiye = floatval($_POST['baslangic_bakiye'] ?? 0);
            $stmt->execute([
                sanitize($_POST['firma_adi']),
                sanitize($_POST['yetkili_adi'] ?? ''),
                sanitize($_POST['telefon'] ?? ''),
                sanitize($_POST['eposta'] ?? ''),
                sanitize($_POST['adres'] ?? ''),
                sanitize($_POST['vergi_no'] ?? ''),
                sanitize($_POST['iban'] ?? ''),
                $baslangicBakiye,
                $baslangicBakiye,
                sanitize($_POST['not_aciklama'] ?? '')
            ]);
            $message = 'Firma başarıyla eklendi.';
            $messageType = 'success';
        }
        
        // Firma Düzenleme
        elseif ($action === 'edit_firma') {
            $stmt = $db->prepare("
                UPDATE firmalar SET 
                    firma_adi = ?, yetkili_adi = ?, telefon = ?, eposta = ?, 
                    adres = ?, vergi_no = ?, iban = ?, not_aciklama = ?
                WHERE id = ?
            ");
            $stmt->execute([
                sanitize($_POST['firma_adi']),
                sanitize($_POST['yetkili_adi'] ?? ''),
                sanitize($_POST['telefon'] ?? ''),
                sanitize($_POST['eposta'] ?? ''),
                sanitize($_POST['adres'] ?? ''),
                sanitize($_POST['vergi_no'] ?? ''),
                sanitize($_POST['iban'] ?? ''),
                sanitize($_POST['not_aciklama'] ?? ''),
                intval($_POST['id'])
            ]);
            $message = 'Firma başarıyla güncellendi.';
            $messageType = 'success';
        }
        
        // Firma Silme (soft delete)
        elseif ($action === 'delete_firma') {
            $stmt = $db->prepare("UPDATE firmalar SET durum = 'pasif' WHERE id = ?");
            $stmt->execute([intval($_POST['id'])]);
            $message = 'Firma başarıyla silindi.';
            $messageType = 'success';
        }
        
        // Ödeme Ekleme
        elseif ($action === 'add_odeme') {
            $firmaId = intval($_POST['firma_id']);
            $tutar = floatval($_POST['tutar']);
            $vadeTarihi = $_POST['vade_tarihi'];
            $odemeTarihi = !empty($_POST['odeme_tarihi']) ? $_POST['odeme_tarihi'] : null;
            $durum = $odemeTarihi ? 'odendi' : 'beklemede';
            
            // Bugünün tarihinden önce ise gecikti
            if ($durum === 'beklemede' && strtotime($vadeTarihi) < strtotime('today')) {
                $durum = 'gecikti';
            }
            
            $stmt = $db->prepare("
                INSERT INTO firma_odemeler (firma_id, tutar, vade_tarihi, odeme_tarihi, odeme_sekli, durum, aciklama)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $firmaId,
                $tutar,
                $vadeTarihi,
                $odemeTarihi,
                sanitize($_POST['odeme_sekli'] ?? 'nakit'),
                $durum,
                sanitize($_POST['aciklama'] ?? '')
            ]);
            
            // Eğer ödendi ise bakiyeyi güncelle
            if ($durum === 'odendi') {
                $stmt = $db->prepare("UPDATE firmalar SET mevcut_bakiye = mevcut_bakiye - ? WHERE id = ?");
                $stmt->execute([$tutar, $firmaId]);
            }
            
            $message = 'Ödeme başarıyla eklendi.';
            $messageType = 'success';
        }
        
        // Ödeme durumu güncelleme
        elseif ($action === 'odeme_yap') {
            $odemeId = intval($_POST['odeme_id']);
            $stmt = $db->prepare("SELECT * FROM firma_odemeler WHERE id = ?");
            $stmt->execute([$odemeId]);
            $odeme = $stmt->fetch();
            
            if ($odeme && $odeme['durum'] !== 'odendi') {
                $stmt = $db->prepare("UPDATE firma_odemeler SET durum = 'odendi', odeme_tarihi = NOW() WHERE id = ?");
                $stmt->execute([$odemeId]);
                
                $stmt = $db->prepare("UPDATE firmalar SET mevcut_bakiye = mevcut_bakiye - ? WHERE id = ?");
                $stmt->execute([$odeme['tutar'], $odeme['firma_id']]);
                
                $message = 'Ödeme yapıldı olarak işaretlendi.';
                $messageType = 'success';
            }
        }
        
        // Fatura Yükleme
        elseif ($action === 'add_fatura') {
            $firmaId = intval($_POST['firma_id']);
            
            if (isset($_FILES['fatura_dosya']) && $_FILES['fatura_dosya']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $_FILES['fatura_dosya']['tmp_name']);
                finfo_close($finfo);
                
                if (in_array($mimeType, $allowedTypes) && $_FILES['fatura_dosya']['size'] <= 10 * 1024 * 1024) {
                    $ext = pathinfo($_FILES['fatura_dosya']['name'], PATHINFO_EXTENSION);
                    $dosyaAdi = 'fatura_' . $firmaId . '_' . uniqid() . '.' . strtolower($ext);
                    move_uploaded_file($_FILES['fatura_dosya']['tmp_name'], 'uploads/invoices/' . $dosyaAdi);
                    
                    $stmt = $db->prepare("
                        INSERT INTO firma_faturalar (firma_id, fatura_no, fatura_tarihi, tutar, dosya_yolu, dosya_tipi, aciklama)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $firmaId,
                        sanitize($_POST['fatura_no'] ?? ''),
                        $_POST['fatura_tarihi'] ?: null,
                        floatval($_POST['tutar'] ?? 0),
                        $dosyaAdi,
                        $mimeType,
                        sanitize($_POST['aciklama'] ?? '')
                    ]);
                    
                    $message = 'Fatura başarıyla yüklendi.';
                    $messageType = 'success';
                } else {
                    $message = 'Geçersiz dosya türü veya boyutu çok büyük.';
                    $messageType = 'danger';
                }
            } else {
                $message = 'Lütfen bir dosya seçin.';
                $messageType = 'danger';
            }
        }
        
        // Fatura Silme
        elseif ($action === 'delete_fatura') {
            $faturaId = intval($_POST['fatura_id']);
            $stmt = $db->prepare("SELECT dosya_yolu FROM firma_faturalar WHERE id = ?");
            $stmt->execute([$faturaId]);
            $fatura = $stmt->fetch();
            
            if ($fatura) {
                if (file_exists('uploads/invoices/' . $fatura['dosya_yolu'])) {
                    unlink('uploads/invoices/' . $fatura['dosya_yolu']);
                }
                $stmt = $db->prepare("DELETE FROM firma_faturalar WHERE id = ?");
                $stmt->execute([$faturaId]);
                $message = 'Fatura silindi.';
                $messageType = 'success';
            }
        }
        
    } catch (PDOException $e) {
        $message = 'Hata: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Firmaları al
try {
    $stmt = $db->query("SELECT * FROM firmalar WHERE durum = 'aktif' ORDER BY firma_adi");
    $firmalar = $stmt->fetchAll();
} catch (PDOException $e) {
    $firmalar = [];
}

// Vadesi yaklaşan/geçen ödemeleri al
try {
    $stmt = $db->query("
        SELECT o.*, f.firma_adi 
        FROM firma_odemeler o 
        INNER JOIN firmalar f ON o.firma_id = f.id 
        WHERE o.durum IN ('beklemede', 'gecikti') 
        ORDER BY o.vade_tarihi ASC 
        LIMIT 10
    ");
    $yaklasamOdemeler = $stmt->fetchAll();
    
    // Gecikmiş ödemeleri güncelle
    $db->query("UPDATE firma_odemeler SET durum = 'gecikti' WHERE durum = 'beklemede' AND vade_tarihi < CURDATE()");
} catch (PDOException $e) {
    $yaklasamOdemeler = [];
}
?>

<style>
    .firma-card{transition:all .18s;border-left:4px solid #6C5CE7;border-radius:20px !important}
    .firma-card:hover{box-shadow:0 4px 20px rgba(108,92,231,.08);transform:translateY(-2px)}
    .bakiye-badge{font-size:.88rem;padding:5px 14px;border-radius:9999px;font-weight:700}
    .badge-vade-gecikti{background:#E17055 !important;animation:pulse 2s infinite}
    @keyframes pulse{0%,100%{opacity:1}50%{opacity:.7}}
    .badge-vade-yakin{background:#FDCB6E !important;color:#2D3436 !important}
    .fatura-preview{max-width:100%;max-height:400px}
</style>

<!-- Page Title -->
<div class="page-title d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <h1><i class="bi bi-building me-2"></i>Firmalar (Tedarikçiler)</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Firmalar</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFirmaModal">
            <i class="bi bi-plus-circle me-2"></i>Yeni Firma
        </button>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Yaklaşan Ödemeler Uyarısı -->
<?php if (!empty($yaklasamOdemeler)): ?>
<div class="card mb-4 border-warning">
    <div class="card-header bg-warning text-dark">
        <i class="bi bi-exclamation-triangle me-2"></i><strong>Yaklaşan ve Gecikmiş Ödemeler</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Firma</th>
                        <th>Tutar</th>
                        <th>Vade</th>
                        <th>Durum</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($yaklasamOdemeler as $odeme): ?>
                    <tr>
                        <td><?= htmlspecialchars($odeme['firma_adi']) ?></td>
                        <td><strong><?= formatMoney($odeme['tutar']) ?></strong></td>
                        <td><?= date('d.m.Y', strtotime($odeme['vade_tarihi'])) ?></td>
                        <td>
                            <?php if ($odeme['durum'] === 'gecikti'): ?>
                                <span class="badge bg-danger">Gecikti</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Bekliyor</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="odeme_yap">
                                <input type="hidden" name="odeme_id" value="<?= $odeme['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-success" 
                                        onclick="return confirm('Bu ödeme yapıldı olarak işaretlensin mi?')">
                                    <i class="bi bi-check"></i> Öde
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Firmalar Listesi -->
<div class="row">
    <?php foreach ($firmalar as $firma): 
        // Firma ödemelerini al
        $stmt = $db->prepare("SELECT * FROM firma_odemeler WHERE firma_id = ? ORDER BY vade_tarihi DESC LIMIT 5");
        $stmt->execute([$firma['id']]);
        $firmaOdemeler = $stmt->fetchAll();
        
        // Firma faturalarını al
        $stmt = $db->prepare("SELECT * FROM firma_faturalar WHERE firma_id = ? ORDER BY olusturma_tarihi DESC LIMIT 5");
        $stmt->execute([$firma['id']]);
        $firmaFaturalar = $stmt->fetchAll();
    ?>
    <div class="col-12 mb-4">
        <div class="card firma-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0"><?= htmlspecialchars($firma['firma_adi']) ?></h5>
                    <?php if ($firma['yetkili_adi']): ?>
                        <small class="text-muted"><?= htmlspecialchars($firma['yetkili_adi']) ?></small>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="bakiye-badge badge <?= $firma['mevcut_bakiye'] > 0 ? 'bg-danger' : 'bg-success' ?>">
                        Bakiye: <?= formatMoney($firma['mevcut_bakiye']) ?>
                    </span>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                onclick="editFirma(<?= htmlspecialchars(json_encode($firma)) ?>)">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success" 
                                onclick="addOdeme(<?= $firma['id'] ?>, '<?= htmlspecialchars($firma['firma_adi']) ?>')">
                            <i class="bi bi-cash"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-info" 
                                onclick="addFatura(<?= $firma['id'] ?>, '<?= htmlspecialchars($firma['firma_adi']) ?>')">
                            <i class="bi bi-file-earmark-pdf"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="delete_firma">
                            <input type="hidden" name="id" value="<?= $firma['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" 
                                    onclick="return confirm('Bu firmayı silmek istediğinize emin misiniz?')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <p class="mb-1"><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($firma['telefon'] ?: '-') ?></p>
                        <p class="mb-1"><i class="bi bi-envelope me-2"></i><?= htmlspecialchars($firma['eposta'] ?: '-') ?></p>
                        <p class="mb-1"><i class="bi bi-geo-alt me-2"></i><?= htmlspecialchars($firma['adres'] ?: '-') ?></p>
                        <?php if ($firma['vergi_no']): ?>
                            <p class="mb-1"><i class="bi bi-card-text me-2"></i>VN: <?= htmlspecialchars($firma['vergi_no']) ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Ödemeler -->
                    <div class="col-md-4">
                        <h6 class="text-primary"><i class="bi bi-cash-stack me-1"></i>Son Ödemeler</h6>
                        <?php if (empty($firmaOdemeler)): ?>
                            <p class="text-muted small">Henüz ödeme kaydı yok</p>
                        <?php else: ?>
                            <ul class="list-unstyled small">
                                <?php foreach ($firmaOdemeler as $odeme): ?>
                                <li class="mb-1">
                                    <span class="badge <?= $odeme['durum'] === 'odendi' ? 'bg-success' : ($odeme['durum'] === 'gecikti' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                        <?= $odeme['durum'] === 'odendi' ? 'Ödendi' : ($odeme['durum'] === 'gecikti' ? 'Gecikti' : 'Bekliyor') ?>
                                    </span>
                                    <?= formatMoney($odeme['tutar']) ?> - <?= date('d.m.Y', strtotime($odeme['vade_tarihi'])) ?>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Faturalar -->
                    <div class="col-md-4">
                        <h6 class="text-info"><i class="bi bi-file-pdf me-1"></i>Son Faturalar</h6>
                        <?php if (empty($firmaFaturalar)): ?>
                            <p class="text-muted small">Henüz fatura yok</p>
                        <?php else: ?>
                            <ul class="list-unstyled small">
                                <?php foreach ($firmaFaturalar as $fatura): ?>
                                <li class="mb-1">
                                    <a href="#" onclick="viewFatura('<?= htmlspecialchars($fatura['dosya_yolu']) ?>', '<?= htmlspecialchars($fatura['dosya_tipi']) ?>')" class="text-decoration-none">
                                        <i class="bi bi-eye me-1"></i>
                                        <?= htmlspecialchars($fatura['fatura_no'] ?: 'Fatura') ?>
                                    </a>
                                    <?php if ($fatura['tutar']): ?>
                                        - <?= formatMoney($fatura['tutar']) ?>
                                    <?php endif; ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="delete_fatura">
                                        <input type="hidden" name="fatura_id" value="<?= $fatura['id'] ?>">
                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0 ms-1" 
                                                onclick="return confirm('Bu faturayı silmek istediğinize emin misiniz?')">
                                            <i class="bi bi-x"></i>
                                        </button>
                                    </form>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php if (empty($firmalar)): ?>
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>Henüz firma kaydı bulunmuyor. 
            <strong>"Yeni Firma"</strong> butonuna tıklayarak ilk firmanızı ekleyin.
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Firma Ekleme Modal -->
<div class="modal fade" id="addFirmaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add_firma">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-building me-2"></i>Yeni Firma Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Firma Adı <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="firma_adi" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Yetkili Adı</label>
                            <input type="text" class="form-control" name="yetkili_adi">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Telefon</label>
                            <input type="text" class="form-control" name="telefon">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">E-posta</label>
                            <input type="email" class="form-control" name="eposta">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vergi No</label>
                            <input type="text" class="form-control" name="vergi_no">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">IBAN</label>
                            <input type="text" class="form-control" name="iban">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Başlangıç Bakiye (Borç)</label>
                            <input type="number" step="0.01" class="form-control" name="baslangic_bakiye" value="0">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Adres</label>
                            <textarea class="form-control" name="adres" rows="2"></textarea>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Not</label>
                            <textarea class="form-control" name="not_aciklama" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-2"></i>Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Firma Düzenleme Modal -->
<div class="modal fade" id="editFirmaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit_firma">
                <input type="hidden" name="id" id="edit_firma_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Firma Düzenle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Firma Adı <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="firma_adi" id="edit_firma_adi" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Yetkili Adı</label>
                            <input type="text" class="form-control" name="yetkili_adi" id="edit_yetkili_adi">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Telefon</label>
                            <input type="text" class="form-control" name="telefon" id="edit_telefon">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">E-posta</label>
                            <input type="email" class="form-control" name="eposta" id="edit_eposta">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vergi No</label>
                            <input type="text" class="form-control" name="vergi_no" id="edit_vergi_no">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">IBAN</label>
                            <input type="text" class="form-control" name="iban" id="edit_iban">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Adres</label>
                            <textarea class="form-control" name="adres" id="edit_adres" rows="2"></textarea>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Not</label>
                            <textarea class="form-control" name="not_aciklama" id="edit_not" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-2"></i>Güncelle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Ödeme Ekleme Modal -->
<div class="modal fade" id="addOdemeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add_odeme">
                <input type="hidden" name="firma_id" id="odeme_firma_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-cash me-2"></i>Ödeme Ekle - <span id="odeme_firma_adi"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tutar <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">₺</span>
                            <input type="number" step="0.01" class="form-control" name="tutar" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Vade Tarihi <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="vade_tarihi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ödeme Tarihi (Boş bırakılırsa beklemede kalır)</label>
                        <input type="date" class="form-control" name="odeme_tarihi">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ödeme Şekli</label>
                        <select class="form-select" name="odeme_sekli">
                            <option value="nakit">Nakit</option>
                            <option value="havale">Havale/EFT</option>
                            <option value="cek">Çek</option>
                            <option value="kredi_karti">Kredi Kartı</option>
                            <option value="diger">Diğer</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea class="form-control" name="aciklama" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-2"></i>Ödeme Ekle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Fatura Ekleme Modal -->
<div class="modal fade" id="addFaturaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_fatura">
                <input type="hidden" name="firma_id" id="fatura_firma_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-file-pdf me-2"></i>Fatura Yükle - <span id="fatura_firma_adi"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Fatura Dosyası <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="fatura_dosya" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text">PDF veya resim dosyası (max 10MB)</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fatura No</label>
                        <input type="text" class="form-control" name="fatura_no">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fatura Tarihi</label>
                        <input type="date" class="form-control" name="fatura_tarihi">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tutar</label>
                        <div class="input-group">
                            <span class="input-group-text">₺</span>
                            <input type="number" step="0.01" class="form-control" name="tutar">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea class="form-control" name="aciklama" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-info"><i class="bi bi-upload me-2"></i>Yükle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Fatura Görüntüleme Modal -->
<div class="modal fade" id="viewFaturaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-file-pdf me-2"></i>Fatura Önizleme</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center" id="faturaPreviewContent">
                <!-- İçerik dinamik olarak yüklenecek -->
            </div>
            <div class="modal-footer">
                <a href="#" id="faturaDownloadLink" class="btn btn-primary" download>
                    <i class="bi bi-download me-2"></i>İndir
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
function editFirma(firma) {
    document.getElementById('edit_firma_id').value = firma.id;
    document.getElementById('edit_firma_adi').value = firma.firma_adi || '';
    document.getElementById('edit_yetkili_adi').value = firma.yetkili_adi || '';
    document.getElementById('edit_telefon').value = firma.telefon || '';
    document.getElementById('edit_eposta').value = firma.eposta || '';
    document.getElementById('edit_vergi_no').value = firma.vergi_no || '';
    document.getElementById('edit_iban').value = firma.iban || '';
    document.getElementById('edit_adres').value = firma.adres || '';
    document.getElementById('edit_not').value = firma.not_aciklama || '';
    new bootstrap.Modal(document.getElementById('editFirmaModal')).show();
}

function addOdeme(firmaId, firmaAdi) {
    document.getElementById('odeme_firma_id').value = firmaId;
    document.getElementById('odeme_firma_adi').textContent = firmaAdi;
    new bootstrap.Modal(document.getElementById('addOdemeModal')).show();
}

function addFatura(firmaId, firmaAdi) {
    document.getElementById('fatura_firma_id').value = firmaId;
    document.getElementById('fatura_firma_adi').textContent = firmaAdi;
    new bootstrap.Modal(document.getElementById('addFaturaModal')).show();
}

function viewFatura(dosyaYolu, dosyaTipi) {
    const previewContent = document.getElementById('faturaPreviewContent');
    const downloadLink = document.getElementById('faturaDownloadLink');
    const url = 'uploads/invoices/' + dosyaYolu;
    
    downloadLink.href = url;
    
    if (dosyaTipi === 'application/pdf') {
        previewContent.innerHTML = `<iframe src="${url}" class="fatura-preview" style="width:100%;height:500px;" frameborder="0"></iframe>`;
    } else {
        previewContent.innerHTML = `<img src="${url}" class="fatura-preview img-fluid">`;
    }
    
    new bootstrap.Modal(document.getElementById('viewFaturaModal')).show();
}
</script>

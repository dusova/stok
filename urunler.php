<?php
/**
 * Cemil Çalışkan Stok Takip Sistemi
 * Ürünler Sayfası
 */

require_once 'includes/header.php';

$db = getDB();
$message = '';
$messageType = '';

// Kategorileri al (hiyerarşik yapıda)
try {
    $stmt = $db->query("
        SELECT k.*, p.kategori_adi as ust_kategori_adi
        FROM kategoriler k 
        LEFT JOIN kategoriler p ON k.ust_kategori_id = p.id
        ORDER BY COALESCE(k.ust_kategori_id, k.id), k.ust_kategori_id IS NOT NULL, k.kategori_adi
    ");
    $tumKategoriler = $stmt->fetchAll();
    
    // Ana ve alt kategorileri ayır
    $anaKategoriler = [];
    $altKategoriler = [];
    foreach ($tumKategoriler as $k) {
        if ($k['ust_kategori_id'] === null) {
            $anaKategoriler[] = $k;
        } else {
            $altKategoriler[$k['ust_kategori_id']][] = $k;
        }
    }
} catch (PDOException $e) {
    $tumKategoriler = [];
    $anaKategoriler = [];
    $altKategoriler = [];
}

// Varsayılan ayarları al
try {
    $stmt = $db->query("SELECT anahtar, deger FROM ayarlar WHERE anahtar IN ('kdv_orani', 'kritik_stok_varsayilan')");
    $varsayilanAyarlar = [];
    foreach ($stmt->fetchAll() as $row) {
        $varsayilanAyarlar[$row['anahtar']] = $row['deger'];
    }
} catch (PDOException $e) {
    $varsayilanAyarlar = ['kdv_orani' => '18', 'kritik_stok_varsayilan' => '10'];
}

// Form işlemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Yetki kontrolü - Ürün yönetimi sadece admin için
    if (!requirePermission('manage_products')) {
        $message = 'Bu işlem için yetkiniz bulunmamaktadır.';
        $messageType = 'danger';
    } else {
    
    try {
        if ($action === 'add') {
            // Görsel yükleme
            $gorselAdi = null;
            if (isset($_FILES['gorsel']) && $_FILES['gorsel']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $_FILES['gorsel']['tmp_name']);
                finfo_close($finfo);
                
                if (in_array($mimeType, $allowedTypes) && $_FILES['gorsel']['size'] <= 5 * 1024 * 1024) {
                    $ext = pathinfo($_FILES['gorsel']['name'], PATHINFO_EXTENSION);
                    $gorselAdi = uniqid('urun_') . '.' . strtolower($ext);
                    move_uploaded_file($_FILES['gorsel']['tmp_name'], 'uploads/products/' . $gorselAdi);
                }
            }
            
            // Ürün ekleme
            $stmt = $db->prepare("
                INSERT INTO urunler (urun_kodu, barkod, urun_adi, kategori_id, alis_fiyati, satis_fiyati, mevcut_stok, kritik_stok, aciklama, gorsel)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                sanitize($_POST['urun_kodu']),
                sanitize($_POST['barkod'] ?? ''),
                sanitize($_POST['urun_adi']),
                $_POST['kategori_id'] ?: null,
                floatval($_POST['alis_fiyati']),
                floatval($_POST['satis_fiyati']),
                intval($_POST['mevcut_stok']),
                intval($_POST['kritik_stok']),
                sanitize($_POST['aciklama']),
                $gorselAdi
            ]);
            $message = 'Ürün başarıyla eklendi.';
            $messageType = 'success';
            
        } elseif ($action === 'edit') {
            // Görsel yükleme (varsa)
            $gorselAdi = null;
            $gorselSql = '';
            if (isset($_FILES['gorsel']) && $_FILES['gorsel']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $_FILES['gorsel']['tmp_name']);
                finfo_close($finfo);
                
                if (in_array($mimeType, $allowedTypes) && $_FILES['gorsel']['size'] <= 5 * 1024 * 1024) {
                    // Eski görseli sil
                    $stmt = $db->prepare("SELECT gorsel FROM urunler WHERE id = ?");
                    $stmt->execute([intval($_POST['id'])]);
                    $eskiUrun = $stmt->fetch();
                    if ($eskiUrun && $eskiUrun['gorsel'] && file_exists('uploads/products/' . $eskiUrun['gorsel'])) {
                        unlink('uploads/products/' . $eskiUrun['gorsel']);
                    }
                    
                    $ext = pathinfo($_FILES['gorsel']['name'], PATHINFO_EXTENSION);
                    $gorselAdi = uniqid('urun_') . '.' . strtolower($ext);
                    move_uploaded_file($_FILES['gorsel']['tmp_name'], 'uploads/products/' . $gorselAdi);
                    $gorselSql = ', gorsel = ?';
                }
            }
            
            // Ürün düzenleme
            $sql = "UPDATE urunler SET 
                    urun_kodu = ?, barkod = ?, urun_adi = ?, kategori_id = ?, alis_fiyati = ?, 
                    satis_fiyati = ?, mevcut_stok = ?, kritik_stok = ?, aciklama = ?" . $gorselSql . "
                WHERE id = ?";
            $params = [
                sanitize($_POST['urun_kodu']),
                sanitize($_POST['barkod'] ?? ''),
                sanitize($_POST['urun_adi']),
                $_POST['kategori_id'] ?: null,
                floatval($_POST['alis_fiyati']),
                floatval($_POST['satis_fiyati']),
                intval($_POST['mevcut_stok']),
                intval($_POST['kritik_stok']),
                sanitize($_POST['aciklama'])
            ];
            if ($gorselAdi) {
                $params[] = $gorselAdi;
            }
            $params[] = intval($_POST['id']);
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $message = 'Ürün başarıyla güncellendi.';
            $messageType = 'success';
            
        } elseif ($action === 'delete') {
            // Ürün silme
            $stmt = $db->prepare("DELETE FROM urunler WHERE id = ?");
            $stmt->execute([intval($_POST['id'])]);
            $message = 'Ürün başarıyla silindi.';
            $messageType = 'success';
        }
    } catch (PDOException $e) {
        $message = 'Hata: ' . $e->getMessage();
        $messageType = 'danger';
    }
    } // End permission check
}

// Ürünleri al
try {
    $filter = $_GET['filter'] ?? '';
    $search = $_GET['search'] ?? '';
    
    $sql = "SELECT u.*, k.kategori_adi FROM urunler u LEFT JOIN kategoriler k ON u.kategori_id = k.id WHERE u.durum = 'aktif'";
    $params = [];
    
    if ($filter === 'low_stock') {
        $sql .= " AND u.mevcut_stok <= u.kritik_stok";
    }
    
    // Kategori Filtresi - Üst kategori seçildiğinde alt kategorleri de dahil et
    $kategoriFilter = $_GET['kategori_filter'] ?? '';
    if (!empty($kategoriFilter)) {
        $sql .= " AND u.kategori_id IN (
            SELECT id FROM kategoriler WHERE id = ? OR ust_kategori_id = ?
        )";
        $params[] = $kategoriFilter;
        $params[] = $kategoriFilter;
    }
    
    if ($search) {
        $sql .= " AND (u.urun_kodu LIKE ? OR u.urun_adi LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $sql .= " ORDER BY u.olusturma_tarihi DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $urunler = $stmt->fetchAll();
} catch (PDOException $e) {
    $urunler = [];
}
?>

<!-- Page Title -->
<div class="page-title d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <h1>Ürünler</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Ürünler</li>
            </ol>
        </nav>
    </div>
    <?php if (hasPermission('manage_products')): ?>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="generateStockPDF()">
            <i class="bi bi-file-earmark-pdf me-2"></i>Stok Raporu PDF
        </button>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="bi bi-plus-circle me-2"></i>Yeni Ürün
        </button>
    </div>
    <?php endif; ?>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET">
            <div class="row mb-3">
                <div class="col-12">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" name="search" placeholder="Ürün kodu veya adı ile arama yapın..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                        <?php if (!empty($_GET['search'])): ?>
                            <a href="urunler.php" class="btn btn-outline-secondary border-start-0" title="Aramayı Temizle"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select class="form-select" name="kategori_filter" onchange="this.form.submit()">
                        <option value="">Tüm Kategoriler</option>
                        <?php foreach ($anaKategoriler as $ana): ?>
                            <optgroup label="<?= htmlspecialchars($ana['kategori_adi']) ?>">
                                <option value="<?= $ana['id'] ?>" <?= ($kategoriFilter == $ana['id']) ? 'selected' : '' ?>><?= htmlspecialchars($ana['kategori_adi']) ?></option>
                                <?php if (isset($altKategoriler[$ana['id']])): ?>
                                    <?php foreach ($altKategoriler[$ana['id']] as $alt): ?>
                                        <option value="<?= $alt['id'] ?>" <?= ($kategoriFilter == $alt['id']) ? 'selected' : '' ?>>↳ <?= htmlspecialchars($alt['kategori_adi']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="filter" onchange="this.form.submit()">
                        <option value="">Tüm Durumlar</option>
                        <option value="low_stock" <?= ($filter ?? '') === 'low_stock' ? 'selected' : '' ?>>Düşük Stoklu</option>
                    </select>
                </div>
                <div class="col-md-6 text-end">
                    <?php if (!empty($_GET['search']) || !empty($_GET['filter']) || !empty($_GET['kategori_filter'])): ?>
                        <a href="urunler.php" class="btn btn-outline-danger me-2">
                            <i class="bi bi-x-circle me-1"></i>Temizle
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-filter me-1"></i>Filtrele
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-box me-2"></i>Ürün Listesi</h5>
        <span class="badge bg-primary"><?= count($urunler) ?> ürün</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="productsTable">
                <thead>
                    <tr>
                        <th>Ürün Kodu</th>
                        <th>Ürün Adı</th>
                        <th>Kategori</th>
                        <?php if (hasPermission('view_financials')): ?>
                        <th>Alış Fiyatı</th>
                        <?php endif; ?>
                        <th>Satış Fiyatı</th>
                        <th>Mevcut Stok</th>
                        <th>Durum</th>
                        <?php if (hasPermission('manage_products')): ?>
                        <th width="150">İşlemler</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($urunler as $urun): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($urun['urun_kodu']) ?></strong></td>
                            <td><?= htmlspecialchars($urun['urun_adi']) ?></td>
                            <td><?= htmlspecialchars($urun['kategori_adi'] ?? '-') ?></td>
                            <?php if (hasPermission('view_financials')): ?>
                            <td><?= formatMoney($urun['alis_fiyati']) ?></td>
                            <?php endif; ?>
                            <td><?= formatMoney($urun['satis_fiyati']) ?></td>
                            <td>
                                <strong><?= $urun['mevcut_stok'] ?></strong>
                                <small class="text-muted">/ <?= $urun['kritik_stok'] ?></small>
                            </td>
                            <td>
                                <?php if ($urun['mevcut_stok'] <= $urun['kritik_stok']): ?>
                                    <span class="badge badge-low-stock">
                                        <i class="bi bi-exclamation-triangle me-1"></i>Düşük Stok
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-in-stock">
                                        <i class="bi bi-check-circle me-1"></i>Stokta
                                    </span>
                                <?php endif; ?>
                            </td>
                            <?php if (hasPermission('manage_products')): ?>
                            <td>
                                <div class="action-btns">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-icon" 
                                            onclick="editProduct(<?= htmlspecialchars(json_encode($urun)) ?>)"
                                            title="Düzenle">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Bu ürünü silmek istediğinize emin misiniz?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $urun['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" title="Sil">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Yeni Ürün Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ürün Kodu <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="urun_kodu" required placeholder="Örn: URN001">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ürün Adı <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="urun_adi" required placeholder="Ürün adını girin">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="bi bi-upc me-1"></i>Barkod</label>
                            <input type="text" class="form-control" name="barkod" placeholder="Barkod numarası (opsiyonel)">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kategori</label>
                            <select class="form-select" name="kategori_id">
                                <option value="">Kategori Seçin</option>
                                <?php foreach ($anaKategoriler as $ana): ?>
                                    <optgroup label="<?= htmlspecialchars($ana['kategori_adi']) ?>">
                                        <option value="<?= $ana['id'] ?>"><?= htmlspecialchars($ana['kategori_adi']) ?></option>
                                        <?php if (isset($altKategoriler[$ana['id']])): ?>
                                            <?php foreach ($altKategoriler[$ana['id']] as $alt): ?>
                                                <option value="<?= $alt['id'] ?>">↳ <?= htmlspecialchars($alt['kategori_adi']) ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Alış Fiyatı (₺) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="alis_fiyati" required placeholder="0.00">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Satış Fiyatı (₺) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="satis_fiyati" required placeholder="0.00">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mevcut Stok <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="mevcut_stok" required value="0" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kritik Stok Seviyesi</label>
                            <input type="number" class="form-control" name="kritik_stok" value="<?= $varsayilanAyarlar['kritik_stok_varsayilan'] ?? 10 ?>" min="0">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Açıklama</label>
                            <textarea class="form-control" name="aciklama" rows="2" placeholder="Ürün hakkında açıklama..."></textarea>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label"><i class="bi bi-image me-1"></i>Ürün Görseli</label>
                            <input type="file" class="form-control" name="gorsel" accept="image/jpeg,image/png,image/gif,image/webp">
                            <div class="form-text">Max 5MB. Desteklenen formatlar: JPG, PNG, GIF, WebP</div>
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

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Ürün Düzenle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ürün Kodu <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="urun_kodu" id="edit_urun_kodu" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ürün Adı <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="urun_adi" id="edit_urun_adi" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="bi bi-upc me-1"></i>Barkod</label>
                            <input type="text" class="form-control" name="barkod" id="edit_barkod" placeholder="Barkod numarası (opsiyonel)">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kategori</label>
                            <select class="form-select" name="kategori_id" id="edit_kategori_id">
                                <option value="">Kategori Seçin</option>
                                <?php foreach ($anaKategoriler as $ana): ?>
                                    <optgroup label="<?= htmlspecialchars($ana['kategori_adi']) ?>">
                                        <option value="<?= $ana['id'] ?>"><?= htmlspecialchars($ana['kategori_adi']) ?></option>
                                        <?php if (isset($altKategoriler[$ana['id']])): ?>
                                            <?php foreach ($altKategoriler[$ana['id']] as $alt): ?>
                                                <option value="<?= $alt['id'] ?>">↳ <?= htmlspecialchars($alt['kategori_adi']) ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Alış Fiyatı (₺) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="alis_fiyati" id="edit_alis_fiyati" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Satış Fiyatı (₺) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="satis_fiyati" id="edit_satis_fiyati" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mevcut Stok <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="mevcut_stok" id="edit_mevcut_stok" required min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kritik Stok Seviyesi</label>
                            <input type="number" class="form-control" name="kritik_stok" id="edit_kritik_stok" min="0">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Açıklama</label>
                            <textarea class="form-control" name="aciklama" id="edit_aciklama" rows="3"></textarea>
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

<script>
$(document).ready(function() {
    $('#productsTable').DataTable({
        order: [[0, 'asc']],
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/tr.json'
        }
    });
});

function editProduct(product) {
    document.getElementById('edit_id').value = product.id;
    document.getElementById('edit_urun_kodu').value = product.urun_kodu;
    document.getElementById('edit_urun_adi').value = product.urun_adi;
    document.getElementById('edit_kategori_id').value = product.kategori_id || '';
    document.getElementById('edit_alis_fiyati').value = product.alis_fiyati;
    document.getElementById('edit_satis_fiyati').value = product.satis_fiyati;
    document.getElementById('edit_mevcut_stok').value = product.mevcut_stok;
    document.getElementById('edit_kritik_stok').value = product.kritik_stok;
    document.getElementById('edit_aciklama').value = product.aciklama || '';
    
    new bootstrap.Modal(document.getElementById('editProductModal')).show();
}
</script>

<!-- html2pdf.js --> 
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<!-- Hidden PDF Content -->
<div id="pdfContent" style="display: none;">
    <div style="font-family: 'Nunito', -apple-system, BlinkMacSystemFont, sans-serif; padding: 30px; color: #1d1d1f;">
        <div style="text-align: center; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid #e5e5ea;">
            <div style="font-size: 24px; font-weight: 800; color: #1d1d1f; letter-spacing: -0.5px;">Stok Durumu Raporu</div>
            <div style="color: #86868b; font-size: 14px; margin-top: 5px;">Belediye Envanter Yönetim Sistemi</div>
            <div style="color: #86868b; font-size: 12px; margin-top: 5px;"><?= date('d.m.Y H:i') ?></div>
        </div>
        
        <?php 
        // Kritik stokta olanlar
        $kritikUrunler = array_filter($urunler, fn($u) => $u['mevcut_stok'] <= $u['kritik_stok']);
        
        // Özet hesapla
        $toplamUrun = count($urunler);
        $toplamStokDegeriAlis = array_sum(array_map(fn($u) => $u['mevcut_stok'] * $u['alis_fiyati'], $urunler));
        $toplamStokDegeriSatis = array_sum(array_map(fn($u) => $u['mevcut_stok'] * $u['satis_fiyati'], $urunler));
        ?>
        
        <!-- Özet Kartları (Print Friendly) -->
        <table style="width: 100%; border-collapse: separate; border-spacing: 10px; margin-bottom: 30px;">
            <tr>
                <td style="background: #f5f5f7; padding: 15px; border-radius: 12px; width: 25%;">
                    <div style="font-size: 11px; color: #86868b; font-weight: 600; text-transform: uppercase;">Toplam Ürün</div>
                    <div style="font-size: 18px; font-weight: 700; color: #1d1d1f; margin-top: 5px;"><?= $toplamUrun ?></div>
                </td>
                <td style="background: #fff0f0; padding: 15px; border-radius: 12px; width: 25%;">
                    <div style="font-size: 11px; color: #ff3b30; font-weight: 600; text-transform: uppercase;">Kritik Stok</div>
                    <div style="font-size: 18px; font-weight: 700; color: #ff3b30; margin-top: 5px;"><?= count($kritikUrunler) ?></div>
                </td>
                <td style="background: #f5f5f7; padding: 15px; border-radius: 12px; width: 25%;">
                    <div style="font-size: 11px; color: #86868b; font-weight: 600; text-transform: uppercase;">Maliyet (Alış)</div>
                    <div style="font-size: 18px; font-weight: 700; color: #1d1d1f; margin-top: 5px;"><?= formatMoney($toplamStokDegeriAlis) ?></div>
                </td>
                <td style="background: #f0fdf4; padding: 15px; border-radius: 12px; width: 25%;">
                    <div style="font-size: 11px; color: #34c759; font-weight: 600; text-transform: uppercase;">Değer (Satış)</div>
                    <div style="font-size: 18px; font-weight: 700; color: #34c759; margin-top: 5px;"><?= formatMoney($toplamStokDegeriSatis) ?></div>
                </td>
            </tr>
        </table>
        
        <?php if (!empty($kritikUrunler)): ?>
        <!-- Kritik Stok Uyarısı -->
        <div style="margin-bottom: 30px;">
            <div style="font-size: 14px; font-weight: 700; color: #ff3b30; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 2px solid #ff3b30;">
                Kritik Stok Uyarısı (<?= count($kritikUrunler) ?> ürün)
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                <thead>
                    <tr style="color: #86868b;">
                        <th style="padding: 8px 0; text-align: left; font-weight: 600;">Kod</th>
                        <th style="padding: 8px 0; text-align: left; font-weight: 600;">Ürün Adı</th>
                        <th style="padding: 8px 0; text-align: center; font-weight: 600;">Mevcut</th>
                        <th style="padding: 8px 0; text-align: center; font-weight: 600;">Kritik</th>
                        <th style="padding: 8px 0; text-align: right; font-weight: 600;">Alış</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kritikUrunler as $u): ?>
                    <tr style="border-bottom: 1px solid #e5e5ea;">
                        <td style="padding: 8px 0; color: #1d1d1f;"><?= htmlspecialchars($u['urun_kodu']) ?></td>
                        <td style="padding: 8px 0; color: #1d1d1f;"><?= htmlspecialchars($u['urun_adi']) ?></td>
                        <td style="padding: 8px 0; text-align: center; color: #ff3b30; font-weight: bold;"><?= $u['mevcut_stok'] ?></td>
                        <td style="padding: 8px 0; text-align: center; color: #86868b;"><?= $u['kritik_stok'] ?></td>
                        <td style="padding: 8px 0; text-align: right; color: #1d1d1f;"><?= formatMoney($u['alis_fiyati']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Tüm Ürünler -->
        <div>
            <div style="font-size: 14px; font-weight: 700; color: #1d1d1f; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 2px solid #e5e5ea;">
                Tüm Ürün Listesi
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 11px;">
                <thead>
                    <tr style="color: #86868b;">
                        <th style="padding: 8px 0; text-align: left; font-weight: 600;">Kod</th>
                        <th style="padding: 8px 0; text-align: left; font-weight: 600;">Ürün Adı</th>
                        <th style="padding: 8px 0; text-align: left; font-weight: 600;">Kategori</th>
                        <th style="padding: 8px 0; text-align: center; font-weight: 600;">Stok</th>
                        <th style="padding: 8px 0; text-align: right; font-weight: 600;">Alış</th>
                        <th style="padding: 8px 0; text-align: right; font-weight: 600;">Satış</th>
                        <th style="padding: 8px 0; text-align: right; font-weight: 600;">Değer</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($urunler as $u): ?>
                    <tr style="border-bottom: 1px solid #f5f5f7;">
                        <td style="padding: 8px 0;"><?= htmlspecialchars($u['urun_kodu']) ?></td>
                        <td style="padding: 8px 0; font-weight: 600;"><?= htmlspecialchars($u['urun_adi']) ?></td>
                        <td style="padding: 8px 0; color: #86868b;"><?= htmlspecialchars($u['kategori_adi'] ?? '-') ?></td>
                        <td style="padding: 8px 0; text-align: center;"><?= $u['mevcut_stok'] ?></td>
                        <td style="padding: 8px 0; text-align: right; color: #86868b;"><?= formatMoney($u['alis_fiyati']) ?></td>
                        <td style="padding: 8px 0; text-align: right;"><?= formatMoney($u['satis_fiyati']) ?></td>
                        <td style="padding: 8px 0; text-align: right; font-weight: 600;"><?= formatMoney($u['mevcut_stok'] * $u['satis_fiyati']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 40px; text-align: center; color: #d1d1d6; font-size: 10px; border-top: 1px solid #f5f5f7; padding-top: 20px;">
            Rapor sistem tarafından otomatik oluşturulmuştur.
        </div>
    </div>
</div>


<script>
function generateStockPDF() {
    const element = document.getElementById('pdfContent');
    const opt = {
        margin: 10,
        filename: 'stok_raporu_<?= date('Y-m-d') ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    
    // Show element temporarily
    element.style.display = 'block';
    
    html2pdf().set(opt).from(element).save().then(() => {
        element.style.display = 'none';
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>

<?php
/**
 * Cemil Çalışkan Stok Takip Sistemi
 * Barkod POS Sistemi
 */

require_once 'includes/header.php';

$db = getDB();
$message = '';
$messageType = '';

// Ürünleri al
try {
    $stmt = $db->query("SELECT id, urun_kodu, barkod, urun_adi, satis_fiyati, mevcut_stok, gorsel FROM urunler WHERE durum = 'aktif' ORDER BY urun_adi");
    $urunler = $stmt->fetchAll();
    
    // Ürün listesini JavaScript için JSON'a çevir (hem kod hem barkod ile aranabilir)
    $urunlerJson = [];
    foreach ($urunler as $u) {
        $productData = [
            'id' => $u['id'],
            'kod' => $u['urun_kodu'],
            'barkod' => $u['barkod'],
            'adi' => $u['urun_adi'],
            'fiyat' => floatval($u['satis_fiyati']),
            'stok' => intval($u['mevcut_stok']),
            'gorsel' => $u['gorsel']
        ];
        // Ürün kodu ile indeksle
        $urunlerJson[$u['urun_kodu']] = $productData;
        // Barkod varsa barkod ile de indeksle
        if (!empty($u['barkod'])) {
            $urunlerJson[$u['barkod']] = $productData;
        }
    }
} catch (PDOException $e) {
    $urunler = [];
    $urunlerJson = [];
}

// Müşterileri al
try {
    $stmt = $db->query("SELECT id, ad_soyad FROM musteriler WHERE durum = 'aktif' ORDER BY ad_soyad");
    $musteriler = $stmt->fetchAll();
} catch (PDOException $e) {
    $musteriler = [];
}

// Varsayılan KDV'yi al
try {
    $stmt = $db->query("SELECT deger FROM ayarlar WHERE anahtar = 'kdv_orani'");
    $ayar = $stmt->fetch();
    $varsayilanKdv = $ayar ? intval($ayar['deger']) : 18;
} catch (PDOException $e) {
    $varsayilanKdv = 18;
}

// Form işlemi - Satış kaydetme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'complete_sale') {
    try {
        $sepetJson = $_POST['sepet'] ?? '[]';
        $sepet = json_decode($sepetJson, true);
        
        if (empty($sepet)) {
            throw new Exception('Sepet boş!');
        }
        
        $musteriId = $_POST['musteri_id'] ? intval($_POST['musteri_id']) : null;
        $odemeSekli = $_POST['odeme_sekli'] ?? 'nakit';
        $kdvOrani = floatval($_POST['kdv_orani'] ?? $varsayilanKdv);
        
        $db->beginTransaction();
        
        foreach ($sepet as $item) {
            $urunId = intval($item['id']);
            $miktar = intval($item['miktar']);
            $birimFiyat = floatval($item['fiyat']);
            
            // Stok kontrolü
            $stmt = $db->prepare("SELECT mevcut_stok FROM urunler WHERE id = ?");
            $stmt->execute([$urunId]);
            $urun = $stmt->fetch();
            
            if (!$urun || $urun['mevcut_stok'] < $miktar) {
                throw new Exception('Yetersiz stok: ' . ($item['adi'] ?? 'Ürün'));
            }
            
            // Hesaplamalar
            $araToplam = $miktar * $birimFiyat;
            $kdvTutari = ($araToplam * $kdvOrani) / 100;
            $genelToplam = $araToplam + $kdvTutari;
            
            // İşlem kaydet
            $islemNo = generateCode('POS');
            $stmt = $db->prepare("
                INSERT INTO islemler (islem_no, islem_tipi, tarih, urun_id, miktar, birim_fiyat, kdv_orani, ara_toplam, kdv_tutari, genel_toplam, musteri_id, odeme_sekli, not_aciklama)
                VALUES (?, 'satis', NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, 'POS Satış')
            ");
            $stmt->execute([
                $islemNo, $urunId, $miktar, $birimFiyat,
                $kdvOrani, $araToplam, $kdvTutari, $genelToplam, $musteriId, $odemeSekli
            ]);
            $islemId = $db->lastInsertId();
            
            // Stok düşür
            $stmt = $db->prepare("UPDATE urunler SET mevcut_stok = mevcut_stok - ? WHERE id = ?");
            $stmt->execute([$miktar, $urunId]);
            
            // Stok hareketi
            $yeniStok = $urun['mevcut_stok'] - $miktar;
            $stmt = $db->prepare("
                INSERT INTO stok_hareketleri (urun_id, hareket_tipi, miktar, onceki_stok, sonraki_stok, islem_id, aciklama)
                VALUES (?, 'cikis', ?, ?, ?, ?, 'POS Satış')
            ");
            $stmt->execute([$urunId, $miktar, $urun['mevcut_stok'], $yeniStok, $islemId]);
            
            // Vadeli ise müşteri bakiyesini güncelle
            if ($musteriId && $odemeSekli === 'vadeli') {
                $stmt = $db->prepare("UPDATE musteriler SET mevcut_bakiye = mevcut_bakiye + ? WHERE id = ?");
                $stmt->execute([$genelToplam, $musteriId]);
            }
        }
        
        $db->commit();
        $message = 'Satış başarıyla tamamlandı!';
        $messageType = 'success';
        
        // Sayfa yenilendiğinde mesajı göster
        echo "<script>
            sessionStorage.setItem('pos_message', '" . addslashes($message) . "');
            sessionStorage.setItem('pos_message_type', 'success');
        </script>";
        
    } catch (Exception $e) {
        $db->rollBack();
        $message = 'Hata: ' . $e->getMessage();
        $messageType = 'danger';
    }
}
?>

<?php
// Style block removed - styles moved to assets/css/umbrel-ui.css
?>


<!-- Page Title -->
<div class="page-title d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <h1><i class="bi bi-upc-scan me-2"></i>Barkod POS</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">POS</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="islemler.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left-right me-2"></i>İşlemler
        </a>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div id="posMessage"></div>

<!-- Barcode Input -->
<div class="card mb-4">
    <div class="card-body">
        <div class="barcode-input-wrapper">
            <input type="text" 
                   id="barcodeInput" 
                   class="barcode-input" 
                   placeholder="🔍 Barkod okutun veya ürün kodu yazın..." 
                   autocomplete="off"
                   autofocus>
            <div class="form-text mt-2">
                <i class="bi bi-info-circle me-1"></i>
                USB barkod okuyucu ile tarayın veya ürün kodunu yazıp Enter'a basın
            </div>
        </div>
    </div>
</div>

<div class="pos-container">
    <!-- Products Grid -->
    <div class="pos-products">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-grid me-2"></i>Ürünler</h5>
                <input type="text" id="productSearch" class="form-control form-control-sm" style="width: 200px;" placeholder="Ürün ara...">
            </div>
            <div class="card-body">
                <div class="row g-3" id="productsGrid">
                    <?php foreach ($urunler as $urun): ?>
                        <div class="col-md-4 col-lg-3 product-item" data-kod="<?= htmlspecialchars($urun['urun_kodu']) ?>" data-adi="<?= htmlspecialchars(strtolower($urun['urun_adi'])) ?>">
                            <div class="card product-card h-100 <?= $urun['mevcut_stok'] <= 0 ? 'out-of-stock' : '' ?>" 
                                 onclick="addToCartByCode('<?= htmlspecialchars($urun['urun_kodu']) ?>')">
                                <div class="card-body text-center p-3">
                                    <div class="mb-2">
                                        <?php if (!empty($urun['gorsel']) && file_exists('uploads/products/' . $urun['gorsel'])): ?>
                                            <img src="uploads/products/<?= htmlspecialchars($urun['gorsel']) ?>" alt="" class="img-fluid rounded" style="max-height: 60px; object-fit: cover;">
                                        <?php else: ?>
                                            <i class="bi bi-box fs-1 text-primary"></i>
                                        <?php endif; ?>
                                    </div>
                                    <h6 class="card-title mb-1" style="font-size: 13px;"><?= htmlspecialchars($urun['urun_adi']) ?></h6>
                                    <small class="text-muted d-block"><?= htmlspecialchars($urun['urun_kodu']) ?></small>
                                    <?php if (!empty($urun['barkod'])): ?>
                                        <small class="text-muted d-block" style="font-size: 10px;"><i class="bi bi-upc"></i> <?= htmlspecialchars($urun['barkod']) ?></small>
                                    <?php endif; ?>
                                    <div class="mt-2">
                                        <span class="badge bg-success"><?= formatMoney($urun['satis_fiyati']) ?></span>
                                    </div>
                                    <small class="text-muted">Stok: <?= $urun['mevcut_stok'] ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cart -->
    <div class="pos-cart">
        <div class="cart-header">
            <h5 class="mb-0"><i class="bi bi-cart3 me-2"></i>Sepet</h5>
        </div>
        
        <div class="cart-items" id="cartItems">
            <div class="empty-cart" id="emptyCart">
                <i class="bi bi-cart-x"></i>
                <p>Sepet boş</p>
                <small>Barkod okutun veya ürün seçin</small>
            </div>
        </div>
        
        <div class="cart-footer">
            <div class="cart-totals">
                <div class="cart-total-row">
                    <span>Ara Toplam:</span>
                    <span id="subtotal">₺0,00</span>
                </div>
                <div class="cart-total-row">
                    <span>KDV (<span id="kdvLabel"><?= $varsayilanKdv ?>%</span>):</span>
                    <span id="taxTotal">₺0,00</span>
                </div>
                <div class="cart-total-row grand">
                    <span>TOPLAM:</span>
                    <span id="grandTotal">₺0,00</span>
                </div>
            </div>
            
            <form method="POST" id="saleForm">
                <input type="hidden" name="action" value="complete_sale">
                <input type="hidden" name="sepet" id="sepetInput">
                <input type="hidden" name="kdv_orani" value="<?= $varsayilanKdv ?>">
                
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <select class="form-select form-select-sm" name="musteri_id">
                            <option value="">Perakende</option>
                            <?php foreach ($musteriler as $m): ?>
                                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['ad_soyad']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <select class="form-select form-select-sm" name="odeme_sekli">
                            <option value="nakit">💵 Nakit</option>
                            <option value="kredi_karti">💳 K.Kartı</option>
                            <option value="havale">🏦 Havale</option>
                            <option value="vadeli">📋 Vadeli</option>
                        </select>
                    </div>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-success btn-lg" id="completeBtn" disabled>
                        <i class="bi bi-check-circle me-2"></i>Satışı Tamamla
                    </button>
                    <button type="button" class="btn btn-outline-danger" onclick="clearCart()">
                        <i class="bi bi-trash me-2"></i>Sepeti Temizle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- html2pdf.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<?php require_once 'includes/footer.php'; ?>

<script>
// Ürün verileri
const products = <?= json_encode($urunlerJson) ?>;
const kdvOrani = <?= $varsayilanKdv ?>;

// Sepet
let cart = [];

// DOM elementleri
const barcodeInput = document.getElementById('barcodeInput');
const cartItemsEl = document.getElementById('cartItems');
const emptyCartEl = document.getElementById('emptyCart');
const subtotalEl = document.getElementById('subtotal');
const taxTotalEl = document.getElementById('taxTotal');
const grandTotalEl = document.getElementById('grandTotal');
const completeBtnEl = document.getElementById('completeBtn');
const sepetInputEl = document.getElementById('sepetInput');

// Sayfa yüklendiğinde barcode inputa focus
document.addEventListener('DOMContentLoaded', function() {
    barcodeInput.focus();
    
    // Önceki mesajı göster
    const msg = sessionStorage.getItem('pos_message');
    const msgType = sessionStorage.getItem('pos_message_type');
    if (msg) {
        document.getElementById('posMessage').innerHTML = `
            <div class="alert alert-${msgType || 'success'} alert-dismissible fade show">
                ${msg}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        sessionStorage.removeItem('pos_message');
        sessionStorage.removeItem('pos_message_type');
    }
});

// Barcode input - Enter ile ürün ekle
barcodeInput.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const code = this.value.trim().toUpperCase();
        if (code) {
            addToCartByCode(code);
            this.value = '';
        }
    }
});

// USB barkod okuyucu genellikle hızlıca karakterleri gönderir ve Enter ile bitirir
// Bu yüzden timeout ile otomatik ekleme
let barcodeBuffer = '';
let barcodeTimeout = null;

document.addEventListener('keypress', function(e) {
    // Eğer input'a focus varsa normal davran
    if (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA') {
        return;
    }
    
    // Barkod okuyucu tarzı hızlı input algılama
    clearTimeout(barcodeTimeout);
    barcodeBuffer += e.key;
    
    barcodeTimeout = setTimeout(() => {
        if (barcodeBuffer.length > 2) {
            addToCartByCode(barcodeBuffer.toUpperCase());
        }
        barcodeBuffer = '';
    }, 100);
});

// Ürün arama
document.getElementById('productSearch').addEventListener('input', function() {
    const search = this.value.toLowerCase();
    document.querySelectorAll('.product-item').forEach(item => {
        const kod = item.dataset.kod.toLowerCase();
        const adi = item.dataset.adi;
        item.style.display = (kod.includes(search) || adi.includes(search)) ? '' : 'none';
    });
});

function addToCartByCode(code) {
    const product = products[code];
    
    if (!product) {
        showNotification('Ürün bulunamadı: ' + code, 'warning');
        return;
    }
    
    if (product.stok <= 0) {
        showNotification('Stok yok: ' + product.adi, 'danger');
        return;
    }
    
    // Sepette var mı kontrol et
    const existingIndex = cart.findIndex(item => item.id === product.id);
    
    if (existingIndex > -1) {
        // Stok kontrolü
        if (cart[existingIndex].miktar >= product.stok) {
            showNotification('Stok yetersiz!', 'warning');
            return;
        }
        cart[existingIndex].miktar++;
    } else {
        cart.push({
            id: product.id,
            kod: product.kod,
            adi: product.adi,
            fiyat: product.fiyat,
            miktar: 1,
            stok: product.stok
        });
    }
    
    updateCart();
    showNotification(product.adi + ' eklendi', 'success');
    
    // Beep sesi (isteğe bağlı)
    // playBeep();
}

function updateQuantity(index, delta) {
    const item = cart[index];
    const newQty = item.miktar + delta;
    
    if (newQty <= 0) {
        cart.splice(index, 1);
    } else if (newQty > item.stok) {
        showNotification('Stok yetersiz!', 'warning');
        return;
    } else {
        item.miktar = newQty;
    }
    
    updateCart();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCart();
}

function clearCart() {
    if (cart.length > 0 && !confirm('Sepeti temizlemek istediğinize emin misiniz?')) {
        return;
    }
    cart = [];
    updateCart();
}

function updateCart() {
    if (cart.length === 0) {
        emptyCartEl.style.display = 'block';
        cartItemsEl.innerHTML = '<div class="empty-cart" id="emptyCart"><i class="bi bi-cart-x"></i><p>Sepet boş</p><small>Barkod okutun veya ürün seçin</small></div>';
        subtotalEl.textContent = '₺0,00';
        taxTotalEl.textContent = '₺0,00';
        grandTotalEl.textContent = '₺0,00';
        completeBtnEl.disabled = true;
        sepetInputEl.value = '[]';
        return;
    }
    
    let html = '';
    let subtotal = 0;
    
    cart.forEach((item, index) => {
        const itemTotal = item.miktar * item.fiyat;
        subtotal += itemTotal;
        
        html += `
            <div class="cart-item">
                <div class="cart-item-info">
                    <div class="cart-item-name">${item.adi}</div>
                    <div class="cart-item-price">${formatMoney(item.fiyat)} × ${item.miktar}</div>
                </div>
                <div class="cart-item-qty">
                    <button type="button" onclick="updateQuantity(${index}, -1)">-</button>
                    <span>${item.miktar}</span>
                    <button type="button" onclick="updateQuantity(${index}, 1)">+</button>
                </div>
                <div class="cart-item-total">${formatMoney(itemTotal)}</div>
                <i class="bi bi-x-circle cart-item-remove" onclick="removeFromCart(${index})"></i>
            </div>
        `;
    });
    
    cartItemsEl.innerHTML = html;
    
    const tax = (subtotal * kdvOrani) / 100;
    const grandTotal = subtotal + tax;
    
    subtotalEl.textContent = formatMoney(subtotal);
    taxTotalEl.textContent = formatMoney(tax);
    grandTotalEl.textContent = formatMoney(grandTotal);
    
    completeBtnEl.disabled = false;
    sepetInputEl.value = JSON.stringify(cart);
}

function formatMoney(amount) {
    return new Intl.NumberFormat('tr-TR', {
        style: 'currency',
        currency: 'TRY',
        minimumFractionDigits: 2
    }).format(amount);
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} position-fixed`;
    notification.style.cssText = 'top: 80px; right: 20px; z-index: 9999; padding: 10px 20px; font-size: 14px; animation: fadeIn 0.3s;';
    notification.innerHTML = message;
    document.body.appendChild(notification);
    setTimeout(() => notification.remove(), 2000);
}

// Her 50ms'de bir barkod inputa focus
setInterval(() => {
    if (document.activeElement !== barcodeInput && 
        !document.activeElement.closest('.modal') &&
        document.activeElement.tagName !== 'SELECT') {
        barcodeInput.focus();
    }
}, 500);
</script>

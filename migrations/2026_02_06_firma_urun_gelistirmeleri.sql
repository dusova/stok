-- Stok Takip Sistemi - Firma ve Ürün Geliştirmeleri Migration
-- Tarih: 2026-02-06

-- 1. Firmalar (Tedarikçiler) Tablosu
CREATE TABLE IF NOT EXISTS `firmalar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `firma_adi` varchar(255) NOT NULL,
  `yetkili_adi` varchar(255) DEFAULT NULL,
  `telefon` varchar(20) DEFAULT NULL,
  `eposta` varchar(255) DEFAULT NULL,
  `adres` text DEFAULT NULL,
  `vergi_no` varchar(20) DEFAULT NULL,
  `iban` varchar(50) DEFAULT NULL,
  `baslangic_bakiye` decimal(10,2) DEFAULT 0.00,
  `mevcut_bakiye` decimal(10,2) DEFAULT 0.00,
  `not_aciklama` text DEFAULT NULL,
  `durum` enum('aktif','pasif') DEFAULT 'aktif',
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp(),
  `guncelleme_tarihi` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 2. Firma Ödemeleri Tablosu
CREATE TABLE IF NOT EXISTS `firma_odemeler` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `firma_id` int(11) NOT NULL,
  `tutar` decimal(10,2) NOT NULL,
  `odeme_tarihi` datetime DEFAULT NULL,
  `vade_tarihi` datetime NOT NULL,
  `odeme_sekli` enum('nakit','havale','cek','kredi_karti','diger') DEFAULT 'nakit',
  `durum` enum('odendi','beklemede','gecikti') DEFAULT 'beklemede',
  `aciklama` text DEFAULT NULL,
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `firma_id` (`firma_id`),
  KEY `vade_tarihi` (`vade_tarihi`),
  CONSTRAINT `fk_firma_odeme` FOREIGN KEY (`firma_id`) REFERENCES `firmalar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 3. Firma Faturaları Tablosu
CREATE TABLE IF NOT EXISTS `firma_faturalar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `firma_id` int(11) NOT NULL,
  `fatura_no` varchar(100) DEFAULT NULL,
  `fatura_tarihi` date DEFAULT NULL,
  `tutar` decimal(10,2) DEFAULT NULL,
  `dosya_yolu` varchar(500) NOT NULL,
  `dosya_tipi` varchar(50) DEFAULT NULL,
  `aciklama` text DEFAULT NULL,
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `firma_id` (`firma_id`),
  CONSTRAINT `fk_firma_fatura` FOREIGN KEY (`firma_id`) REFERENCES `firmalar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 4. Ürünlere barkod ve görsel kolonları ekle
ALTER TABLE `urunler` 
  ADD COLUMN IF NOT EXISTS `barkod` varchar(50) DEFAULT NULL AFTER `urun_kodu`,
  ADD COLUMN IF NOT EXISTS `gorsel` varchar(500) DEFAULT NULL AFTER `aciklama`;

-- 5. Barkod için index oluştur
CREATE INDEX IF NOT EXISTS `idx_urunler_barkod` ON `urunler`(`barkod`);

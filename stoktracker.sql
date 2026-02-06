-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1
-- Üretim Zamanı: 06 Şub 2026, 11:32:37
-- Sunucu sürümü: 10.4.32-MariaDB
-- PHP Sürümü: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `stok_takip`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `ayarlar`
--

CREATE TABLE `ayarlar` (
  `id` int(11) NOT NULL,
  `anahtar` varchar(100) NOT NULL,
  `deger` text DEFAULT NULL,
  `aciklama` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

--
-- Tablo döküm verisi `ayarlar`
--

INSERT INTO `ayarlar` (`id`, `anahtar`, `deger`, `aciklama`) VALUES
(1, 'firma_adi', 'Cemil Çalışkan', 'Firma Adı'),
(2, 'firma_adres', '', 'Firma Adresi'),
(3, 'firma_telefon', '', 'Firma Telefonu'),
(4, 'firma_eposta', 'info@cemilcaliskan.com', 'Firma E-posta'),
(5, 'kdv_orani', '0', 'Varsayılan KDV Oranı'),
(6, 'para_birimi', '₺', 'Para Birimi'),
(7, 'kritik_stok_varsayilan', '3', 'Varsayılan Kritik Stok Seviyesi'),
(26, 'oturum_suresi', '60', NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `firmalar`
--

CREATE TABLE `firmalar` (
  `id` int(11) NOT NULL,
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
  `guncelleme_tarihi` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

--
-- Tablo döküm verisi `firmalar`
--

INSERT INTO `firmalar` (`id`, `firma_adi`, `yetkili_adi`, `telefon`, `eposta`, `adres`, `vergi_no`, `iban`, `baslangic_bakiye`, `mevcut_bakiye`, `not_aciklama`, `durum`, `olusturma_tarihi`, `guncelleme_tarihi`) VALUES
(1, 'Apple', 'Steve Jobs', '+1 732-384-33-45', 'products@apple.com', '', '1312321', 'TR3712392130123', 0.00, -2000.00, '', 'pasif', '2026-02-06 06:30:12', '2026-02-06 06:30:54');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `firma_faturalar`
--

CREATE TABLE `firma_faturalar` (
  `id` int(11) NOT NULL,
  `firma_id` int(11) NOT NULL,
  `fatura_no` varchar(100) DEFAULT NULL,
  `fatura_tarihi` date DEFAULT NULL,
  `tutar` decimal(10,2) DEFAULT NULL,
  `dosya_yolu` varchar(500) NOT NULL,
  `dosya_tipi` varchar(50) DEFAULT NULL,
  `aciklama` text DEFAULT NULL,
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `firma_odemeler`
--

CREATE TABLE `firma_odemeler` (
  `id` int(11) NOT NULL,
  `firma_id` int(11) NOT NULL,
  `tutar` decimal(10,2) NOT NULL,
  `odeme_tarihi` datetime DEFAULT NULL,
  `vade_tarihi` datetime NOT NULL,
  `odeme_sekli` enum('nakit','havale','cek','kredi_karti','diger') DEFAULT 'nakit',
  `durum` enum('odendi','beklemede','gecikti') DEFAULT 'beklemede',
  `aciklama` text DEFAULT NULL,
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

--
-- Tablo döküm verisi `firma_odemeler`
--

INSERT INTO `firma_odemeler` (`id`, `firma_id`, `tutar`, `odeme_tarihi`, `vade_tarihi`, `odeme_sekli`, `durum`, `aciklama`, `olusturma_tarihi`) VALUES
(1, 1, 2000.00, '2026-02-06 09:30:48', '2026-03-23 00:00:00', 'nakit', 'odendi', '', '2026-02-06 06:30:37');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `islemler`
--

CREATE TABLE `islemler` (
  `id` int(11) NOT NULL,
  `islem_no` varchar(50) NOT NULL,
  `islem_tipi` enum('alis','satis') NOT NULL,
  `tarih` datetime NOT NULL,
  `urun_id` int(11) DEFAULT NULL,
  `miktar` int(11) NOT NULL,
  `birim_fiyat` decimal(10,2) NOT NULL,
  `kdv_orani` decimal(5,2) DEFAULT 18.00,
  `ara_toplam` decimal(10,2) NOT NULL,
  `kdv_tutari` decimal(10,2) NOT NULL,
  `genel_toplam` decimal(10,2) NOT NULL,
  `musteri_id` int(11) DEFAULT NULL,
  `odeme_sekli` enum('nakit','kredi_karti','havale','cek','vadeli') DEFAULT 'nakit',
  `not_aciklama` text DEFAULT NULL,
  `durum` enum('tamamlandi','beklemede','iptal') DEFAULT 'tamamlandi',
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp(),
  `guncelleme_tarihi` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kategoriler`
--

CREATE TABLE `kategoriler` (
  `id` int(11) NOT NULL,
  `ust_kategori_id` int(11) DEFAULT NULL,
  `kategori_adi` varchar(100) NOT NULL,
  `aciklama` text DEFAULT NULL,
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp(),
  `guncelleme_tarihi` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

--
-- Tablo döküm verisi `kategoriler`
--

INSERT INTO `kategoriler` (`id`, `ust_kategori_id`, `kategori_adi`, `aciklama`, `olusturma_tarihi`, `guncelleme_tarihi`) VALUES
(1, NULL, 'Telefonlar', 'Telefonlar', '2026-02-04 06:12:30', '2026-02-06 06:05:22'),
(2, NULL, 'Gıda', 'Gıda ürünleri', '2026-02-04 06:12:30', '2026-02-04 06:12:30'),
(3, NULL, 'Giyim', 'Giyim ürünleri', '2026-02-04 06:12:30', '2026-02-04 06:12:30'),
(4, NULL, 'Ev & Yaşam', 'Ev ve yaşam ürünleri', '2026-02-04 06:12:30', '2026-02-04 06:12:30'),
(5, 1, 'iPhone', 'iPhone Cihazlar', '2026-02-04 06:12:30', '2026-02-06 06:05:10'),
(6, NULL, 'Kırtasiye', 'Kırtasiye ürünleri', '2026-02-04 06:12:30', '2026-02-04 06:12:30'),
(7, NULL, 'Diğer', 'Diğer ürünler', '2026-02-04 06:12:30', '2026-02-04 06:12:30'),
(8, NULL, 'Deneme1', '', '2026-02-05 12:54:28', '2026-02-05 12:54:28');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kullanicilar`
--

CREATE TABLE `kullanicilar` (
  `id` int(11) NOT NULL,
  `kullanici_adi` varchar(50) NOT NULL,
  `sifre` varchar(255) NOT NULL,
  `ad_soyad` varchar(100) NOT NULL,
  `eposta` varchar(255) DEFAULT NULL,
  `rol` enum('admin','kullanici') DEFAULT 'kullanici',
  `son_giris` datetime DEFAULT NULL,
  `durum` enum('aktif','pasif') DEFAULT 'aktif',
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

--
-- Tablo döküm verisi `kullanicilar`
--

INSERT INTO `kullanicilar` (`id`, `kullanici_adi`, `sifre`, `ad_soyad`, `eposta`, `rol`, `son_giris`, `durum`, `olusturma_tarihi`) VALUES
(2, 'cemilcaliskan', '$2y$10$uSr8i4DmM2cRV12O1m4V/eR80D1NDewUvv28jx2r1MUpbl.Jd1Vl.', 'Cemil Çalışkan', 'info@cemilcaliskan.com', 'admin', '2026-02-06 12:17:35', 'aktif', '2026-02-04 06:20:09'),
(5, 'mdusova', '$2y$10$xGTXot/7rGo1qIatVIC03epPSBJ4qcvgiX/JIdF49Wc3ZaJiiqcsy', 'Mustafa Arda', NULL, '', '2026-02-06 12:19:33', 'aktif', '2026-02-06 09:19:25');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `musteriler`
--

CREATE TABLE `musteriler` (
  `id` int(11) NOT NULL,
  `ad_soyad` varchar(255) NOT NULL,
  `telefon` varchar(20) DEFAULT NULL,
  `eposta` varchar(255) DEFAULT NULL,
  `adres` text DEFAULT NULL,
  `iban` varchar(50) DEFAULT NULL,
  `baslangic_bakiye` decimal(10,2) DEFAULT 0.00,
  `mevcut_bakiye` decimal(10,2) DEFAULT 0.00,
  `durum` enum('aktif','pasif') DEFAULT 'aktif',
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp(),
  `guncelleme_tarihi` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

--
-- Tablo döküm verisi `musteriler`
--

INSERT INTO `musteriler` (`id`, `ad_soyad`, `telefon`, `eposta`, `adres`, `iban`, `baslangic_bakiye`, `mevcut_bakiye`, `durum`, `olusturma_tarihi`, `guncelleme_tarihi`) VALUES
(2, 'Cemil Çalışkan', '05382368273', 'info@cemilcaliskan.com', 'Silivri', 'TR72381293026321749124', 0.00, 0.00, 'aktif', '2026-02-04 06:37:54', '2026-02-06 06:27:08');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `odemeler`
--

CREATE TABLE `odemeler` (
  `id` int(11) NOT NULL,
  `musteri_id` int(11) NOT NULL,
  `tutar` decimal(10,2) NOT NULL,
  `odeme_tarihi` datetime NOT NULL,
  `odeme_sekli` enum('nakit','kredi_karti','havale','cek','diger') DEFAULT 'nakit',
  `aciklama` text DEFAULT NULL,
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `stok_hareketleri`
--

CREATE TABLE `stok_hareketleri` (
  `id` int(11) NOT NULL,
  `urun_id` int(11) NOT NULL,
  `hareket_tipi` enum('giris','cikis','duzeltme') NOT NULL,
  `miktar` int(11) NOT NULL,
  `onceki_stok` int(11) NOT NULL,
  `sonraki_stok` int(11) NOT NULL,
  `islem_id` int(11) DEFAULT NULL,
  `aciklama` text DEFAULT NULL,
  `tarih` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `urunler`
--

CREATE TABLE `urunler` (
  `id` int(11) NOT NULL,
  `urun_kodu` varchar(50) NOT NULL,
  `barkod` varchar(50) DEFAULT NULL,
  `urun_adi` varchar(255) NOT NULL,
  `kategori_id` int(11) DEFAULT NULL,
  `alis_fiyati` decimal(10,2) DEFAULT 0.00,
  `satis_fiyati` decimal(10,2) DEFAULT 0.00,
  `mevcut_stok` int(11) DEFAULT 0,
  `kritik_stok` int(11) DEFAULT 10,
  `aciklama` text DEFAULT NULL,
  `gorsel` varchar(500) DEFAULT NULL,
  `durum` enum('aktif','pasif') DEFAULT 'aktif',
  `olusturma_tarihi` timestamp NOT NULL DEFAULT current_timestamp(),
  `guncelleme_tarihi` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

--
-- Tablo döküm verisi `urunler`
--

INSERT INTO `urunler` (`id`, `urun_kodu`, `barkod`, `urun_adi`, `kategori_id`, `alis_fiyati`, `satis_fiyati`, `mevcut_stok`, `kritik_stok`, `aciklama`, `gorsel`, `durum`, `olusturma_tarihi`, `guncelleme_tarihi`) VALUES
(4, 'IP14', '', 'iPhone 14 128GB', 5, 1233.00, 1799.00, 1, 3, '', 'urun_69858fab38228.jpg', 'aktif', '2026-02-06 06:52:27', '2026-02-06 06:52:27');

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `ayarlar`
--
ALTER TABLE `ayarlar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `anahtar` (`anahtar`);

--
-- Tablo için indeksler `firmalar`
--
ALTER TABLE `firmalar`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `firma_faturalar`
--
ALTER TABLE `firma_faturalar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `firma_id` (`firma_id`);

--
-- Tablo için indeksler `firma_odemeler`
--
ALTER TABLE `firma_odemeler`
  ADD PRIMARY KEY (`id`),
  ADD KEY `firma_id` (`firma_id`),
  ADD KEY `vade_tarihi` (`vade_tarihi`);

--
-- Tablo için indeksler `islemler`
--
ALTER TABLE `islemler`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `islem_no` (`islem_no`),
  ADD KEY `urun_id` (`urun_id`),
  ADD KEY `idx_islemler_tarih` (`tarih`),
  ADD KEY `idx_islemler_tip` (`islem_tipi`),
  ADD KEY `idx_islemler_musteri` (`musteri_id`);

--
-- Tablo için indeksler `kategoriler`
--
ALTER TABLE `kategoriler`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ust_kategori` (`ust_kategori_id`);

--
-- Tablo için indeksler `kullanicilar`
--
ALTER TABLE `kullanicilar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kullanici_adi` (`kullanici_adi`);

--
-- Tablo için indeksler `musteriler`
--
ALTER TABLE `musteriler`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_musteriler_telefon` (`telefon`);

--
-- Tablo için indeksler `odemeler`
--
ALTER TABLE `odemeler`
  ADD PRIMARY KEY (`id`),
  ADD KEY `musteri_id` (`musteri_id`);

--
-- Tablo için indeksler `stok_hareketleri`
--
ALTER TABLE `stok_hareketleri`
  ADD PRIMARY KEY (`id`),
  ADD KEY `urun_id` (`urun_id`),
  ADD KEY `islem_id` (`islem_id`);

--
-- Tablo için indeksler `urunler`
--
ALTER TABLE `urunler`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `urun_kodu` (`urun_kodu`),
  ADD KEY `idx_urunler_kod` (`urun_kodu`),
  ADD KEY `idx_urunler_kategori` (`kategori_id`),
  ADD KEY `idx_urunler_barkod` (`barkod`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `ayarlar`
--
ALTER TABLE `ayarlar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=146;

--
-- Tablo için AUTO_INCREMENT değeri `firmalar`
--
ALTER TABLE `firmalar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `firma_faturalar`
--
ALTER TABLE `firma_faturalar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `firma_odemeler`
--
ALTER TABLE `firma_odemeler`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `islemler`
--
ALTER TABLE `islemler`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Tablo için AUTO_INCREMENT değeri `kategoriler`
--
ALTER TABLE `kategoriler`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Tablo için AUTO_INCREMENT değeri `kullanicilar`
--
ALTER TABLE `kullanicilar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Tablo için AUTO_INCREMENT değeri `musteriler`
--
ALTER TABLE `musteriler`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `odemeler`
--
ALTER TABLE `odemeler`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `stok_hareketleri`
--
ALTER TABLE `stok_hareketleri`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Tablo için AUTO_INCREMENT değeri `urunler`
--
ALTER TABLE `urunler`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `firma_faturalar`
--
ALTER TABLE `firma_faturalar`
  ADD CONSTRAINT `fk_firma_fatura` FOREIGN KEY (`firma_id`) REFERENCES `firmalar` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `firma_odemeler`
--
ALTER TABLE `firma_odemeler`
  ADD CONSTRAINT `fk_firma_odeme` FOREIGN KEY (`firma_id`) REFERENCES `firmalar` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `islemler`
--
ALTER TABLE `islemler`
  ADD CONSTRAINT `islemler_ibfk_1` FOREIGN KEY (`urun_id`) REFERENCES `urunler` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `islemler_ibfk_2` FOREIGN KEY (`musteri_id`) REFERENCES `musteriler` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `kategoriler`
--
ALTER TABLE `kategoriler`
  ADD CONSTRAINT `fk_ust_kategori` FOREIGN KEY (`ust_kategori_id`) REFERENCES `kategoriler` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Tablo kısıtlamaları `odemeler`
--
ALTER TABLE `odemeler`
  ADD CONSTRAINT `odemeler_ibfk_1` FOREIGN KEY (`musteri_id`) REFERENCES `musteriler` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `stok_hareketleri`
--
ALTER TABLE `stok_hareketleri`
  ADD CONSTRAINT `stok_hareketleri_ibfk_1` FOREIGN KEY (`urun_id`) REFERENCES `urunler` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stok_hareketleri_ibfk_2` FOREIGN KEY (`islem_id`) REFERENCES `islemler` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `urunler`
--
ALTER TABLE `urunler`
  ADD CONSTRAINT `urunler_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategoriler` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

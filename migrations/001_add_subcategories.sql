-- Migration: Hiyerarşik Kategori Sistemi
-- Tarih: 2026-02-05
-- Açıklama: Kategorilere üst kategori (parent) desteği ekleme

-- 1. ust_kategori_id sütununu ekle
ALTER TABLE `kategoriler` 
ADD COLUMN `ust_kategori_id` INT(11) NULL DEFAULT NULL AFTER `id`;

-- 2. Foreign key constraint ekle
ALTER TABLE `kategoriler` 
ADD CONSTRAINT `fk_ust_kategori` 
    FOREIGN KEY (`ust_kategori_id`) 
    REFERENCES `kategoriler`(`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- 3. Index ekle (performans için)
ALTER TABLE `kategoriler` 
ADD INDEX `idx_ust_kategori` (`ust_kategori_id`);

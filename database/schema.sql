-- ============================================================
-- Database: Estimasi Biaya BBM
-- Impor file ini lewat phpMyAdmin / HeidiSQL bila ingin membuat
-- database secara manual. Aplikasi juga membuat database dan
-- tabel ini secara otomatis saat pertama kali dijalankan.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `estimasi_biaya_bbm`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `estimasi_biaya_bbm`;

CREATE TABLE IF NOT EXISTS `riwayat_perhitungan` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_kendaraan` VARCHAR(60) NOT NULL,
    `kode_kendaraan` VARCHAR(20) NOT NULL,
    `jenis_kendaraan` VARCHAR(100) NOT NULL,
    `jarak_awal` DECIMAL(10,2) NOT NULL,
    `jenis_perjalanan` ENUM('sekali', 'pulang') NOT NULL,
    `jarak_total` DECIMAL(12,2) NOT NULL,
    `konsumsi_bbm` DECIMAL(10,2) NOT NULL,
    `harga_bbm` DECIMAL(14,2) NOT NULL,
    `kebutuhan_bbm` DECIMAL(12,4) NOT NULL,
    `total_biaya` DECIMAL(16,2) NOT NULL,
    `dibuat_pada` DATETIME NOT NULL,
    `diperbarui_pada` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_riwayat_dibuat_pada` (`dibuat_pada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

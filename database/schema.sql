-- ============================================================================
-- Portal Mahasiswa Kelompok 6 — Database Schema (MySQL / MariaDB)
-- Mata Kuliah : Struktur Data
-- Kelas       : I253C
-- Engine      : InnoDB, Charset: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `portal_k6`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `portal_k6`;

-- 1. Tabel kelompok (metadata kelompok, mata kuliah, kelas, dan label institusi)
CREATE TABLE IF NOT EXISTS `kelompok` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode` VARCHAR(20) NOT NULL,
    `nama` VARCHAR(60) NOT NULL,
    `mata_kuliah` VARCHAR(100) NOT NULL,
    `kelas` VARCHAR(20) NOT NULL,
    `kampus` VARCHAR(120) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_kelompok_kode` (`kode`),
    UNIQUE KEY `uk_kelompok_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel mahasiswa (anggota kelompok sesuai referensi desain)
CREATE TABLE IF NOT EXISTS `mahasiswa` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kelompok_id` INT UNSIGNED NOT NULL,
    `nim` VARCHAR(20) NOT NULL,
    `nama` VARCHAR(100) NOT NULL,
    `inisial` VARCHAR(4) NULL DEFAULT NULL,
    `urutan_tabel` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `urutan_beranda` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_mahasiswa_nim` (`nim`),
    KEY `idx_mahasiswa_kelompok` (`kelompok_id`),
    CONSTRAINT `fk_mahasiswa_kelompok`
        FOREIGN KEY (`kelompok_id`) REFERENCES `kelompok` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel users (akun autentikasi portal; menyimpan bcrypt hash, bukan plaintext)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kelompok_id` INT UNSIGNED NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `display_name` VARCHAR(100) NOT NULL,
    `role_label` VARCHAR(50) NOT NULL DEFAULT 'Mahasiswa',
    `password_hash` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_email` (`email`),
    KEY `idx_users_kelompok` (`kelompok_id`),
    CONSTRAINT `fk_users_kelompok`
        FOREIGN KEY (`kelompok_id`) REFERENCES `kelompok` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel remember_tokens (selector + SHA-256 validator untuk fitur "Ingat saya")
CREATE TABLE IF NOT EXISTS `remember_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `selector` CHAR(24) NOT NULL,
    `validator_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_remember_selector` (`selector`),
    KEY `idx_remember_user` (`user_id`),
    KEY `idx_remember_expires` (`expires_at`),
    CONSTRAINT `fk_remember_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel login_attempts (pencatatan percobaan gagal untuk sliding-window rate limit)
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(120) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_attempts_email_ip_time` (`email`, `ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

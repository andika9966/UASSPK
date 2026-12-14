-- =============================================================================
-- Database: spk_asisten_lab
-- Sistem Pendukung Keputusan Pemilihan Asisten Laboratorium Komputer (Metode AHP)
-- Catatan: Data awal perbandingan & penilaian adalah DATA SIMULASI untuk pengujian.
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `spk_asisten_lab`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `spk_asisten_lab`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `hasil_perhitungan`;
DROP TABLE IF EXISTS `penilaian_kandidat`;
DROP TABLE IF EXISTS `perbandingan_kriteria`;
DROP TABLE IF EXISTS `pengambil_keputusan`;
DROP TABLE IF EXISTS `kandidat`;
DROP TABLE IF EXISTS `kriteria`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. Tabel users (Hanya Admin)
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `role` ENUM('admin') NOT NULL DEFAULT 'admin',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akun Admin awal: username = admin.labti | password = admin123
INSERT INTO `users` (`id`, `username`, `password_hash`, `nama_lengkap`, `email`, `role`) VALUES
(1, 'admin.labti', '$2y$10$3rJm0fgH9DJ2ysBGiCdQhe2IOdAebQcS/SiN4x5wLc11y/QAIgz3q', 'Admin Laboratorium', 'admin.labti@ung.ac.id', 'admin');

-- -----------------------------------------------------------------------------
-- 2. Tabel kriteria
-- -----------------------------------------------------------------------------
CREATE TABLE `kriteria` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(10) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `jenis` ENUM('Benefit','Cost') NOT NULL DEFAULT 'Benefit',
  `skala` VARCHAR(30) NOT NULL DEFAULT '0–100',
  `nilai_maks` DECIMAL(10,2) NOT NULL DEFAULT 100.00,
  `keterangan` TEXT NULL,
  `bobot` DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
  `urutan` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kriteria_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kriteria` (`id`, `kode`, `nama`, `jenis`, `skala`, `nilai_maks`, `keterangan`, `bobot`, `urutan`) VALUES
(1, 'C1', 'Skill', 'Benefit', '0–100', 100.00, 'Penguasaan teknis laboratorium dan pemecahan masalah', 0.000000, 1),
(2, 'C2', 'IPK', 'Benefit', '0–4', 4.00, 'Indeks Prestasi Kumulatif semester berjalan', 0.000000, 2),
(3, 'C3', 'Disiplin', 'Benefit', '0–100', 100.00, 'Ketepatan waktu dan kepatuhan tata tertib lab', 0.000000, 3),
(4, 'C4', 'Loyalitas', 'Benefit', '0–100', 100.00, 'Komitmen tugas dan kesiapan mendampingi praktikum', 0.000000, 4),
(5, 'C5', 'Etos Kerja', 'Benefit', '0–100', 100.00, 'Inisiatif, tanggung jawab, dan kolaborasi tim', 0.000000, 5);

-- -----------------------------------------------------------------------------
-- 3. Tabel kandidat
-- -----------------------------------------------------------------------------
CREATE TABLE `kandidat` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(10) NOT NULL,
  `nama` VARCHAR(120) NOT NULL,
  `bidang_unggulan` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kandidat_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kandidat` (`id`, `kode`, `nama`, `bidang_unggulan`) VALUES
(1, 'A1', 'Ahmad Fauzan', 'Pemrograman'),
(2, 'A2', 'Siti Rahmawati', 'Multimedia'),
(3, 'A3', 'Moh. Rizky Pratama', 'Jaringan'),
(4, 'A4', 'Nurul Hidayah', 'Jaringan'),
(5, 'A5', 'Dimas Prasetyo', 'Multimedia');

-- -----------------------------------------------------------------------------
-- 4. Tabel pengambil_keputusan
-- -----------------------------------------------------------------------------
CREATE TABLE `pengambil_keputusan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(10) NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `jabatan` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pk_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pengambil_keputusan` (`id`, `kode`, `nama`, `jabatan`) VALUES
(1, 'PK1', 'Dr. Ir. Muh. Rifai Katili, S.Kom., M.Kom.', 'Ketua Jurusan'),
(2, 'PK2', 'Lanto Ningrayati Amali, S.Kom., M.Kom., Ph.D.', 'Sekretaris Jurusan'),
(3, 'PK3', 'Rochmad M. Thohir Yassin, S.T., M.Eng.', 'Kaprodi Sistem Informasi'),
(4, 'PK4', 'Alfian Zakaria, S.Si., M.T.', 'Kaprodi Pendidikan Teknologi Informasi'),
(5, 'PK5', 'Indra Dwi Putra, S.Kom., M.Cs.', 'Kepala Laboratorium Teknik Informatika');

-- -----------------------------------------------------------------------------
-- 5. Tabel perbandingan_kriteria (Per PK, 10 pasangan untuk 5 kriteria)
-- -----------------------------------------------------------------------------
CREATE TABLE `perbandingan_kriteria` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pk_id` INT UNSIGNED NOT NULL,
  `kriteria_1_id` INT UNSIGNED NOT NULL,
  `kriteria_2_id` INT UNSIGNED NOT NULL,
  `nilai` DECIMAL(12,6) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pk_pair` (`pk_id`, `kriteria_1_id`, `kriteria_2_id`),
  KEY `idx_perb_k1` (`kriteria_1_id`),
  KEY `idx_perb_k2` (`kriteria_2_id`),
  CONSTRAINT `fk_perb_pk` FOREIGN KEY (`pk_id`) REFERENCES `pengambil_keputusan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_perb_k1` FOREIGN KEY (`kriteria_1_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_perb_k2` FOREIGN KEY (`kriteria_2_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DATA SIMULASI: Perbandingan berpasangan dari 5 Pengambil Keputusan
INSERT INTO `perbandingan_kriteria` (`pk_id`, `kriteria_1_id`, `kriteria_2_id`, `nilai`) VALUES
-- PK1 (Ketua Jurusan)
(1, 1, 2, 2.000000), (1, 1, 3, 3.000000), (1, 1, 4, 4.000000), (1, 1, 5, 5.000000),
(1, 2, 3, 2.000000), (1, 2, 4, 3.000000), (1, 2, 5, 3.000000),
(1, 3, 4, 2.000000), (1, 3, 5, 3.000000),
(1, 4, 5, 2.000000),
-- PK2 (Sekretaris Jurusan)
(2, 1, 2, 2.000000), (2, 1, 3, 2.000000), (2, 1, 4, 4.000000), (2, 1, 5, 5.000000),
(2, 2, 3, 2.000000), (2, 2, 4, 2.000000), (2, 2, 5, 3.000000),
(2, 3, 4, 2.000000), (2, 3, 5, 2.000000),
(2, 4, 5, 2.000000),
-- PK3 (Kaprodi Sistem Informasi)
(3, 1, 2, 1.000000), (3, 1, 3, 3.000000), (3, 1, 4, 3.000000), (3, 1, 5, 4.000000),
(3, 2, 3, 2.000000), (3, 2, 4, 3.000000), (3, 2, 5, 3.000000),
(3, 3, 4, 2.000000), (3, 3, 5, 2.000000),
(3, 4, 5, 2.000000),
-- PK4 (Kaprodi PTI)
(4, 1, 2, 2.000000), (4, 1, 3, 3.000000), (4, 1, 4, 4.000000), (4, 1, 5, 5.000000),
(4, 2, 3, 1.000000), (4, 2, 4, 2.000000), (4, 2, 5, 3.000000),
(4, 3, 4, 2.000000), (4, 3, 5, 3.000000),
(4, 4, 5, 1.000000),
-- PK5 (Kepala Laboratorium TI)
(5, 1, 2, 3.000000), (5, 1, 3, 3.000000), (5, 1, 4, 4.000000), (5, 1, 5, 5.000000),
(5, 2, 3, 2.000000), (5, 2, 4, 3.000000), (5, 2, 5, 3.000000),
(5, 3, 4, 2.000000), (5, 3, 5, 3.000000),
(5, 4, 5, 2.000000);

-- -----------------------------------------------------------------------------
-- 6. Tabel penilaian_kandidat (Per PK, Per Kandidat, Per Kriteria)
-- -----------------------------------------------------------------------------
CREATE TABLE `penilaian_kandidat` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pk_id` INT UNSIGNED NOT NULL,
  `kandidat_id` INT UNSIGNED NOT NULL,
  `kriteria_id` INT UNSIGNED NOT NULL,
  `nilai` DECIMAL(10,2) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pk_kandidat_kriteria` (`pk_id`, `kandidat_id`, `kriteria_id`),
  KEY `idx_pen_kandidat` (`kandidat_id`),
  KEY `idx_pen_kriteria` (`kriteria_id`),
  CONSTRAINT `fk_pen_pk` FOREIGN KEY (`pk_id`) REFERENCES `pengambil_keputusan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pen_kandidat` FOREIGN KEY (`kandidat_id`) REFERENCES `kandidat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pen_kriteria` FOREIGN KEY (`kriteria_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DATA SIMULASI: Penilaian 5 PK terhadap 5 Kandidat (C1,C3,C4,C5 skala 0-100; C2 IPK skala 0-4)
INSERT INTO `penilaian_kandidat` (`pk_id`, `kandidat_id`, `kriteria_id`, `nilai`) VALUES
-- PK 1
(1, 1, 1, 92.00), (1, 1, 2, 3.82), (1, 1, 3, 88.00), (1, 1, 4, 86.00), (1, 1, 5, 90.00),
(1, 2, 1, 86.00), (1, 2, 2, 3.75), (1, 2, 3, 85.00), (1, 2, 4, 84.00), (1, 2, 5, 87.00),
(1, 3, 1, 84.00), (1, 3, 2, 3.60), (1, 3, 3, 84.00), (1, 3, 4, 82.00), (1, 3, 5, 85.00),
(1, 4, 1, 78.00), (1, 4, 2, 3.55), (1, 4, 3, 80.00), (1, 4, 4, 79.00), (1, 4, 5, 81.00),
(1, 5, 1, 75.00), (1, 5, 2, 3.40), (1, 5, 3, 78.00), (1, 5, 4, 77.00), (1, 5, 5, 79.00),
-- PK 2
(2, 1, 1, 90.00), (2, 1, 2, 3.82), (2, 1, 3, 87.00), (2, 1, 4, 85.00), (2, 1, 5, 88.00),
(2, 2, 1, 85.00), (2, 2, 2, 3.75), (2, 2, 3, 84.00), (2, 2, 4, 83.00), (2, 2, 5, 86.00),
(2, 3, 1, 83.00), (2, 3, 2, 3.60), (2, 3, 3, 83.00), (2, 3, 4, 81.00), (2, 3, 5, 84.00),
(2, 4, 1, 77.00), (2, 4, 2, 3.55), (2, 4, 3, 79.00), (2, 4, 4, 78.00), (2, 4, 5, 80.00),
(2, 5, 1, 74.00), (2, 5, 2, 3.40), (2, 5, 3, 77.00), (2, 5, 4, 76.00), (2, 5, 5, 78.00),
-- PK 3
(3, 1, 1, 89.00), (3, 1, 2, 3.82), (3, 1, 3, 88.00), (3, 1, 4, 86.00), (3, 1, 5, 87.00),
(3, 2, 1, 84.00), (3, 2, 2, 3.75), (3, 2, 3, 85.00), (3, 2, 4, 82.00), (3, 2, 5, 85.00),
(3, 3, 1, 82.00), (3, 3, 2, 3.60), (3, 3, 3, 82.00), (3, 3, 4, 80.00), (3, 3, 5, 83.00),
(3, 4, 1, 76.00), (3, 4, 2, 3.55), (3, 4, 3, 78.00), (3, 4, 4, 77.00), (3, 4, 5, 79.00),
(3, 5, 1, 74.00), (3, 5, 2, 3.40), (3, 5, 3, 76.00), (3, 5, 4, 75.00), (3, 5, 5, 78.00),
-- PK 4
(4, 1, 1, 91.00), (4, 1, 2, 3.82), (4, 1, 3, 87.00), (4, 1, 4, 85.00), (4, 1, 5, 89.00),
(4, 2, 1, 86.00), (4, 2, 2, 3.75), (4, 2, 3, 84.00), (4, 2, 4, 84.00), (4, 2, 5, 85.00),
(4, 3, 1, 84.00), (4, 3, 2, 3.60), (4, 3, 3, 83.00), (4, 3, 4, 82.00), (4, 3, 5, 84.00),
(4, 4, 1, 78.00), (4, 4, 2, 3.55), (4, 4, 3, 80.00), (4, 4, 4, 78.00), (4, 4, 5, 80.00),
(4, 5, 1, 76.00), (4, 5, 2, 3.40), (4, 5, 3, 77.00), (4, 5, 4, 77.00), (4, 5, 5, 79.00),
-- PK 5
(5, 1, 1, 90.00), (5, 1, 2, 3.82), (5, 1, 3, 88.00), (5, 1, 4, 87.00), (5, 1, 5, 88.00),
(5, 2, 1, 85.00), (5, 2, 2, 3.75), (5, 2, 3, 84.00), (5, 2, 4, 83.00), (5, 2, 5, 85.00),
(5, 3, 1, 85.00), (5, 3, 2, 3.60), (5, 3, 3, 83.00), (5, 3, 4, 82.00), (5, 3, 5, 84.00),
(5, 4, 1, 78.00), (5, 4, 2, 3.55), (5, 4, 3, 79.00), (5, 4, 4, 78.00), (5, 4, 5, 81.00),
(5, 5, 1, 75.00), (5, 5, 2, 3.40), (5, 5, 3, 77.00), (5, 5, 4, 77.00), (5, 5, 5, 79.00);

-- -----------------------------------------------------------------------------
-- 7. Tabel hasil_perhitungan (Hasil AHP & Ranking Kandidat Tersinkronisasi)
-- -----------------------------------------------------------------------------
CREATE TABLE `hasil_perhitungan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kandidat_id` INT UNSIGNED NOT NULL,
  `nilai_akhir` DECIMAL(10,6) NOT NULL,
  `peringkat` INT UNSIGNED NOT NULL,
  `status_rekomendasi` VARCHAR(50) NOT NULL,
  `lambda_max` DECIMAL(10,6) NOT NULL,
  `ci` DECIMAL(10,6) NOT NULL,
  `ri` DECIMAL(10,4) NOT NULL DEFAULT 1.1200,
  `cr` DECIMAL(10,6) NOT NULL,
  `status_konsistensi` VARCHAR(30) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hasil_kandidat` (`kandidat_id`),
  CONSTRAINT `fk_hasil_kandidat` FOREIGN KEY (`kandidat_id`) REFERENCES `kandidat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sinkronisasi bobot awal & hasil perhitungan awal (DATA SIMULASI)
UPDATE `kriteria` SET `bobot` = 0.410622 WHERE `id` = 1;
UPDATE `kriteria` SET `bobot` = 0.244376 WHERE `id` = 2;
UPDATE `kriteria` SET `bobot` = 0.168672 WHERE `id` = 3;
UPDATE `kriteria` SET `bobot` = 0.103576 WHERE `id` = 4;
UPDATE `kriteria` SET `bobot` = 0.072755 WHERE `id` = 5;

INSERT INTO `hasil_perhitungan` (`kandidat_id`, `nilai_akhir`, `peringkat`, `status_rekomendasi`, `lambda_max`, `ci`, `ri`, `cr`, `status_konsistensi`) VALUES
(1, 0.905521, 1, 'Direkomendasikan', 5.040960, 0.010240, 1.1200, 0.009143, 'Konsisten'),
(2, 0.869764, 2, 'Direkomendasikan', 5.040960, 0.010240, 1.1200, 0.009143, 'Konsisten'),
(3, 0.848640, 3, 'Direkomendasikan', 5.040960, 0.010240, 1.1200, 0.009143, 'Konsisten'),
(4, 0.807431, 4, 'Cadangan', 5.040960, 0.010240, 1.1200, 0.009143, 'Konsisten'),
(5, 0.781059, 5, 'Cadangan', 5.040960, 0.010240, 1.1200, 0.009143, 'Konsisten');

-- Input baru: satu matriks admin dan satu nilai rata-rata per kandidat/kriteria.
CREATE TABLE `perbandingan_kriteria_admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kriteria_1_id` INT UNSIGNED NOT NULL,
  `kriteria_2_id` INT UNSIGNED NOT NULL,
  `nilai` DECIMAL(12,6) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_admin_pair` (`kriteria_1_id`,`kriteria_2_id`),
  CONSTRAINT `fk_admin_pair_k1` FOREIGN KEY (`kriteria_1_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_admin_pair_k2` FOREIGN KEY (`kriteria_2_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `penilaian_rata_rata` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kandidat_id` INT UNSIGNED NOT NULL,
  `kriteria_id` INT UNSIGNED NOT NULL,
  `nilai` DECIMAL(10,2) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_rata_kandidat_kriteria` (`kandidat_id`,`kriteria_id`),
  CONSTRAINT `fk_rata_kandidat` FOREIGN KEY (`kandidat_id`) REFERENCES `kandidat` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rata_kriteria` FOREIGN KEY (`kriteria_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

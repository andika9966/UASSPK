-- Jalankan satu kali pada database spk_asisten_lab yang sudah ada.
-- Data penilaian/perbandingan lama dipertahankan sebagai arsip.
CREATE TABLE IF NOT EXISTS perbandingan_kriteria_admin (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 kriteria_1_id INT UNSIGNED NOT NULL,
 kriteria_2_id INT UNSIGNED NOT NULL,
 nilai DECIMAL(12,6) NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_admin_pair(kriteria_1_id,kriteria_2_id),
 CONSTRAINT fk_admin_pair_k1 FOREIGN KEY(kriteria_1_id) REFERENCES kriteria(id) ON DELETE CASCADE,
 CONSTRAINT fk_admin_pair_k2 FOREIGN KEY(kriteria_2_id) REFERENCES kriteria(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS penilaian_rata_rata (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 kandidat_id INT UNSIGNED NOT NULL,
 kriteria_id INT UNSIGNED NOT NULL,
 nilai DECIMAL(10,2) NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_rata_kandidat_kriteria(kandidat_id,kriteria_id),
 CONSTRAINT fk_rata_kandidat FOREIGN KEY(kandidat_id) REFERENCES kandidat(id) ON DELETE CASCADE,
 CONSTRAINT fk_rata_kriteria FOREIGN KEY(kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Isi tabel baru secara manual setelah memverifikasi rata-rata lima PK.

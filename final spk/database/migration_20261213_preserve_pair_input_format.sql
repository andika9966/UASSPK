-- Jalankan satu kali untuk mempertahankan format teks nilai input matriks AHP.
-- Nilai numerik DECIMAL(12,6) tetap menjadi satu-satunya sumber perhitungan.
ALTER TABLE perbandingan_kriteria_admin
  ADD COLUMN nilai_input VARCHAR(64) NULL AFTER nilai;

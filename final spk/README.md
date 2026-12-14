# SPK Pemilihan Asisten Laboratorium Komputer (AHP)

Aplikasi PHP Native, MySQL/PDO, HTML, CSS, dan JavaScript. Lima pengambil keputusan (PK) menyepakati nilai rata-rata kandidat dan satu matriks perbandingan kriteria. Admin memasukkan nilai rata-rata kandidat dan matriks tersebut. Bobot kriteria dihitung dengan AHP, sedangkan bobot lokal alternatif dihitung menggunakan matriks rasio nilai kandidat.

## Akun

Akun awal Admin: `admin.labti` / `admin123`.

Sistem menggunakan akses Admin untuk pengelolaan data kandidat, kriteria, perbandingan AHP, perhitungan, ranking, dan laporan.

## Instalasi / Pembaruan Database

1. Jalankan Apache dan MySQL di XAMPP.
2. Untuk instalasi baru, impor `database/spk_asisten_lab.sql` melalui phpMyAdmin.
3. Jalankan `database/migration_20261212_single_admin_input.sql` jika belum pernah diterapkan.
4. Isi satu matriks perbandingan kriteria pada halaman Perbandingan AHP.
5. Masukkan nilai rata-rata lima PK untuk seluruh kriteria pada Data Kandidat.
6. Akses `http://localhost/final%20spk/`. Sesuaikan `DB_USER` dan `DB_PASS` di `config/database.php` bila diperlukan.

## Struktur Proyek

- `config/`: koneksi PDO, autentikasi, session, CSRF.
- `helpers/ahp.php`: bobot kriteria AHP, konsistensi, matriks rasio alternatif, sintesis, dan ranking.
- `pages/`: dashboard, data kandidat, perbandingan, hasil, dan laporan.
- `process/`: autentikasi dan handler penyimpanan.
- `database/`: skema awal dan migration input tunggal Admin.

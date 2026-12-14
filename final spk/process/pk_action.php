<?php
/**
 * Handler CRUD Data Pengambil Keputusan (PK)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/pengambil_keputusan.php');
}

verify_csrf();

$pdo = get_pdo();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create') {
        $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $jabatan = trim((string) ($_POST['jabatan'] ?? ''));

        if ($kode === '' || $nama === '' || $jabatan === '') {
            set_flash('error', 'Kode, nama, dan jabatan pengambil keputusan wajib diisi.');
            redirect('pages/pengambil_keputusan.php');
        }

        $stmt = $pdo->prepare('INSERT INTO pengambil_keputusan (kode, nama, jabatan) VALUES (?, ?, ?)');
        $stmt->execute([$kode, $nama, $jabatan]);

        sync_ahp_results($pdo);
        set_flash('success', "Pengambil keputusan {$kode} ({$jabatan}) berhasil ditambahkan.");
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $jabatan = trim((string) ($_POST['jabatan'] ?? ''));

        if ($id <= 0 || $kode === '' || $nama === '' || $jabatan === '') {
            set_flash('error', 'Data pengambil keputusan tidak valid.');
            redirect('pages/pengambil_keputusan.php');
        }

        $stmt = $pdo->prepare('UPDATE pengambil_keputusan SET kode = ?, nama = ?, jabatan = ? WHERE id = ?');
        $stmt->execute([$kode, $nama, $jabatan, $id]);

        set_flash('success', "Data {$kode} ({$jabatan}) berhasil diperbarui.");
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'ID PK tidak valid.');
            redirect('pages/pengambil_keputusan.php');
        }

        $stmt = $pdo->prepare('DELETE FROM pengambil_keputusan WHERE id = ?');
        $stmt->execute([$id]);

        sync_ahp_results($pdo);
        set_flash('success', 'Data pengambil keputusan berhasil dihapus dan perhitungan AHP telah diperbarui.');
    } else {
        set_flash('error', 'Aksi tidak dikenal.');
    }
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        set_flash('error', 'Kode PK sudah digunakan. Gunakan kode yang unik.');
    } else {
        set_flash('error', 'Terjadi kesalahan saat menyimpan data pengambil keputusan.');
    }
}

redirect('pages/pengambil_keputusan.php');

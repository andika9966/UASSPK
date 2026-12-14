<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pages/kriteria.php');
verify_csrf();

$pdo = get_pdo();
$rawAction = $_POST['action'] ?? '';
$action = is_scalar($rawAction) ? (string)$rawAction : '';
$readText = static function (string $key, string $default = ''): string {
    $value = $_POST[$key] ?? $default;
    return is_scalar($value) ? trim((string)$value) : '';
};
$textLength = static function (string $value): int {
    if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? strlen($value) : $count;
};

try {
    if ($action === 'delete') {
        $rawId = $_POST['id'] ?? null;
        $id = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        if ($id === false || $id <= 0) throw new InvalidArgumentException('ID kriteria tidak valid.');
        $count = (int)$pdo->query('SELECT COUNT(*) FROM kriteria')->fetchColumn();
        if ($count <= 3) throw new InvalidArgumentException('Minimal harus ada 3 kriteria agar Random Index AHP dapat dihitung.');

        $pdo->beginTransaction();
        $delete = $pdo->prepare('DELETE FROM kriteria WHERE id = ?');
        $delete->execute([$id]);
        if ($delete->rowCount() === 0) throw new InvalidArgumentException('Kriteria tidak ditemukan.');
        sync_ahp_results($pdo);
        $pdo->commit();
        set_flash('success', 'Kriteria dihapus. Nilai kandidat dan perbandingan terkait ikut dihapus oleh relasi database; hasil AHP diperbarui.');
        redirect('pages/kriteria.php');
    }

    if (!in_array($action, ['create', 'update'], true)) throw new InvalidArgumentException('Aksi kriteria tidak dikenal.');

    $rawId = $_POST['id'] ?? 0;
    $id = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
    $id = $id === false ? 0 : $id;
    $kode = strtoupper($readText('kode'));
    $nama = $readText('nama');
    $jenis = $readText('jenis');
    $skala = $readText('skala');
    $rawMax = $_POST['nilai_maks'] ?? null;
    $keterangan = $readText('keterangan');

    if ($kode === '' || $textLength($kode) > 10) throw new InvalidArgumentException('Kode kriteria wajib diisi dan maksimal 10 karakter.');
    if ($nama === '' || $textLength($nama) > 100) throw new InvalidArgumentException('Nama kriteria wajib diisi dan maksimal 100 karakter.');
    if (!in_array($jenis, ['Benefit', 'Cost'], true)) throw new InvalidArgumentException('Jenis kriteria hanya boleh Benefit atau Cost.');
    if ($skala === '' || $textLength($skala) > 30) throw new InvalidArgumentException('Skala wajib diisi dan maksimal 30 karakter.');
    if (!is_scalar($rawMax) || !is_numeric($rawMax)) throw new InvalidArgumentException('Nilai maksimal harus berupa angka positif.');
    $nilaiMaks = (float)$rawMax;
    if (!is_finite($nilaiMaks) || $nilaiMaks <= 0 || $nilaiMaks > 99999999.99 || abs($nilaiMaks - round($nilaiMaks, 2)) > 1e-8) {
        throw new InvalidArgumentException('Nilai maksimal harus positif dan maksimal memiliki dua angka desimal.');
    }
    if ($action === 'update' && $id <= 0) throw new InvalidArgumentException('ID kriteria tidak valid untuk diubah.');

    $currentCount = (int)$pdo->query('SELECT COUNT(*) FROM kriteria')->fetchColumn();
    if ($action === 'create' && $currentCount >= 10) throw new InvalidArgumentException('Maksimal 10 kriteria didukung oleh tabel Random Index AHP.');
    if ($action === 'update') {
        $exists = $pdo->prepare('SELECT 1 FROM kriteria WHERE id = ?');
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) throw new InvalidArgumentException('Kriteria tidak ditemukan.');

        $invalidScores = $pdo->prepare('SELECT COUNT(*) FROM penilaian_rata_rata WHERE kriteria_id = ? AND nilai > ?');
        $invalidScores->execute([$id, $nilaiMaks]);
        if ((int)$invalidScores->fetchColumn() > 0) {
            throw new InvalidArgumentException('Nilai maksimal tidak boleh lebih kecil dari nilai kandidat yang sudah tersimpan. Perbarui nilai kandidat terlebih dahulu.');
        }
    }

    $duplicate = $pdo->prepare('SELECT 1 FROM kriteria WHERE UPPER(kode) = ? AND id <> ? LIMIT 1');
    $duplicate->execute([$kode, $action === 'update' ? $id : 0]);
    if ($duplicate->fetchColumn()) throw new InvalidArgumentException('Kode kriteria sudah digunakan. Gunakan kode yang berbeda.');

    $pdo->beginTransaction();
    if ($action === 'create') {
        $maxOrder = (int)$pdo->query('SELECT COALESCE(MAX(urutan), 0) FROM kriteria')->fetchColumn();
        $save = $pdo->prepare('INSERT INTO kriteria (kode,nama,jenis,skala,nilai_maks,keterangan,urutan) VALUES (?,?,?,?,?,?,?)');
        $save->execute([$kode, $nama, $jenis, $skala, $nilaiMaks, $keterangan, $maxOrder + 1]);
        $successMessage = "Kriteria {$kode} ({$nama}) berhasil ditambahkan.";
    } else {
        $update = $pdo->prepare('UPDATE kriteria SET kode=?,nama=?,jenis=?,skala=?,nilai_maks=?,keterangan=? WHERE id=?');
        $update->execute([$kode, $nama, $jenis, $skala, $nilaiMaks, $keterangan, $id]);
        $successMessage = "Kriteria {$kode} ({$nama}) berhasil diperbarui.";
    }

    sync_ahp_results($pdo);
    $pdo->commit();
    set_flash('success', $successMessage . ' Hasil AHP disinkronkan.');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($error instanceof PDOException && (string)$error->getCode() === '23000') {
        set_flash('error', 'Kode kriteria sudah digunakan. Gunakan kode yang berbeda.');
    } elseif ($error instanceof InvalidArgumentException || $error instanceof DomainException) {
        set_flash('error', $error->getMessage());
    } else {
        set_flash('error', 'Perubahan kriteria gagal disimpan dan perhitungan tidak diperbarui. Periksa konfigurasi database lalu coba lagi.');
    }
}

redirect('pages/kriteria.php');

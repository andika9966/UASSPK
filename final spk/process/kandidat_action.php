<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';
require_once __DIR__ . '/../helpers/score_validation.php';

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pages/kandidat.php');
verify_csrf();

$pdo = get_pdo();
$rawAction = $_POST['action'] ?? '';
$action = is_scalar($rawAction) ? (string)$rawAction : '';
$allowedBidang = ['Pemrograman', 'Multimedia', 'Jaringan'];

try {
    if ($action === 'delete') {
        $rawId = $_POST['id'] ?? null;
        $id = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        if ($id === false || $id <= 0) throw new InvalidArgumentException('ID kandidat tidak valid.');

        $pdo->beginTransaction();
        $delete = $pdo->prepare('DELETE FROM kandidat WHERE id = ?');
        $delete->execute([$id]);
        if ($delete->rowCount() === 0) throw new InvalidArgumentException('Kandidat tidak ditemukan.');
        sync_ahp_results($pdo);
        $pdo->commit();
        set_flash('success', 'Data kandidat berhasil dihapus dan hasil AHP diperbarui.');
        redirect('pages/kandidat.php');
    }

    if (!in_array($action, ['create', 'update'], true)) throw new InvalidArgumentException('Aksi kandidat tidak dikenal.');

    $rawId = $_POST['id'] ?? 0;
    $id = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
    $id = $id === false ? 0 : $id;
    $rawKode = $_POST['kode'] ?? '';
    $rawNama = $_POST['nama'] ?? '';
    $rawBidang = $_POST['bidang_unggulan'] ?? '';
    if (!is_scalar($rawKode) || !is_scalar($rawNama) || !is_scalar($rawBidang)) {
        throw new InvalidArgumentException('Data kandidat tidak valid. Periksa kembali kode, nama, dan bidang unggulan.');
    }
    $kode = strtoupper(trim((string)$rawKode));
    $nama = trim((string)$rawNama);
    $bidang = trim((string)$rawBidang);
    $textLength = static function (string $value): int {
        if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
        $count = preg_match_all('/./us', $value, $matches);
        return $count === false ? strlen($value) : $count;
    };

    if ($kode === '' || $textLength($kode) > 10) throw new InvalidArgumentException('Kode kandidat wajib diisi dan maksimal 10 karakter.');
    if ($nama === '' || $textLength($nama) > 120) throw new InvalidArgumentException('Nama kandidat wajib diisi dan maksimal 120 karakter.');
    if (!in_array($bidang, $allowedBidang, true)) throw new InvalidArgumentException('Bidang unggulan harus dipilih dari Pemrograman, Multimedia, atau Jaringan.');
    if ($action === 'update' && $id <= 0) throw new InvalidArgumentException('ID kandidat tidak valid untuk diubah.');

    $exists = $pdo->prepare('SELECT 1 FROM kandidat WHERE UPPER(kode) = ? AND id <> ? LIMIT 1');
    $exists->execute([$kode, $action === 'update' ? $id : 0]);
    if ($exists->fetchColumn()) throw new InvalidArgumentException('Kode kandidat sudah digunakan. Gunakan kode yang berbeda.');

    if ($action === 'update') {
        $candidateExists = $pdo->prepare('SELECT 1 FROM kandidat WHERE id = ?');
        $candidateExists->execute([$id]);
        if (!$candidateExists->fetchColumn()) throw new InvalidArgumentException('Kandidat tidak ditemukan.');
    }

    $criteria = fetch_kriteria($pdo);
    if (!$criteria) throw new DomainException('Tambahkan kriteria terlebih dahulu sebelum memasukkan nilai kandidat.');
    $rawScores = $_POST['scores'] ?? null;
    if (!is_array($rawScores) || count($rawScores) !== count($criteria)) {
        throw new InvalidArgumentException('Nilai rata-rata untuk seluruh kriteria wajib diisi.');
    }

    $scores = [];
    foreach ($criteria as $criterion) {
        $criterionId = (int)$criterion['id'];
        if (!array_key_exists($criterionId, $rawScores)) throw new InvalidArgumentException('Nilai ' . $criterion['nama'] . ' wajib diisi.');
        $value = parse_candidate_score($rawScores[$criterionId], (float)$criterion['nilai_maks'], $criterion['nama']);
        if ($value <= 0) throw new InvalidArgumentException('Nilai ' . $criterion['nama'] . ' harus lebih besar dari nol untuk perhitungan matriks rasio.');
        $scores[$criterionId] = $value;
    }

    $pdo->beginTransaction();
    if ($action === 'create') {
        $saveCandidate = $pdo->prepare('INSERT INTO kandidat (kode,nama,bidang_unggulan) VALUES (?,?,?)');
        $saveCandidate->execute([$kode, $nama, $bidang]);
        $id = (int)$pdo->lastInsertId();
    } else {
        $updateCandidate = $pdo->prepare('UPDATE kandidat SET kode=?,nama=?,bidang_unggulan=? WHERE id=?');
        $updateCandidate->execute([$kode, $nama, $bidang, $id]);
    }

    $saveScore = $pdo->prepare('INSERT INTO penilaian_rata_rata (kandidat_id,kriteria_id,nilai) VALUES (?,?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)');
    foreach ($scores as $criterionId => $value) $saveScore->execute([$id, $criterionId, $value]);

    sync_ahp_results($pdo);
    $pdo->commit();
    set_flash('success', 'Data kandidat dan nilai kriteria berhasil disimpan; hasil AHP diperbarui.');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($error instanceof PDOException && (string)$error->getCode() === '23000') {
        set_flash('error', 'Kode kandidat sudah digunakan. Gunakan kode yang berbeda.');
    } elseif ($error instanceof InvalidArgumentException || $error instanceof DomainException) {
        set_flash('error', $error->getMessage());
    } else {
        set_flash('error', 'Data kandidat gagal disimpan dan hasil AHP tidak diperbarui. Periksa konfigurasi database lalu coba lagi.');
    }
}

redirect('pages/kandidat.php');

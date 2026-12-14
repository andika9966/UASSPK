<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

function parse_pair_value(string $raw): float
{
    $error = 'Nilai harus angka antara 1/9 dan 9 (boleh desimal atau pecahan, contoh 0,5848 atau 1/3).';
    $valueText = str_replace(',', '.', trim($raw));
    if ($valueText === '') throw new InvalidArgumentException($error);

    $numberPattern = '(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)';
    if (preg_match('/^' . $numberPattern . '\s*\/\s*' . $numberPattern . '$/', $valueText)) {
        [$numeratorText, $denominatorText] = preg_split('/\s*\/\s*/', $valueText);
        $numerator = (float)$numeratorText;
        $denominator = (float)$denominatorText;
        if ($denominator == 0.0) throw new InvalidArgumentException($error);
        $value = $numerator / $denominator;
    } elseif (preg_match('/^' . $numberPattern . '$/', $valueText)) {
        $value = (float)$valueText;
    } else {
        throw new InvalidArgumentException($error);
    }

    if (!is_finite($value) || $value < (1 / 9 - 1e-6) || $value > 9) {
        throw new InvalidArgumentException($error);
    }

    // Database column DECIMAL(12,6) stores up to six fractional digits.
    return round($value, 6);
}

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pages/perbandingan_ahp.php');
verify_csrf();

$pdo = get_pdo();
$pairs = $_POST['pairs'] ?? [];
$pairError = 'Semua pasangan kriteria wajib diisi.';

try {
    $hasInputFormatColumn = (bool)$pdo->query("SHOW COLUMNS FROM perbandingan_kriteria_admin LIKE 'nilai_input'")->fetch();
    $criteria = fetch_kriteria($pdo);
    $criterionPositions = [];
    foreach ($criteria as $position => $criterion) $criterionPositions[(int)$criterion['id']] = $position;
    $existingPairValues = [];
    foreach ($pdo->query('SELECT kriteria_1_id,kriteria_2_id,nilai FROM perbandingan_kriteria_admin')->fetchAll() as $row) {
        $existingPairValues[(int)$row['kriteria_1_id'] . '_' . (int)$row['kriteria_2_id']] = (string)$row['nilai'];
    }

    $criteriaCount = count($criteria);
    $expectedPairs = intdiv($criteriaCount * ($criteriaCount - 1), 2);
    if (!is_array($pairs) || count($pairs) !== $expectedPairs) throw new InvalidArgumentException($pairError);

    $validatedPairs = [];
    foreach ($pairs as $key => $raw) {
        if (!preg_match('/^(\d+)_(\d+)$/', (string)$key, $matches)) throw new InvalidArgumentException($pairError);
        $firstId = (int)$matches[1];
        $secondId = (int)$matches[2];
        if (!isset($criterionPositions[$firstId], $criterionPositions[$secondId]) || $criterionPositions[$firstId] >= $criterionPositions[$secondId]) {
            throw new InvalidArgumentException($pairError);
        }
        if (!is_string($raw) && !is_numeric($raw)) {
            throw new InvalidArgumentException('Nilai harus angka antara 1/9 dan 9 (boleh desimal atau pecahan, contoh 0,5848 atau 1/3).');
        }
        $rawDisplay = trim((string)$raw);
        $pairKey = $firstId . '_' . $secondId;
        $existingValue = $existingPairValues[$pairKey] ?? null;
        $existingDisplay = $existingValue === null ? null : ((float)$existingValue === 1.0 ? '1' : number_format((float)$existingValue, 4, '.', ''));
        $sameAsDisplayedValue = $existingDisplay !== null
            && str_replace(',', '.', $rawDisplay) === $existingDisplay;
        $numericValue = $sameAsDisplayedValue ? $existingValue : parse_pair_value($rawDisplay);
        $validatedPairs[] = [$firstId, $secondId, $numericValue, $rawDisplay];
    }

    $pdo->beginTransaction();
    $pdo->exec('DELETE FROM perbandingan_kriteria_admin');
    if ($hasInputFormatColumn) {
        $save = $pdo->prepare('INSERT INTO perbandingan_kriteria_admin(kriteria_1_id,kriteria_2_id,nilai,nilai_input) VALUES(?,?,?,?)');
        foreach ($validatedPairs as [$firstId, $secondId, $value, $rawDisplay]) $save->execute([$firstId, $secondId, $value, $rawDisplay]);
    } else {
        $save = $pdo->prepare('INSERT INTO perbandingan_kriteria_admin(kriteria_1_id,kriteria_2_id,nilai) VALUES(?,?,?)');
        foreach ($validatedPairs as [$firstId, $secondId, $value]) $save->execute([$firstId, $secondId, $value]);
    }
    sync_ahp_results($pdo);
    $pdo->commit();
    set_flash($hasInputFormatColumn ? 'success' : 'warning', $hasInputFormatColumn
        ? 'Matriks perbandingan kriteria tersimpan.'
        : 'Matriks numerik tersimpan, tetapi format angka input belum dapat dipertahankan. Jalankan migration penyimpanan format input terlebih dahulu.');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', $error instanceof InvalidArgumentException ? $error->getMessage() : 'Gagal menyimpan matriks. Pastikan migration database sudah dijalankan.');
}

redirect('pages/perbandingan_ahp.php');

<?php
/**
 * Ekspor Laporan Seleksi SPK AHP dalam Format PDF Resmi
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';
require_once __DIR__ . '/../helpers/simple_pdf.php';

require_admin();

$pdo = get_pdo();
$res = sync_ahp_results($pdo);
$ahp = $res['ahp'];
$candidates = $res['candidates'];
$kriteria = $ahp['kriteria'];
$pks = $ahp['pks'];
$pkSummary = get_pk_completion_summary($pdo);

$pdf = new SimpleReportPDF();
$pdf->addHeader();

// 1. Data Kriteria & Bobot
$pdf->addSectionTitle('1. Data Kriteria & Bobot Prioritas AHP');
$critRows = [];
foreach ($kriteria as $idx => $k) {
    $critRows[] = [
        $k['kode'],
        $k['nama'],
        $k['jenis'],
        $k['skala'],
        number_format((float) ($ahp['weights'][$idx] ?? 0.0), 4, ',', '.'),
    ];
}
$pdf->addTable(
    ['Kode', 'Nama Kriteria', 'Jenis', 'Skala', 'Bobot AHP'],
    [55, 190, 80, 90, 96],
    $critRows,
    ['L', 'L', 'L', 'L', 'R']
);

// 2. Hasil Uji Konsistensi
$pdf->addSectionTitle('2. Hasil Pengujian Konsistensi AHP');
$pdf->addParagraph(
    sprintf(
        'Lambda Maks = %s | CI = %s | RI (n=%d) = %s | CR = %s | Status: %s',
        fmt_num($ahp['lambda_max'], 4),
        number_format((float) $ahp['ci'], 4, ',', '.'),
        count($kriteria),
        fmt_num($ahp['ri'], 2),
        number_format((float) $ahp['cr'], 4, ',', '.'),
        $ahp['is_konsisten'] ? 'Konsisten (CR <= 0,10)' : (!$ahp['is_complete'] ? 'Perbandingan Belum Lengkap' : 'Tidak Konsisten (CR > 0,10)')
    )
);
$pdf->addSpace(6);
if (!$ahp['is_complete']) $pdf->addParagraph('Perbandingan kriteria belum lengkap. Ranking belum dihitung.');

// 3. Data Pengambil Keputusan
$pdf->addSectionTitle('3. Data Pengambil Keputusan (PK)');
$pkRows = [];
foreach ($pks as $pk) {
    $pkRows[] = [
        $pk['kode'],
        $pk['nama'],
        $pk['jabatan'],
        $pkSummary[(int) $pk['id']]['status_label'] ?? 'Belum Menilai',
    ];
}
$pdf->addTable(
    ['Kode', 'Nama Pengambil Keputusan', 'Jabatan', 'Status'],
    [40, 190, 165, 116],
    $pkRows,
    ['L', 'L', 'L', 'L'],
    7.6
);

if (!$ahp['is_konsisten']) {
    $pdf->addSectionTitle('4. Hasil Kandidat, Ranking, dan Rekomendasi');
    $pdf->addParagraph($ahp['is_complete']
        ? 'Hasil kandidat, ranking, dan rekomendasi tidak ditampilkan karena matriks AHP tidak konsisten (CR > 0,10). Perbaiki perbandingan kriteria terlebih dahulu.'
        : 'Hasil kandidat, ranking, dan rekomendasi tidak ditampilkan karena perbandingan kriteria belum lengkap.');
} else {
// 4. Rekap Nilai Rata-Rata Kandidat
$pdf->addSectionTitle('4. Rekap Nilai Rata-Rata Kandidat');
$aggHeaders = ['Kode', 'Nama Kandidat'];
$aggWidths = [45, 146];
$aggAlign = ['L', 'L'];
$critColW = count($kriteria) > 0 ? floor(320 / count($kriteria)) : 64;
foreach ($kriteria as $k) {
    $aggHeaders[] = $k['kode'];
    $aggWidths[] = (float) $critColW;
    $aggAlign[] = 'R';
}
$aggRows = [];
foreach ($candidates as $row) {
    $r = [$row['kandidat']['kode'], format_candidate_name($row['kandidat']['nama'])];
    foreach ($kriteria as $k) {
        $r[] = fmt_num($row['avg_per_crit'][(int) $k['id']] ?? 0.0, 4);
    }
    $aggRows[] = $r;
}
$pdf->addTable($aggHeaders, $aggWidths, $aggRows, $aggAlign);

// 5. Ranking & Rekomendasi 3 Terbaik
$pdf->addSectionTitle('5. Ranking Akhir & Rekomendasi Tiga Kandidat Terbaik');
$pdf->addParagraph('Nilai alternatif menggunakan rasio nilai kandidat a_ij = x_i / x_j pada setiap kriteria. Nilai akhir adalah sintesis bobot kriteria dan bobot lokal alternatif.');
$rankRows = [];
foreach ($candidates as $row) {
    $rankRows[] = [
        '#' . $row['peringkat'],
        $row['kandidat']['kode'],
        format_candidate_name($row['kandidat']['nama']),
        $row['kandidat']['bidang_unggulan'],
        number_format((float) $row['nilai_akhir'], 4, ',', '.'),
        $row['status_rekomendasi'],
    ];
}
$pdf->addTable(
    ['Rank', 'Kode', 'Nama Kandidat', 'Bidang', 'Nilai Akhir', 'Status'],
    [42, 46, 155, 92, 78, 98],
    $rankRows,
    ['L', 'L', 'L', 'L', 'R', 'L']
);
}

$pdf->addParagraph('Dokumen ini dihasilkan oleh Sistem Pendukung Keputusan Pemilihan Asisten Laboratorium Komputer (Metode AHP).');
$pdf->output('Laporan_Seleksi_SPK_Asisten_Lab.pdf');

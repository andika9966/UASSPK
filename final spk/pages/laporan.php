<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();

$pdo = get_pdo();
$res = sync_ahp_results($pdo);
$ahp = $res['ahp'];
$candidates = $res['candidates'];
$kriteria = $ahp['kriteria'];
$pks = $ahp['pks'];
$pkSummary = get_pk_completion_summary($pdo);
$top3 = array_values(array_filter($candidates, fn($c) => $c['status_rekomendasi'] === 'Direkomendasikan'));

$kepalaLabNama = 'Indra Dwi Putra, S.Kom., M.Cs.';
foreach ($pks as $pk) {
    if (stripos($pk['jabatan'], 'Kepala Laboratorium') !== false) {
        $kepalaLabNama = $pk['nama'];
        break;
    }
}

$pageTitle = 'Laporan Seleksi';
$headerTitle = 'Laporan Hasil Seleksi';
$activePage = 'laporan';
$mainMaxWidth = 'max-w-5xl';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
        <!-- Action Bar -->
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md no-print">
          <div>
            <h2 class="font-headline text-headline-md text-on-surface" data-design-text-token="headline-md">Pratinjau Laporan Resmi</h2>
            <p class="text-body-md text-on-surface-variant" data-design-text-token="body-md">Dokumen rekapitulasi lengkap seleksi Asisten Laboratorium Komputer.</p>
          </div>
          <div class="flex items-center gap-gutter-sm shrink-0">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-gutter-md py-2.5 rounded border border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low text-label-lg">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
              <span>Cetak Laporan</span>
            </button>
            <a href="<?= e(url('pages/export_pdf.php')) ?>" class="inline-flex items-center gap-2 px-gutter-md py-2.5 rounded bg-secondary text-on-secondary hover:bg-secondary-container text-label-lg">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">picture_as_pdf</span>
              <span>Unduh PDF</span>
            </a>
          </div>
        </section>
        <?php if(!$ahp['is_complete']): ?><div role="status" class="px-gutter-md py-3 rounded-md bg-warning-container text-on-warning-container">Lengkapi seluruh perbandingan kriteria sebelum hasil ranking tersedia.</div><?php elseif(!$ahp['is_konsisten']): ?><div role="alert" class="px-gutter-md py-3 rounded-md bg-error-container text-on-error-container">Matriks tidak konsisten (CR &gt; 0,10). Ranking dan rekomendasi tidak ditampilkan sampai perbandingan diperbaiki.</div><?php endif; ?>

        <!-- Printable Report Sheet -->
        <article id="printable-report" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-lg shadow-sm">
          <!-- Kop / Identitas Sistem -->
          <header class="border-b-2 border-primary pb-gutter-md flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <p class="text-label-md uppercase tracking-wider text-secondary font-semibold">Universitas Negeri Gorontalo • Fakultas Teknik</p>
              <h3 class="font-headline text-headline-md text-primary mt-1">Laporan Seleksi Asisten Laboratorium Komputer</h3>
              <p class="text-body-md text-on-surface-variant">Jurusan Teknik Informatika • Metode Analytical Hierarchy Process (AHP)</p>
            </div>
            <div class="text-left sm:text-right text-body-sm text-on-surface-variant">
              <p><strong class="text-on-surface">Periode Seleksi:</strong> 2025/2026 Ganjil</p>
              <p><strong class="text-on-surface">Pengambil Keputusan:</strong> <?= count($pks) ?> Pejabat Struktural</p>
              <p><strong class="text-on-surface">Status Uji AHP:</strong> <?= $ahp['is_konsisten'] ? 'Konsisten' : (!$ahp['is_complete'] ? 'Belum Lengkap' : 'Tidak Konsisten') ?> (CR = <?= e(fmt_num($ahp['cr'], 4)) ?>)</p>
            </div>
          </header>

          <!-- 1. Data Kriteria & Bobot -->
          <section class="flex flex-col gap-2">
            <h4 class="font-headline text-title-lg text-primary">1. Data Kriteria &amp; Bobot Prioritas AHP</h4>
            <div class="overflow-x-auto border border-outline-variant rounded">
              <table class="w-full text-left border-collapse text-body-sm">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                  <tr>
                    <th class="px-3 py-2 text-label-md">Kode</th>
                    <th class="px-3 py-2 text-label-md">Nama Kriteria</th>
                    <th class="px-3 py-2 text-label-md">Jenis</th>
                    <th class="px-3 py-2 text-label-md">Skala</th>
                    <th class="px-3 py-2 text-right text-label-md">Bobot AHP</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant tabular-nums">
                  <?php foreach ($kriteria as $idx => $k): ?>
                  <tr>
                    <td class="px-3 py-2 font-mono"><?= e($k['kode']) ?></td>
                    <td class="px-3 py-2"><?= e($k['nama']) ?></td>
                    <td class="px-3 py-2"><?= e($k['jenis']) ?></td>
                    <td class="px-3 py-2"><?= e($k['skala']) ?></td>
                    <td class="px-3 py-2 text-right font-mono font-semibold"><?= e(fmt_num($ahp['weights'][$idx] ?? 0.0, 4)) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <!-- 2. Hasil Pengujian Konsistensi AHP -->
          <section class="flex flex-col gap-2">
            <h4 class="font-headline text-title-lg text-primary">2. Hasil Pengujian Konsistensi AHP</h4>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-gutter-md bg-surface-container-low p-gutter-md rounded border border-outline-variant">
              <div><p class="text-label-sm text-on-surface-variant">λ Maksimum</p><p class="font-mono text-title-md text-primary tabular-nums"><?= e(fmt_num($ahp['lambda_max'], 4)) ?></p></div>
              <div><p class="text-label-sm text-on-surface-variant">Consistency Index (CI)</p><p class="font-mono text-title-md text-primary tabular-nums"><?= e(fmt_num($ahp['ci'], 4)) ?></p></div>
              <div><p class="text-label-sm text-on-surface-variant">Random Index (RI, n=<?= count($kriteria) ?>)</p><p class="font-mono text-title-md text-primary tabular-nums"><?= e(fmt_num($ahp['ri'], 2)) ?></p></div>
              <div><p class="text-label-sm text-on-surface-variant">Consistency Ratio (CR)</p><p class="font-mono text-title-md <?= $ahp['is_konsisten'] ? 'text-success' : ($ahp['is_complete'] ? 'text-error' : 'text-warning') ?> tabular-nums"><?= e(fmt_num($ahp['cr'], 4)) ?> (<?= $ahp['is_konsisten'] ? 'Konsisten' : (!$ahp['is_complete'] ? 'Belum Lengkap' : 'Tidak Konsisten') ?>)</p></div>
            </div>
          </section>

          <!-- 3. Data Pengambil Keputusan -->
          <section class="flex flex-col gap-2">
            <h4 class="font-headline text-title-lg text-primary">3. Data Pengambil Keputusan (PK)</h4>
            <div class="overflow-x-auto border border-outline-variant rounded">
              <table class="w-full text-left border-collapse text-body-sm">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                  <tr>
                    <th class="px-3 py-2 text-label-md">Kode</th>
                    <th class="px-3 py-2 text-label-md">Nama Lengkap</th>
                    <th class="px-3 py-2 text-label-md">Jabatan</th>
                    <th class="px-3 py-2 text-label-md">Status Penilaian</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                  <?php foreach ($pks as $pk):
                    $st = $pkSummary[(int) $pk['id']]['status_label'] ?? 'Belum Menilai';
                  ?>
                  <tr>
                    <td class="px-3 py-2 font-mono"><?= e($pk['kode']) ?></td>
                    <td class="px-3 py-2"><?= e($pk['nama']) ?></td>
                    <td class="px-3 py-2"><?= e($pk['jabatan']) ?></td>
                    <td class="px-3 py-2"><?= e($st) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <?php if ($ahp['is_konsisten']): ?>
          <!-- 4. Rekap Penilaian Rata-Rata Kandidat -->
          <section class="flex flex-col gap-2">
            <h4 class="font-headline text-title-lg text-primary">4. Data Kandidat &amp; Rekap Nilai Rata-Rata</h4>
            <div class="overflow-x-auto border border-outline-variant rounded">
              <table class="w-full text-left border-collapse text-body-sm">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                  <tr>
                    <th class="px-3 py-2 text-label-md">Kode</th>
                    <th class="px-3 py-2 text-label-md">Nama Kandidat</th>
                    <th class="px-3 py-2 text-label-md">Bidang</th>
                    <?php foreach ($kriteria as $k): ?>
                    <th class="px-3 py-2 text-right text-label-md"><?= e($k['kode']) ?></th>
                    <?php endforeach; ?>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant tabular-nums">
                  <?php foreach ($candidates as $row): ?>
                  <tr>
                    <td class="px-3 py-2 font-mono"><?= e($row['kandidat']['kode']) ?></td>
                    <td class="px-3 py-2 font-medium"><?= e(format_candidate_name($row['kandidat']['nama'])) ?></td>
                    <td class="px-3 py-2"><?= e($row['kandidat']['bidang_unggulan']) ?></td>
                    <?php foreach ($kriteria as $k): ?>
                    <td class="px-3 py-2 text-right font-mono"><?= e(fmt_num($row['avg_per_crit'][(int) $k['id']] ?? 0.0, 4)) ?></td>
                    <?php endforeach; ?>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <!-- 5. Ranking Akhir & Rekomendasi 3 Terbaik -->
          <section class="flex flex-col gap-2">
            <h4 class="font-headline text-title-lg text-primary">5. Nilai Akhir, Ranking Kandidat &amp; Rekomendasi Tiga Kandidat Terbaik</h4>
            <p class="text-body-sm text-on-surface-variant">Nilai alternatif berasal dari nilai rata-rata lima PK yang dimasukkan Admin. Matriks rasio alternatif menggunakan aij = xi / xj, lalu dinormalisasi untuk memperoleh bobot lokal setiap kriteria.</p>
            <p class="text-body-sm text-on-surface-variant">Nilai akhir dihitung dengan sintesis AHP: Si = Σ(bobot kriteria × bobot lokal alternatif).</p>
            <div class="overflow-x-auto border border-outline-variant rounded">
              <table class="w-full text-left border-collapse text-body-sm">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                  <tr>
                    <th class="px-3 py-2 text-label-md">Peringkat</th>
                    <th class="px-3 py-2 text-label-md">Kode</th>
                    <th class="px-3 py-2 text-label-md">Nama Kandidat</th>
                    <th class="px-3 py-2 text-label-md">Bidang Unggulan</th>
                    <th class="px-3 py-2 text-right text-label-md">Nilai Akhir</th>
                    <th class="px-3 py-2 text-label-md">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant tabular-nums">
                  <?php foreach ($candidates as $row):
                    $isTop = ($row['status_rekomendasi'] === 'Direkomendasikan');
                    $trCls = $row['peringkat'] === 1 ? 'bg-primary-tint/30' : ($isTop ? 'bg-primary-tint/15' : '');
                  ?>
                  <tr class="<?= $trCls ?>">
                    <td class="px-3 py-2 font-semibold <?= $isTop ? 'text-secondary' : '' ?>">#<?= $row['peringkat'] ?></td>
                    <td class="px-3 py-2 font-mono"><?= e($row['kandidat']['kode']) ?></td>
                    <td class="px-3 py-2 <?= $isTop ? 'font-medium' : '' ?>"><?= e(format_candidate_name($row['kandidat']['nama'])) ?></td>
                    <td class="px-3 py-2"><?= e($row['kandidat']['bidang_unggulan']) ?></td>
                    <td class="px-3 py-2 text-right font-mono font-semibold"><?= e(fmt_num($row['nilai_akhir'], 4)) ?></td>
                    <td class="px-3 py-2 <?= $isTop ? 'text-success font-medium' : 'text-on-surface-variant' ?>"><?= e($row['status_rekomendasi']) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <?php if (!empty($top3)): ?>
            <div class="mt-2 p-3 rounded bg-primary-tint/40 border border-outline-variant text-body-sm">
              <strong class="text-primary">Rekomendasi 3 Kandidat Terbaik:</strong>
              <?php
                $names = array_map(fn($r) => '#' . $r['peringkat'] . ' ' . $r['kandidat']['kode'] . ' — ' . format_candidate_name($r['kandidat']['nama']) . ' (' . $r['kandidat']['bidang_unggulan'] . ', Skor ' . fmt_num($r['nilai_akhir'], 4) . ')', $top3);
                echo e(implode(' | ', $names));
              ?>
            </div>
            <?php endif; ?>
          </section>
          <?php else: ?>
          <section role="alert" class="p-gutter-md rounded border border-error/20 bg-error-container text-on-error-container">
            <h4 class="font-headline text-title-lg">Hasil Kandidat Ditahan</h4>
            <p class="text-body-sm mt-1">Perhitungan kandidat, ranking, dan rekomendasi tidak tersedia karena matriks AHP belum konsisten. Perbaiki perbandingan hingga CR ≤ 0,10.</p>
          </section>
          <?php endif; ?>

          <footer class="pt-gutter-md border-t border-outline-variant flex flex-col sm:flex-row justify-between gap-gutter-lg text-body-sm text-on-surface-variant">
            <p>Dokumen ini dicetak secara otomatis melalui Sistem Pendukung Keputusan Pemilihan Asisten Laboratorium Komputer (Metode AHP).</p>
            <div class="sm:text-right shrink-0">
              <p class="text-on-surface font-medium">Mengetahui, Kepala Laboratorium Teknik Informatika</p>
              <p class="mt-8 font-medium text-primary"><?= e($kepalaLabNama) ?></p>
            </div>
          </footer>
        </article>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

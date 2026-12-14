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
$top3 = array_slice($candidates, 0, 3);
if (!$ahp['is_konsisten']) http_response_code(403);

$pageTitle = 'Hasil Ranking';
$headerTitle = 'Hasil Ranking Kandidat';
$activePage = 'ranking';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
        <?php if ($ahp['has_data'] && $ahp['is_complete'] && !$ahp['is_konsisten']): ?>
        <div role="alert" class="px-gutter-md py-3 rounded-md bg-warning-container text-on-warning-container border border-warning/20 text-body-md flex items-center gap-2">
          <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">warning</span>
          <span>Catatan: Consistency Ratio (CR = <span class="font-mono font-semibold"><?= e(fmt_num($ahp['cr'], 4)) ?></span>) melebihi 0,10. Pastikan matriks perbandingan diperbaiki sebelum penetapan hasil akhir.</span>
        </div>
        <?php endif; ?>
        <?php if (!$ahp['is_complete']): ?><div role="status" class="px-gutter-md py-3 rounded-md bg-warning-container text-on-warning-container text-body-md">Lengkapi seluruh perbandingan kriteria sebelum ranking dihitung.</div><?php elseif ($ahp['is_konsisten'] && !$candidates): ?><div role="status" class="px-gutter-md py-3 rounded-md bg-warning-container text-on-warning-container text-body-md">Belum ada nilai kandidat lengkap untuk seluruh kriteria.</div><?php endif; ?>
        <?php if ($ahp['is_konsisten']): ?><p class="px-gutter-md py-3 rounded-md bg-surface-container-low text-body-sm text-on-surface-variant">Nilai alternatif dihitung dari nilai rata-rata lima PK yang dimasukkan Admin. Perbandingan alternatif menggunakan rasio nilai kandidat pada setiap kriteria.</p><?php endif; ?>

        <!-- Ringkasan Bobot Kriteria -->
        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md flex flex-wrap items-center justify-between gap-gutter-md">
          <span class="text-title-md text-on-surface">Bobot Kriteria Aktif:</span>
          <div class="flex flex-wrap items-center gap-gutter-md font-mono text-mono-md tabular-nums">
            <?php foreach ($kriteria as $idx => $k): ?>
            <span class="px-2.5 py-1 rounded bg-surface-container-low"><?= e($k['kode']) ?> <?= e($k['nama']) ?>: <strong class="text-primary"><?= e(fmt_num($ahp['weights'][$idx] ?? 0.0, 4)) ?></strong></span>
            <?php endforeach; ?>
          </div>
        </section>

        <?php if (!$ahp['is_konsisten']): ?>
        <div role="alert" class="px-gutter-md py-3 rounded-md bg-error-container text-on-error-container border border-error/20 text-body-md">Hasil ranking dan rekomendasi dikunci karena matriks belum konsisten. Perbaiki nilai perbandingan AHP hingga CR ≤ 0,10.</div>
        <?php else: ?>

        <!-- Rekomendasi 3 Kandidat Terbaik -->
        <section class="flex flex-col gap-gutter-sm">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h2 class="font-headline text-headline-md text-on-surface" data-design-text-token="headline-md">Rekomendasi Tiga Kandidat Terbaik</h2>
              <p class="text-body-md text-on-surface-variant" data-design-text-token="body-md">Peringkat 1–3 direkomendasikan sebagai Asisten Laboratorium Komputer Jurusan Teknik Informatika.</p>
            </div>
            <a href="<?= e(url('pages/laporan.php')) ?>" class="inline-flex items-center gap-2 px-gutter-md py-2.5 rounded bg-secondary text-on-secondary hover:bg-secondary-container text-label-lg shrink-0">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span>
              <span>Cetak Laporan Akhir</span>
            </a>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg mt-2">
            <?php foreach ($top3 as $row):
              $rank = $row['peringkat'];
              if ($rank === 1):
            ?>
            <article class="bg-primary text-on-primary rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md shadow-sm">
              <header class="flex items-center justify-between">
                <span class="px-3 py-1 rounded-full bg-secondary text-on-secondary text-label-md font-semibold">Peringkat #1</span>
                <span class="material-symbols-outlined text-on-primary-container text-[24px]" aria-hidden="true">workspace_premium</span>
              </header>
              <div>
                <p class="font-mono text-label-md text-on-primary-container">Kode <?= e($row['kandidat']['kode']) ?> • <?= e($row['kandidat']['bidang_unggulan']) ?></p>
                <h3 class="font-headline text-headline-sm text-on-primary mt-0.5" data-design-text-token="headline-sm"><?= e(format_candidate_name($row['kandidat']['nama'])) ?></h3>
              </div>
              <div class="pt-gutter-sm border-t border-primary-container flex items-baseline justify-between">
                <span class="text-body-sm text-on-primary-container">Nilai Akhir AHP</span>
                <span class="font-headline text-headline-md font-mono tabular-nums"><?= e(fmt_num($row['nilai_akhir'], 4)) ?></span>
              </div>
            </article>
            <?php elseif ($rank === 2): ?>
            <article class="bg-surface-container-lowest border-2 border-secondary rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md shadow-sm">
              <header class="flex items-center justify-between">
                <span class="px-3 py-1 rounded-full bg-primary-tint text-secondary text-label-md font-semibold">Peringkat #2</span>
                <span class="material-symbols-outlined text-secondary text-[24px]" aria-hidden="true">military_tech</span>
              </header>
              <div>
                <p class="font-mono text-label-md text-on-surface-variant">Kode <?= e($row['kandidat']['kode']) ?> • <?= e($row['kandidat']['bidang_unggulan']) ?></p>
                <h3 class="font-headline text-headline-sm text-on-surface mt-0.5" data-design-text-token="headline-sm"><?= e(format_candidate_name($row['kandidat']['nama'])) ?></h3>
              </div>
              <div class="pt-gutter-sm border-t border-outline-variant flex items-baseline justify-between">
                <span class="text-body-sm text-on-surface-variant">Nilai Akhir AHP</span>
                <span class="font-headline text-headline-md text-primary font-mono tabular-nums"><?= e(fmt_num($row['nilai_akhir'], 4)) ?></span>
              </div>
            </article>
            <?php else: ?>
            <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md shadow-sm">
              <header class="flex items-center justify-between">
                <span class="px-3 py-1 rounded-full bg-surface-container text-primary text-label-md font-semibold">Peringkat #3</span>
                <span class="material-symbols-outlined text-primary text-[24px]" aria-hidden="true">award_star</span>
              </header>
              <div>
                <p class="font-mono text-label-md text-on-surface-variant">Kode <?= e($row['kandidat']['kode']) ?> • <?= e($row['kandidat']['bidang_unggulan']) ?></p>
                <h3 class="font-headline text-headline-sm text-on-surface mt-0.5" data-design-text-token="headline-sm"><?= e(format_candidate_name($row['kandidat']['nama'])) ?></h3>
              </div>
              <div class="pt-gutter-sm border-t border-outline-variant flex items-baseline justify-between">
                <span class="text-body-sm text-on-surface-variant">Nilai Akhir AHP</span>
                <span class="font-headline text-headline-md text-primary font-mono tabular-nums"><?= e(fmt_num($row['nilai_akhir'], 4)) ?></span>
              </div>
            </article>
            <?php endif; endforeach; ?>
          </div>
        </section>

        <!-- Tabel Ranking Lengkap -->
        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead class="bg-surface-container-low border-b border-outline-variant">
                <tr>
                  <th class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase">Peringkat</th>
                  <th class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase">Kode Kandidat</th>
                  <th class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase">Nama Kandidat</th>
                  <th class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase">Bidang Unggulan</th>
                  <th class="px-gutter-md py-3 text-right text-label-md text-on-surface-variant uppercase">Nilai Akhir</th>
                  <th class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant tabular-nums">
                <?php foreach ($candidates as $row):
                  $rank = $row['peringkat'];
                  $isTop = ($row['status_rekomendasi'] === 'Direkomendasikan');
                  $trCls = $rank === 1 ? 'bg-primary-tint/40' : ($isTop ? 'bg-primary-tint/20' : '');
                  $rankCls = $isTop ? 'text-secondary' : 'text-on-surface-variant';
                  $valCls = $rank === 1 ? 'font-semibold text-secondary' : ($isTop ? 'font-semibold text-primary' : 'text-on-surface-variant');
                  $badgeCls = $isTop ? 'bg-success-container text-on-success-container' : 'bg-surface-container text-on-surface-variant';
                ?>
                <tr class="<?= $trCls ?>">
                  <td class="px-gutter-md py-3.5 font-headline text-title-md <?= $rankCls ?>">#<?= $rank ?></td>
                  <td class="px-gutter-md py-3.5 font-mono text-mono-md text-primary"><?= e($row['kandidat']['kode']) ?></td>
                  <td class="px-gutter-md py-3.5 text-body-md <?= $isTop ? 'font-semibold' : '' ?>"><?= e(format_candidate_name($row['kandidat']['nama'])) ?></td>
                  <td class="px-gutter-md py-3.5 text-body-md text-on-surface-variant"><?= e($row['kandidat']['bidang_unggulan']) ?></td>
                  <td class="px-gutter-md py-3.5 text-right font-mono text-mono-md <?= $valCls ?>"><?= e(fmt_num($row['nilai_akhir'], 4)) ?></td>
                  <td class="px-gutter-md py-3.5"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?= $badgeCls ?> text-label-md"><?= e($row['status_rekomendasi']) ?></span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
        <?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

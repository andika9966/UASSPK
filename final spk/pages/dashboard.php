<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();

$pdo = get_pdo();
$ahp = compute_aggregated_ahp($pdo);
$candidateWarning = '';
$candidates = [];
if ($ahp['is_konsisten']) {
    try {
        $candidates = compute_candidate_aggregation($pdo, $ahp['kriteria'], $ahp['weights']);
    } catch (DomainException $e) {
        $candidateWarning = $e->getMessage();
    }
}

$totalKandidat = count(fetch_kandidat($pdo));
$totalKriteria = count($ahp['kriteria']);
$top3 = array_slice($candidates, 0, 3);

$pageTitle = 'Dashboard';
$headerTitle = 'Dashboard Utama';
$activePage = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
        <!-- Compact Welcome Header -->
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-1">
          <div>
            <h2 class="font-headline text-headline-md text-on-surface" data-design-text-token="headline-md">Selamat Datang, Admin</h2>
            <p class="text-body-sm text-on-surface-variant" data-design-text-token="body-sm">
              Ringkasan seleksi Asisten Laboratorium Komputer (Metode AHP).
            </p>
          </div>
        </section>

        <!-- 4 Stat Cards -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-gutter-md">
          <article data-component-id="card-elevated" data-component-type="card" data-component-variant="elevated" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md shadow-sm flex items-center justify-between gap-gutter-sm">
            <div class="min-w-0">
              <h3 class="font-title text-label-md text-on-surface-variant" data-design-text-token="label-md">Total Kandidat</h3>
              <p class="font-headline text-headline-lg text-primary tabular-nums mt-0.5" data-design-text-token="headline-lg"><?= $totalKandidat ?></p>
            </div>
            <div class="w-10 h-10 rounded-md bg-primary-tint text-secondary flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">groups</span>
            </div>
          </article>

          <article data-component-id="card-elevated-2" data-component-type="card" data-component-variant="elevated" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md shadow-sm flex items-center justify-between gap-gutter-sm">
            <div class="min-w-0">
              <h3 class="font-title text-label-md text-on-surface-variant" data-design-text-token="label-md">Total Kriteria</h3>
              <p class="font-headline text-headline-lg text-primary tabular-nums mt-0.5" data-design-text-token="headline-lg"><?= $totalKriteria ?></p>
            </div>
            <div class="w-10 h-10 rounded-md bg-primary-tint text-secondary flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">tune</span>
            </div>
          </article>

          <article data-component-id="card-elevated-3" data-component-type="card" data-component-variant="elevated" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md shadow-sm flex items-center justify-between gap-gutter-sm">
            <div class="min-w-0">
              <h3 class="font-title text-label-md text-on-surface-variant" data-design-text-token="label-md">Status AHP</h3>
              <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                <?php if (!$ahp['has_data']): ?>
                <span role="status" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-warning-container text-on-warning-container">
                  <span class="w-1.5 h-1.5 rounded-full bg-warning" aria-hidden="true"></span>
                  <span class="text-label-md">Belum Ada Data</span>
                </span>
                <?php elseif ($ahp['is_konsisten']): ?>
                <span role="status" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-success-container text-on-success-container">
                  <span class="w-1.5 h-1.5 rounded-full bg-success" aria-hidden="true"></span>
                  <span class="text-label-md">Konsisten</span>
                </span>
                <span class="font-mono text-mono-md text-on-surface-variant tabular-nums whitespace-nowrap">CR <?= e(fmt_num($ahp['cr'], 4)) ?></span>
                <?php else: ?>
                <span role="status" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container">
                  <span class="w-1.5 h-1.5 rounded-full bg-error" aria-hidden="true"></span>
                  <span class="text-label-md">Tidak Konsisten</span>
                </span>
                <span class="font-mono text-mono-md text-error tabular-nums whitespace-nowrap">CR <?= e(fmt_num($ahp['cr'], 4)) ?></span>
                <?php endif; ?>
              </div>
            </div>
            <div class="w-10 h-10 rounded-md <?= $ahp['is_konsisten'] ? 'bg-success-container text-success' : 'bg-warning-container text-warning' ?> flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?= $ahp['is_konsisten'] ? 'verified' : 'warning' ?></span>
            </div>
          </article>
        </section>

        <?php if (!$ahp['is_konsisten']): ?>
        <div role="alert" class="px-gutter-md py-3 rounded-md bg-error-container text-on-error-container border border-error/20 text-body-md">
          <p><?= $ahp['is_complete'] ? 'Matriks AHP tidak konsisten (CR > 0,10). Perbaiki perbandingan kriteria untuk menampilkan hasil ranking dan rekomendasi.' : 'Lengkapi seluruh perbandingan kriteria agar konsistensi AHP dapat dihitung. Ranking dan rekomendasi belum tersedia.' ?>
          <a href="<?= e(url('pages/perbandingan_ahp.php')) ?>" class="underline font-semibold">Perbaiki matriks AHP</a></p>
          <?php if ($ahp['is_complete']): ?><p class="mt-2 text-body-sm">Bobot kriteria saat ini: <?php foreach ($ahp['kriteria'] as $idx => $criterion): ?><?= $idx ? ' · ' : '' ?><?= e($criterion['kode']) ?> <?= e(fmt_num($ahp['weights'][$idx] ?? 0.0, 4)) ?><?php endforeach; ?></p><?php endif; ?>
        </div>
        <?php else: ?>
        <!-- Chart + Top 3 Candidates -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-md">
          <!-- Grafik Ringkasan Penilaian -->
          <article class="lg:col-span-7 bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-md">
            <header class="flex items-center justify-between gap-gutter-md">
              <h3 class="font-headline text-title-lg text-on-surface" data-design-text-token="title-lg">Grafik Ringkasan Penilaian</h3>
              <a href="<?= e(url('pages/hasil_ranking.php')) ?>" class="text-label-md text-secondary hover:underline shrink-0" data-design-text-token="label-md">Detail →</a>
            </header>

            <div class="flex flex-col gap-3">
              <?php if (empty($candidates)): ?>
              <p class="text-body-sm text-on-surface-variant"><?= $candidateWarning !== '' ? e($candidateWarning) : (!$ahp['is_complete'] ? 'Lengkapi matriks perbandingan kriteria dan nilai rata-rata kandidat untuk melihat hasil.' : 'Belum ada data nilai lengkap untuk seluruh kandidat.') ?></p>
              <?php else: ?>
              <?php foreach ($candidates as $idx => $row):
                $pct = max(0, min(100, $row['nilai_akhir'] * 100));
                $barClass = $idx < 3 ? 'bg-secondary' : 'bg-primary-container/60';
                $scoreClass = $idx < 3 ? 'text-primary' : 'text-on-surface-variant';
              ?>
              <div class="flex flex-col gap-1">
                <div class="flex items-center justify-between text-body-sm">
                  <span class="font-medium text-on-surface"><span class="font-mono text-primary"><?= e($row['kandidat']['kode']) ?></span> — <?= e(format_candidate_name($row['kandidat']['nama'])) ?></span>
                  <span class="font-mono font-semibold <?= $scoreClass ?> text-mono-md tabular-nums"><?= e(fmt_num($row['nilai_akhir'], 4)) ?></span>
                </div>
                <div class="h-2.5 rounded-full bg-surface-container overflow-hidden">
                  <div class="h-2.5 rounded-full <?= $barClass ?>" style="width: <?= number_format($pct, 2, '.', '') ?>%"></div>
                </div>
              </div>
              <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </article>

          <!-- Ringkasan 3 Kandidat Nilai Tertinggi -->
          <article class="lg:col-span-5 bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-md">
            <header>
              <h3 class="font-headline text-title-lg text-on-surface" data-design-text-token="title-lg">3 Kandidat Nilai Tertinggi</h3>
            </header>

            <div class="flex flex-col gap-2.5">
              <?php if (empty($top3)): ?>
              <p class="text-body-sm text-on-surface-variant"><?= $candidateWarning !== '' ? e($candidateWarning) : 'Lengkapi matriks kriteria dan nilai rata-rata kandidat untuk melihat rekomendasi.' ?></p>
              <?php else: ?>
              <?php foreach ($top3 as $idx => $row):
                $rank = $row['peringkat'];
                $isFirst = ($rank === 1);
                $cardCls = $isFirst
                  ? 'p-3 rounded-md bg-primary-tint/50 border border-outline-variant flex items-center justify-between gap-3'
                  : 'p-3 rounded-md bg-surface-container-low border border-outline-variant flex items-center justify-between gap-3';
                $badgeCls = $isFirst
                  ? 'w-7 h-7 rounded-full bg-secondary text-on-secondary font-headline text-label-md flex items-center justify-center shrink-0'
                  : 'w-7 h-7 rounded-full bg-primary-container text-on-primary font-headline text-label-md flex items-center justify-center shrink-0';
                $valCls = $isFirst
                  ? 'font-mono text-title-md text-secondary tabular-nums shrink-0'
                  : 'font-mono text-title-md text-primary tabular-nums shrink-0';
              ?>
              <div class="<?= $cardCls ?>">
                <div class="flex items-center gap-3 min-w-0">
                  <span class="<?= $badgeCls ?>">#<?= $rank ?></span>
                  <div class="min-w-0">
                    <p class="text-label-lg text-on-surface truncate"><?= e(format_candidate_name($row['kandidat']['nama'])) ?></p>
                    <p class="text-body-sm text-on-surface-variant"><?= e($row['kandidat']['bidang_unggulan']) ?></p>
                  </div>
                </div>
                <span class="<?= $valCls ?>"><?= e(fmt_num($row['nilai_akhir'], 4)) ?></span>
              </div>
              <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </article>
        </section>

        <!-- Tabel Kandidat -->
        <section class="flex flex-col gap-gutter-sm">
          <div class="flex items-center justify-between">
            <h3 class="font-headline text-title-lg text-on-surface" data-design-text-token="title-lg">Daftar Kandidat &amp; Ringkasan Ranking</h3>
            <a href="<?= e(url('pages/kandidat.php')) ?>" class="text-label-md text-secondary hover:underline" data-design-text-token="label-md">Kelola →</a>
          </div>
          <div data-component-id="table-standard" data-component-type="table" data-component-variant="standard" class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                  <tr>
                    <th scope="col" class="px-gutter-md py-2.5 text-label-md text-on-surface-variant uppercase tracking-wider">Peringkat</th>
                    <th scope="col" class="px-gutter-md py-2.5 text-label-md text-on-surface-variant uppercase tracking-wider">Kode</th>
                    <th scope="col" class="px-gutter-md py-2.5 text-label-md text-on-surface-variant uppercase tracking-wider">Nama Kandidat</th>
                    <th scope="col" class="px-gutter-md py-2.5 text-label-md text-on-surface-variant uppercase tracking-wider">Bidang</th>
                    <th scope="col" class="px-gutter-md py-2.5 text-right text-label-md text-on-surface-variant uppercase tracking-wider">Nilai Akhir</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                  <?php foreach ($candidates as $row): ?>
                  <tr class="hover:bg-surface-container-low/60">
                    <td class="px-gutter-md py-2.5 font-headline text-title-md <?= $row['peringkat'] <= 3 ? 'text-secondary' : 'text-on-surface-variant' ?>">#<?= $row['peringkat'] ?></td>
                    <td class="px-gutter-md py-2.5 font-mono text-mono-md text-primary"><?= e($row['kandidat']['kode']) ?></td>
                    <td class="px-gutter-md py-2.5 text-body-md font-medium text-on-surface"><?= e(format_candidate_name($row['kandidat']['nama'])) ?></td>
                    <td class="px-gutter-md py-2.5 text-body-md text-on-surface-variant"><?= e($row['kandidat']['bidang_unggulan']) ?></td>
                    <td class="px-gutter-md py-2.5 text-right font-mono text-mono-md text-primary tabular-nums"><?= e(fmt_num($row['nilai_akhir'], 4)) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>
        <?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

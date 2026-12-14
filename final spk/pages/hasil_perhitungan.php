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
$alternativeAnalysis = $res['alternative_analysis'];
$kriteria = $ahp['kriteria'];
$n = count($kriteria);

$pageTitle = 'Hasil Perhitungan AHP';
$headerTitle = 'Hasil Perhitungan AHP';
$activePage = 'perhitungan';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
        <?php if ($ahp['has_data'] && $ahp['is_complete'] && !$ahp['is_konsisten']): ?>
        <div role="alert" class="px-gutter-md py-3 rounded-md bg-error-container text-on-error-container border border-error/20 text-body-md flex items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">error</span>
            <span>
              <strong>Peringatan: Matriks Tidak Konsisten!</strong>
              Nilai CR = <span class="font-mono font-semibold"><?= e(fmt_num($ahp['cr'], 4)) ?></span> (&gt; 0,10). Silakan perbaiki perbandingan berpasangan pada halaman Perbandingan AHP.
            </span>
          </div>
          <a href="<?= e(url('pages/perbandingan_ahp.php')) ?>" class="px-3 py-1.5 rounded bg-error text-on-error text-label-md shrink-0">Perbaiki Sekarang</a>
        </div>
        <?php elseif (!$ahp['is_complete']): ?>
        <div role="status" class="px-gutter-md py-3 rounded-md bg-warning-container text-on-warning-container border border-warning/20 text-body-md">Perbandingan kriteria belum lengkap. Lengkapi seluruh pasangan untuk menguji CR dan menampilkan hasil kandidat.</div>
        <?php endif; ?>

        <p class="px-gutter-md py-3 rounded-md bg-surface-container-low text-body-sm text-on-surface-variant">Nilai kandidat yang digunakan dalam perhitungan merupakan hasil rata-rata penilaian lima pengambil keputusan yang telah dimasukkan oleh Admin.</p>

        <!-- Consistency Metrics -->
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter-md">
          <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md">
            <p class="text-label-md text-on-surface-variant" data-design-text-token="label-md">Lambda Maksimum (lambda max)</p>
            <p class="font-headline text-headline-md text-primary font-mono tabular-nums mt-1" data-design-text-token="headline-md"><?= e(fmt_num($ahp['lambda_max'],4)) ?></p>
            <p class="text-body-sm text-on-surface-variant mt-1">Nilai eigen utama matriks (n = <?= $n ?>)</p>
          </article>
          <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md">
            <p class="text-label-md text-on-surface-variant" data-design-text-token="label-md">Consistency Index (CI)</p>
            <p class="font-headline text-headline-md text-primary font-mono tabular-nums mt-1" data-design-text-token="headline-md"><?= e(fmt_num($ahp['ci'],4)) ?></p>
            <p class="text-body-sm text-on-surface-variant mt-1">Rumus: (lambda max - n) / (n - 1)</p>
          </article>
          <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md">
            <p class="text-label-md text-on-surface-variant" data-design-text-token="label-md">Consistency Ratio (CR)</p>
            <p class="font-headline text-headline-md <?= $ahp['is_konsisten'] ? 'text-secondary' : 'text-error' ?> font-mono tabular-nums mt-1" data-design-text-token="headline-md"><?= e(fmt_num($ahp['cr'],4)) ?></p>
            <p class="text-body-sm text-on-surface-variant mt-1">Menggunakan RI = <?= e(fmt_num($ahp['ri'], 2)) ?> (<?= $n ?> kriteria)</p>
          </article>
          <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md flex flex-col justify-between">
            <p class="text-label-md text-on-surface-variant" data-design-text-token="label-md">Status Konsistensi</p>
            <div class="my-1">
              <?php if (!$ahp['has_data']): ?>
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-warning-container text-on-warning-container text-label-md">
                <span class="w-2 h-2 rounded-full bg-warning" aria-hidden="true"></span>
                Belum Ada Data
              </span>
              <?php elseif ($ahp['is_konsisten']): ?>
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-success-container text-on-success-container text-label-md">
                <span class="w-2 h-2 rounded-full bg-success" aria-hidden="true"></span>
                Konsisten (CR &lt;= 0,10)
              </span>
              <?php else: ?>
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-error-container text-on-error-container text-label-md">
                <span class="w-2 h-2 rounded-full bg-error" aria-hidden="true"></span>
                Tidak Konsisten (CR &gt; 0,10)
              </span>
              <?php endif; ?>
            </div>
            <p class="text-body-sm text-on-surface-variant">Tidak konsisten jika CR &gt; 0,10</p>
          </article>
        </section>

        <!-- Matriks Perbandingan + Bobot Prioritas -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg">
          <article class="lg:col-span-7 bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
            <div class="flex items-center justify-between gap-2">
              <h2 class="font-headline text-headline-sm text-on-surface" data-design-text-token="headline-sm">Matriks Perbandingan Kriteria</h2>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-center border-collapse">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                  <tr>
                    <th class="px-3 py-2.5 text-left text-label-md text-on-surface-variant">Kriteria</th>
                    <?php foreach ($kriteria as $k): ?>
                    <th class="px-3 py-2.5 text-label-md font-mono text-primary"><?= e($k['kode']) ?></th>
                    <?php endforeach; ?>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant font-mono text-mono-md tabular-nums">
                  <?php for ($i = 0; $i < $n; $i++): ?>
                  <tr>
                    <th class="px-3 py-2.5 text-left text-primary whitespace-nowrap"><?= e($kriteria[$i]['kode']) ?> (<?= e($kriteria[$i]['nama']) ?>)</th>
                    <?php for ($j = 0; $j < $n; $j++): ?>
                    <td class="px-3 py-2.5"><?= e(fmt_num($ahp['agg_matrix'][$i][$j]??1.0,4)) ?></td>
                    <?php endfor; ?>
                  </tr>
                  <?php endfor; ?>
                  <tr class="bg-surface-container-low font-semibold">
                    <th class="px-3 py-2.5 text-left text-on-surface-variant">Jumlah Kolom</th>
                    <?php for ($j = 0; $j < $n; $j++): ?>
                    <td class="px-3 py-2.5 text-primary"><?= e(fmt_num($ahp['col_sums'][$j]??0.0,4)) ?></td>
                    <?php endfor; ?>
                  </tr>
                </tbody>
              </table>
            </div>
          </article>

          <article class="lg:col-span-5 bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
            <h2 class="font-headline text-headline-sm text-on-surface" data-design-text-token="headline-sm">Bobot Prioritas Kriteria</h2>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                  <tr>
                    <th class="px-3 py-2.5 text-label-md text-on-surface-variant">Kriteria</th>
                    <th class="px-3 py-2.5 text-right text-label-md text-on-surface-variant">Bobot</th>
                    <th class="px-3 py-2.5 text-right text-label-md text-on-surface-variant">Persentase</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant tabular-nums">
                  <?php
                  $sumW = 0.0;
                  foreach ($kriteria as $idx => $k):
                    $w = $ahp['weights'][$idx] ?? 0.0;
                    $sumW += $w;
                  ?>
                  <tr>
                    <td class="px-3 py-2.5 text-body-md font-medium"><span class="font-mono text-primary"><?= e($k['kode']) ?></span> <?= e($k['nama']) ?></td>
                    <td class="px-3 py-2.5 text-right font-mono text-mono-md <?= $idx === 0 ? 'text-secondary' : 'text-primary' ?> font-semibold"><?= e(fmt_num($w,4)) ?></td>
                    <td class="px-3 py-2.5 text-right font-mono text-mono-md"><?= e(fmt_pct($w,4)) ?><div class="mt-1 h-2 rounded bg-surface-container"><div class="h-2 rounded bg-secondary" style="width: <?= e((string)max(0,min(100,$w*100))) ?>%"></div></div></td>
                  </tr>
                  <?php endforeach; ?>
                  <tr class="bg-surface-container-low font-semibold">
                    <td class="px-3 py-2 text-body-sm text-on-surface-variant">Total Bobot</td>
                    <td class="px-3 py-2 text-right font-mono text-mono-md text-primary"><?= e(fmt_num($sumW,4)) ?></td>
                    <td class="px-3 py-2 text-right font-mono text-mono-md text-primary"><?= e(fmt_pct($sumW,4)) ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </article>
        </section>

        <!-- Matriks Normalisasi & Vektor Konsistensi (Transparansi Verifikasi Manual) -->
        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h2 class="font-headline text-headline-sm text-on-surface" data-design-text-token="headline-sm">Matriks Normalisasi &amp; Vektor Konsistensi</h2>
              <p class="text-body-sm text-on-surface-variant">Normalisasi: a'ij = aij / jumlah kolom j. Wi = jumlah nilai normalisasi baris i / n. A &times; W menghasilkan Aw; lambda_i = Aw_i / Wi.</p>
            </div>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-center border-collapse">
              <thead class="bg-surface-container-low border-b border-outline-variant">
                <tr>
                  <th class="px-3 py-2.5 text-left text-label-md text-on-surface-variant">Kriteria</th>
                  <?php foreach ($kriteria as $k): ?>
                  <th class="px-3 py-2.5 text-label-md font-mono text-primary"><?= e($k['kode']) ?></th>
                  <?php endforeach; ?>
                  <th class="px-3 py-2.5 text-right text-label-md text-secondary">Vektor Prioritas (W)</th>
                  <th class="px-3 py-2.5 text-right text-label-md text-on-surface-variant">A &times; W</th>
                  <th class="px-3 py-2.5 text-right text-label-md text-primary">(A &times; W) / W</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant font-mono text-mono-md tabular-nums">
                <?php for ($i = 0; $i < $n; $i++): ?>
                <tr>
                  <th class="px-3 py-2.5 text-left text-primary"><?= e($kriteria[$i]['kode']) ?></th>
                  <?php for ($j = 0; $j < $n; $j++): ?>
                  <td class="px-3 py-2.5"><?= e(fmt_num($ahp['norm_matrix'][$i][$j]??0.0,4)) ?></td>
                  <?php endfor; ?>
                  <td class="px-3 py-2.5 text-right font-semibold text-secondary"><?= e(fmt_num($ahp['weights'][$i]??0.0,4)) ?></td>
                  <td class="px-3 py-2.5 text-right"><?= e(fmt_num($ahp['weighted_sum'][$i]??0.0,4)) ?></td>
                  <td class="px-3 py-2.5 text-right text-primary font-semibold"><?= e(fmt_num($ahp['consistency_vec'][$i]??0.0,4)) ?></td>
                </tr>
                <?php endfor; ?>
                <tr class="bg-surface-container-low font-semibold"><th class="px-3 py-2.5 text-left text-on-surface-variant">Jumlah Kolom</th><?php for($j=0;$j<$n;$j++): $normalizedColumnTotal=0.;for($i=0;$i<$n;$i++)$normalizedColumnTotal+=$ahp['norm_matrix'][$i][$j]??0.; ?><td class="px-3 py-2.5"><?= e(fmt_num($normalizedColumnTotal,4)) ?></td><?php endfor; ?><td colspan="3"></td></tr>
              </tbody>
            </table>
          </div>
        </section>

        <?php if ($ahp['is_konsisten']): ?>
        <!-- Matriks perbandingan alternatif AHP -->
        <section class="flex flex-col gap-gutter-md">
          <div><h2 class="font-headline text-headline-sm text-on-surface">Matriks Perbandingan Alternatif per Kriteria</h2><p class="text-body-sm text-on-surface-variant">Nilai rata-rata kandidat dibandingkan dengan aij = xi / xj, lalu kolom dinormalisasi. Bobot lokal dihitung dari rata-rata setiap baris.</p></div>
          <?php $matrixCandidates=$alternativeAnalysis['candidate_order']??array_column($candidates,'kandidat');foreach($kriteria as $crit):$cid=(int)$crit['id']; ?>
          <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm"><h3 class="font-headline text-title-md text-primary"><?= e($crit['kode']) ?> &mdash; <?= e($crit['nama']) ?></h3><div class="grid grid-cols-1 xl:grid-cols-2 gap-gutter-md">
            <?php foreach([['Matriks Rasio (xi/xj)','matrices'],['Matriks Normalisasi','norm_matrices']] as [$matrixTitle,$matrixKey]):$matrix=$alternativeAnalysis[$matrixKey][$cid]??[]; ?>
            <div class="overflow-x-auto"><p class="text-label-md text-on-surface-variant mb-1"><?= e($matrixTitle) ?></p><table class="w-full text-center border-collapse text-body-sm"><thead class="bg-surface-container-low"><tr><th class="px-2 py-2 text-left">Kandidat</th><?php foreach($matrixCandidates as $candidate): ?><th class="px-2 py-2 font-mono"><?= e($candidate['kode']) ?></th><?php endforeach; ?><th class="px-2 py-2"><?= $matrixKey==='matrices'?'Jumlah Baris':'Bobot Lokal' ?></th></tr></thead><tbody class="divide-y divide-outline-variant font-mono tabular-nums">
              <?php foreach($matrixCandidates as $i=>$candidate): ?><tr><th class="px-2 py-2 text-left text-primary"><?= e($candidate['kode']) ?></th><?php foreach($matrixCandidates as $j=>$_): ?><td class="px-2 py-2"><?= e(fmt_num($matrix[$i][$j]??0.,4)) ?></td><?php endforeach; ?><td class="px-2 py-2 font-semibold text-secondary"><?= $matrixKey==='matrices'?e(fmt_num(array_sum($matrix[$i]??[]),4)):e(fmt_num($alternativeAnalysis['local_weights'][$cid][$i]??0.,4)) ?></td></tr><?php endforeach; ?>
              <?php if($matrixKey==='matrices'): ?><tr class="bg-surface-container-low"><th class="px-2 py-2 text-left">Jumlah Kolom</th><?php foreach($matrixCandidates as $j=>$_): ?><td class="px-2 py-2 font-semibold"><?= e(fmt_num($alternativeAnalysis['col_sums'][$cid][$j]??0.,4)) ?></td><?php endforeach; ?><td></td></tr><?php endif; ?>
            </tbody></table></div><?php endforeach; ?></div></article><?php endforeach; ?>
        </section>

        <!-- Sintesis bobot lokal alternatif dan nilai akhir -->
        <section class="flex flex-col gap-gutter-sm">
          <div class="flex items-center justify-between">
            <div>
              <h2 class="font-headline text-headline-sm text-on-surface">Bobot Lokal Alternatif, Sintesis, dan Ranking AHP</h2>
              <p class="text-body-sm text-on-surface-variant">Bobot lokal tiap kriteria dikalikan bobot kriterianya, kemudian dijumlahkan menjadi nilai akhir.</p>
            </div>
            <a href="<?= e(url('pages/hasil_ranking.php')) ?>" class="text-label-md text-secondary hover:underline shrink-0">Lihat Hasil Ranking &rarr;</a>
          </div>
          <div class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden shadow-sm">
            <div class="px-gutter-md py-3 border-b border-outline-variant bg-surface-container-low text-body-sm text-on-surface-variant">Setiap kolom kriteria merangkum nilai rata-rata, bobot lokal, dan kontribusinya terhadap nilai akhir.</div>
            <div class="overflow-x-auto">
              <table class="w-full min-w-[1050px] text-left border-collapse">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                  <tr>
                    <th class="px-4 py-3 text-center text-label-md text-on-surface-variant uppercase w-16">Rank</th>
                    <th class="px-4 py-3 text-left text-label-md text-on-surface-variant uppercase min-w-[190px]">Kandidat</th>
                    <?php foreach ($kriteria as $crit): ?>
                    <th class="px-3 py-3 text-center text-label-md text-primary uppercase min-w-[150px]"><?= e($crit['kode']) ?> &middot; <?= e($crit['nama']) ?></th>
                    <?php endforeach; ?>
                    <th class="px-4 py-3 text-right text-label-md text-secondary uppercase min-w-[125px]">Nilai Akhir</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant tabular-nums">
                  <?php foreach ($candidates as $row): ?>
                  <tr class="hover:bg-primary-tint/20 <?= ((int)$row['peringkat'] <= 3) ? 'bg-primary-tint/10' : '' ?>">
                    <td class="px-4 py-3 text-center"><span class="inline-flex items-center justify-center w-8 h-8 rounded-full <?= (int)$row['peringkat'] === 1 ? 'bg-secondary text-on-secondary' : 'bg-surface-container text-primary' ?> font-semibold">#<?= (int)$row['peringkat'] ?></span></td>
                    <td class="px-4 py-3"><span class="block text-body-sm font-medium text-on-surface"><?= e(format_candidate_name($row['kandidat']['nama'])) ?></span></td>
                    <?php foreach ($kriteria as $crit):
                      $cid = (int) $crit['id'];
                      $avgVal = $row['avg_per_crit'][$cid] ?? 0.0;
                    ?>
                    <td class="px-3 py-3 text-center">
                      <span class="block font-mono text-mono-md font-semibold text-on-surface"><?= e(fmt_num($avgVal, 4)) ?></span>
                      <span class="block text-label-sm text-on-surface-variant">Lokal <?= e(fmt_num($row['local_weights'][$cid] ?? 0.0, 4)) ?></span>
                      <span class="block text-label-sm text-secondary">Kontribusi <?= e(fmt_num($row['weighted_per_crit'][$cid] ?? 0.0, 4)) ?></span>
                    </td>
                    <?php endforeach; ?>
                    <td class="px-4 py-3 text-right"><span class="font-mono text-title-md font-bold text-secondary"><?= e(fmt_num($row['nilai_akhir'], 4)) ?></span></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>
        <?php else: ?>
        <div role="alert" class="px-gutter-md py-3 rounded-md bg-error-container text-on-error-container border border-error/20 text-body-md">
          <?= $ahp['is_complete'] ? 'Matriks AHP tidak konsisten. Perbaiki perbandingan kriteria sampai CR ≤ 0,10 untuk menampilkan perhitungan kandidat, ranking, dan rekomendasi.' : 'Perbandingan kriteria belum lengkap. Lengkapi seluruh pasangan sebelum hasil kandidat, ranking, dan rekomendasi ditampilkan.' ?>
        </div>
        <?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

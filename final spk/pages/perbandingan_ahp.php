<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';
require_admin();
$pdo=get_pdo();$kriteria=fetch_kriteria($pdo);$ahp=compute_aggregated_ahp($pdo);$pairs=[];
$hasInputFormatColumn=(bool)$pdo->query("SHOW COLUMNS FROM perbandingan_kriteria_admin LIKE 'nilai_input'")->fetch();
$pairRows=$pdo->query('SELECT kriteria_1_id,kriteria_2_id,nilai FROM perbandingan_kriteria_admin')->fetchAll();
foreach($pairRows as $row)$pairs[(int)$row['kriteria_1_id'].'_'.(int)$row['kriteria_2_id']]=(float)$row['nilai'];
$pageTitle='Perbandingan Kriteria AHP';$headerTitle='Perbandingan Kriteria AHP';$activePage='perbandingan';
require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/sidebar.php';
?>
<section class="flex flex-col gap-gutter-md">
  <?php if(!$hasInputFormatColumn): ?><div role="status" class="px-gutter-md py-3 rounded-md bg-warning-container text-on-warning-container text-body-sm">Database belum memiliki kolom penyimpanan format input. Jalankan migration <code>database/migration_20261213_preserve_pair_input_format.sql</code> agar nol desimal yang diketik tetap tampil setelah halaman dimuat ulang.</div><?php endif; ?>
  <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div><p class="text-label-md uppercase tracking-wide text-secondary">Tahap 1 - Bobot kriteria</p><h2 class="font-headline text-headline-md text-on-surface mt-1">Perbandingan berpasangan</h2><p class="text-body-md text-on-surface-variant mt-1 max-w-3xl">Admin menginput satu matriks gabungan hasil kuesioner tiga narasumber (Kepala Laboratorium, Laboran, dan Kaprodi PTI). Ketua Jurusan mengikuti Kepala Laboratorium. Penggabungan dilakukan di luar sistem menggunakan rata-rata geometrik.</p></div>
    <span class="inline-flex items-center gap-2 self-start sm:self-auto px-3 py-2 rounded-full <?= $ahp['is_complete']?'bg-success-container text-on-success-container':'bg-warning-container text-on-warning-container' ?> text-label-md"><span class="w-2 h-2 rounded-full <?= $ahp['is_complete']?'bg-success':'bg-warning' ?>"></span><?= (int)$ahp['filled_pairs'] ?> dari <?= (int)$ahp['expected_pairs'] ?> pasangan terisi</span>
  </div>
  <div class="grid grid-cols-1 xl:grid-cols-12 gap-gutter-md items-start">
    <article class="xl:col-span-9 bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden shadow-sm">
      <header class="px-gutter-md py-gutter-md border-b border-outline-variant flex items-center justify-between gap-3"><div><h3 class="font-headline text-title-lg text-on-surface">Matriks Perbandingan Kriteria</h3><p class="text-body-sm text-on-surface-variant mt-0.5">Masukkan nilai perbandingan berupa angka desimal atau pecahan. Contoh: 0,584804, 0,405480, atau 1/3. Nilai pada segitiga bawah dihitung otomatis sebagai kebalikan.</p></div><span class="hidden sm:inline-flex px-2.5 py-1 rounded bg-primary-tint text-primary text-label-sm"><?= count($kriteria) ?> kriteria - <?= (int)$ahp['expected_pairs'] ?> pasangan</span></header>
      <form id="comparison-form" method="post" action="<?= e(url('process/perbandingan_action.php')) ?>"><?= csrf_field() ?><div class="overflow-x-auto"><table class="w-full min-w-[760px] text-center border-collapse"><thead><tr class="bg-surface-container-low border-b border-outline-variant"><th class="px-4 py-3 text-left text-label-md text-on-surface-variant">Kriteria</th><?php foreach($kriteria as $criterion): ?><th class="px-3 py-3 text-label-md text-primary"><span class="block font-mono"><?= e($criterion['kode']) ?></span><span class="block mt-0.5"><?= e($criterion['nama']) ?></span></th><?php endforeach; ?></tr></thead><tbody class="divide-y divide-outline-variant">
        <?php foreach($kriteria as $i=>$rowCriterion): ?><tr class="hover:bg-surface-container-low/60"><th scope="row" class="px-4 py-3 text-left whitespace-nowrap bg-surface-container-low/40"><span class="font-mono text-mono-md text-primary"><?= e($rowCriterion['kode']) ?></span><span class="text-body-sm text-on-surface ml-1"><?= e($rowCriterion['nama']) ?></span></th>
        <?php foreach($kriteria as $j=>$columnCriterion): if($i===$j): ?><td class="px-3 py-3"><span class="inline-flex w-10 h-9 items-center justify-center rounded-md bg-surface-container text-on-surface-variant font-mono">1</span></td>
        <?php elseif($i<$j): $pairKey=(int)$rowCriterion['id'].'_'.(int)$columnCriterion['id'];$currentValue=(float)($pairs[$pairKey]??1.);$displayValue=$currentValue===1.0?'1':number_format($currentValue,4,',',''); ?>
        <td class="px-2 py-2"><label class="sr-only" for="pair-<?= $pairKey ?>"><?= e($rowCriterion['nama'].' dibandingkan dengan '.$columnCriterion['nama']) ?></label><input type="text" inputmode="decimal" id="pair-<?= $pairKey ?>" name="pairs[<?= $pairKey ?>]" value="<?= e($displayValue) ?>" required class="pair-input w-full min-w-[116px] rounded-md border border-outline-variant bg-white px-2 py-2 text-body-sm font-mono text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20"></td>
        <?php else: $reverseKey=(int)$columnCriterion['id'].'_'.(int)$rowCriterion['id'];$storedValue=(float)($pairs[$reverseKey]??0);$reciprocal=$storedValue>0?1/$storedValue:1.; ?><td class="px-3 py-3 font-mono text-mono-md text-on-surface-variant bg-surface-container-low/30"><?= e(number_format($reciprocal,4,',','')) ?></td><?php endif; endforeach; ?></tr><?php endforeach; ?>
      </tbody></table></div><footer class="px-gutter-md py-3 border-t border-outline-variant bg-surface-container-low/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"><p class="text-body-sm text-on-surface-variant">Nilai 1 berarti kedua kriteria sama penting. Nilai pecahan berarti kriteria pada baris kurang penting.</p><button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-md bg-secondary text-on-secondary hover:bg-secondary-container text-label-lg"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>Simpan Matriks</button></footer></form>
    </article>
    <aside class="xl:col-span-3 flex flex-col gap-gutter-md">
      <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md"><h3 class="font-headline text-title-lg text-on-surface">Panduan input</h3><p class="mt-3 text-body-sm text-on-surface-variant">Masukkan angka desimal, misalnya 0,584804 atau 0,405480, atau pecahan seperti 1/3. Nilai harus berada antara 1/9 dan 9.</p></article>
      <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md"><div class="flex items-start justify-between gap-2"><div><p class="text-label-md uppercase tracking-wide text-on-surface-variant">Konsistensi matriks</p><p class="font-mono text-headline-md text-primary mt-1">CR <?= $ahp['is_complete']?e(fmt_num($ahp['cr'],4)):'—' ?></p></div><span class="material-symbols-outlined <?= $ahp['is_konsisten']?'text-success':'text-warning' ?>" aria-hidden="true"><?= $ahp['is_konsisten']?'verified':'pending' ?></span></div><div class="grid grid-cols-2 gap-2 mt-3"><div class="rounded-md bg-surface-container-low p-2"><p class="text-label-sm text-on-surface-variant">Lambda Max</p><p class="font-mono text-mono-md font-semibold mt-1"><?= $ahp['is_complete']?e(fmt_num($ahp['lambda_max'],4)):'—' ?></p></div><div class="rounded-md bg-surface-container-low p-2"><p class="text-label-sm text-on-surface-variant">CI - RI</p><p class="font-mono text-mono-md font-semibold mt-1"><?= $ahp['is_complete']?e(fmt_num($ahp['ci'],4)).' - 1,12':'— - 1,12' ?></p></div></div><p class="mt-3 text-body-sm <?= $ahp['is_konsisten']?'text-success':'text-on-surface-variant' ?>"><?= $ahp['is_konsisten']?'Matriks konsisten (CR <= 0,10).':($ahp['is_complete']?'CR harus <= 0,10. Tinjau kembali nilai perbandingan.':'Lengkapi semua pasangan untuk menghitung konsistensi.') ?></p></article>
      <article class="bg-primary text-on-primary rounded-lg p-gutter-md"><h3 class="font-headline text-title-lg">Bobot prioritas</h3><?php if($ahp['is_complete']): ?><div class="mt-3 flex flex-col gap-2"><?php foreach($kriteria as $i=>$criterion):$weight=(float)($ahp['weights'][$i]??0); ?><div><div class="flex justify-between gap-2 text-body-sm"><span><?= e($criterion['kode'].' · '.$criterion['nama']) ?></span><span class="font-mono font-semibold"><?= e(fmt_pct($weight,4)) ?></span></div><div class="h-1.5 rounded-full bg-white/20 mt-1 overflow-hidden"><div class="h-full rounded-full bg-secondary-container" style="width:<?= e((string)max(0,min(100,$weight*100))) ?>%"></div></div></div><?php endforeach; ?></div><?php else: ?><p class="mt-3 text-body-sm text-on-primary-container">Bobot prioritas akan ditampilkan setelah semua pasangan perbandingan diisi.</p><?php endif; ?></article>
    </aside>
  </div>
</section>
<script>
document.getElementById('comparison-form').addEventListener('submit', function (event) {
  const errorMessage = 'Nilai harus angka antara 1/9 dan 9 (boleh desimal atau pecahan, contoh 0,5848 atau 1/3).';
  let firstInvalid = null;
  this.querySelectorAll('.pair-input').forEach(function (input) {
    const raw = input.value.trim().replace(/,/g, '.');
    let value = NaN;
    if (/^(?:\d+(?:\.\d*)?|\.\d+)\s*\/\s*(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw)) {
      const parts = raw.split('/').map(part => Number(part.trim()));
      if (parts[1] !== 0) value = parts[0] / parts[1];
    } else if (/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw)) {
      value = Number(raw);
    }
    const valid = Number.isFinite(value) && value >= (1 / 9 - 1e-6) && value <= 9;
    input.setCustomValidity(valid ? '' : errorMessage);
    if (!valid && firstInvalid === null) firstInvalid = input;
  });
  if (firstInvalid) {
    event.preventDefault();
    firstInvalid.reportValidity();
  }
});
</script>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();

$pdo = get_pdo();
$kandidatList = fetch_kandidat($pdo);
$kriteriaList = fetch_kriteria($pdo);
$scoreRows = $pdo->query('SELECT kandidat_id,kriteria_id,nilai FROM penilaian_rata_rata')->fetchAll();
$scoresByCandidate = [];
foreach ($scoreRows as $scoreRow) $scoresByCandidate[(int)$scoreRow['kandidat_id']][(int)$scoreRow['kriteria_id']] = (float)$scoreRow['nilai'];

$pageTitle = 'Data Kandidat';
$headerTitle = 'Data Kandidat';
$activePage = 'kandidat';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
          <div>
            <h2 class="font-headline text-headline-md text-on-surface" data-design-text-token="headline-md">Daftar Kandidat Asisten Laboratorium</h2>
            <p class="text-body-md text-on-surface-variant mt-1" data-design-text-token="body-md">
              Bidang unggulan hanya berfungsi sebagai informasi profil kandidat dan bukan merupakan kriteria perhitungan AHP.
            </p>
          </div>
          <button data-component-id="button-with-icon" data-component-type="button" data-component-variant="with-icon" type="button" onclick="openAddKandidatModal()" class="inline-flex items-center justify-center gap-gutter-sm px-gutter-md py-2.5 rounded bg-secondary text-on-secondary text-label-lg hover:bg-secondary-container transition-colors duration-state-change shrink-0">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
            <span data-design-text-token="label-lg">Tambah Kandidat</span>
          </button>
        </section>

        <div data-component-id="table-interactive" data-component-type="table" data-component-variant="interactive" class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead class="bg-surface-container-low border-b border-outline-variant">
                <tr>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Kode Kandidat</th>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Nama Kandidat</th>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Bidang Unggulan</th>
                  <th scope="col" class="px-gutter-md py-3 text-right text-label-md text-on-surface-variant uppercase tracking-wider">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant">
                <?php if (empty($kandidatList)): ?>
                <tr>
                  <td colspan="4" class="px-gutter-md py-6 text-center text-body-md text-on-surface-variant">Belum ada data kandidat.</td>
                </tr>
                <?php else: ?>
                <?php foreach ($kandidatList as $k):
                  $bidang = $k['bidang_unggulan'];
                  $bCls = 'bg-primary-tint text-primary';
                  if ($bidang === 'Multimedia') {
                      $bCls = 'bg-secondary-tint text-secondary';
                  } elseif ($bidang === 'Jaringan') {
                      $bCls = 'bg-info-container text-on-info-container';
                  }
                ?>
                <tr class="hover:bg-surface-container-low/60">
                  <td class="px-gutter-md py-3.5 font-mono text-mono-md text-primary"><?= e($k['kode']) ?></td>
                  <td class="px-gutter-md py-3.5 text-body-md font-medium text-on-surface"><?= e(format_candidate_name($k['nama'])) ?></td>
                  <td class="px-gutter-md py-3.5"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?= $bCls ?> text-label-md"><?= e($bidang) ?></span></td>
                  <td class="px-gutter-md py-3.5 text-right">
                    <div class="inline-flex items-center gap-1">
                      <button type="button"
                        onclick='openEditKandidatModal(<?= json_encode([
                          "id" => (int)$k["id"],
                          "kode" => $k["kode"],
                          "nama" => $k["nama"],
                          "bidang_unggulan" => $k["bidang_unggulan"],
                          "scores" => $scoresByCandidate[(int)$k["id"]] ?? [],
                        ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                        aria-label="Edit <?= e($k['kode']) ?>"
                        class="w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-secondary inline-flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">edit</span>
                      </button>
                      <button type="button"
                        onclick='openDeleteModal(<?= (int)$k["id"] ?>, <?= json_encode($k["kode"] . " — " . $k["nama"], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                        aria-label="Hapus <?= e($k['kode']) ?>"
                        class="w-8 h-8 rounded text-on-surface-variant hover:bg-error-container hover:text-error inline-flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">delete</span>
                      </button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

  <!-- Modal Tambah/Edit Kandidat -->
    <dialog id="kandidat-modal" data-component-id="modal-standard" data-component-type="modal" data-component-variant="standard" class="rounded-lg bg-surface-container-lowest border border-outline-variant p-0 w-full max-w-3xl shadow-xl backdrop:bg-scrim/50">
    <header class="px-gutter-lg py-gutter-md border-b border-outline-variant flex items-start justify-between gap-gutter-md">
      <div>
        <h2 id="kandidat-modal-title" class="font-headline text-headline-sm text-on-surface">Tambah Kandidat</h2>
        <p class="text-body-sm text-on-surface-variant mt-0.5">Masukkan profil kandidat dan nilai rata-rata setiap kriteria yang telah disepakati lima PK.</p>
      </div>
      <button type="button" onclick="document.getElementById('kandidat-modal').close()" aria-label="Tutup dialog" class="w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container flex items-center justify-center"><span class="material-symbols-outlined text-[20px]">close</span></button>
    </header>
    <form method="POST" action="<?= e(url('process/kandidat_action.php')) ?>" class="p-gutter-lg flex flex-col gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="action" id="cand-action" value="create">
      <input type="hidden" name="id" id="cand-id" value="">

      <label class="flex flex-col gap-1.5">
        <span class="text-label-md text-on-surface">Kode Kandidat</span>
        <input type="text" name="kode" id="cand-kode" required maxlength="10" placeholder="A6" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md font-mono focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
      </label>
      <fieldset class="border border-outline-variant rounded-md p-gutter-md">
        <legend class="px-1 text-label-md text-on-surface">Nilai rata-rata dari lima PK</legend>
        <p class="text-body-sm text-on-surface-variant mb-gutter-sm">Masukkan nilai rata-rata setiap kriteria (total nilai PK dibagi 5).</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-gutter-md">
          <?php foreach ($kriteriaList as $criterion): $cid=(int)$criterion['id']; ?>
          <label class="flex flex-col gap-1.5">
            <span class="text-label-md text-on-surface"><?= e($criterion['kode'].' · '.$criterion['nama']) ?></span>
            <input type="number" name="scores[<?= $cid ?>]" min="0.01" max="<?= e((string)$criterion['nilai_maks']) ?>" step="0.01" required class="cand-score px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md font-mono focus:border-secondary focus:outline-none" placeholder="Nilai rata-rata">
          </label>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <label class="flex flex-col gap-1.5">
        <span class="text-label-md text-on-surface">Nama Kandidat</span>
        <input type="text" name="nama" id="cand-nama" required maxlength="120" placeholder="Masukkan nama lengkap" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
      </label>
      <label class="flex flex-col gap-1.5">
        <span class="text-label-md text-on-surface">Bidang Unggulan (Informasi Non-Kriteria)</span>
        <select name="bidang_unggulan" id="cand-bidang" required class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
          <option value="Pemrograman">Pemrograman</option>
          <option value="Multimedia">Multimedia</option>
          <option value="Jaringan">Jaringan</option>
        </select>
      </label>
      <footer class="pt-gutter-md border-t border-outline-variant flex items-center justify-end gap-gutter-sm">
        <button type="button" onclick="document.getElementById('kandidat-modal').close()" class="px-gutter-md py-2 rounded border border-outline-variant bg-surface-container-lowest text-on-surface text-label-lg">Batal</button>
        <button type="submit" class="px-gutter-md py-2 rounded bg-secondary text-on-secondary text-label-lg">Simpan Kandidat</button>
      </footer>
    </form>
  </dialog>

  <!-- Modal Konfirmasi Hapus -->
  <dialog id="delete-modal" role="alertdialog" data-component-id="modal-alert" data-component-type="modal" data-component-variant="alert" class="rounded-lg bg-surface-container-lowest border border-outline-variant p-0 w-full max-w-md shadow-xl backdrop:bg-scrim/50">
    <header class="px-gutter-lg pt-gutter-lg pb-gutter-sm flex items-center gap-gutter-md">
      <div class="w-10 h-10 rounded-full bg-error-container text-on-error-container flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]">warning</span></div>
      <h2 class="font-headline text-headline-sm text-on-surface">Konfirmasi Hapus</h2>
    </header>
    <form method="POST" action="<?= e(url('process/kandidat_action.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="delete-id" value="">
      <div class="px-gutter-lg pb-gutter-lg">
        <p id="delete-modal-text" class="text-body-md text-on-surface-variant">Apakah Anda yakin ingin menghapus kandidat ini?</p>
      </div>
      <footer class="px-gutter-lg py-gutter-md bg-surface-container-low border-t border-outline-variant flex items-center justify-end gap-gutter-sm">
        <button type="button" onclick="document.getElementById('delete-modal').close()" class="px-gutter-md py-2 rounded border border-outline-variant bg-surface-container-lowest text-on-surface text-label-lg">Batal</button>
        <button type="submit" class="px-gutter-md py-2 rounded bg-error text-on-error text-label-lg">Hapus Data</button>
      </footer>
    </form>
  </dialog>

  <script>
    function openAddKandidatModal() {
      document.getElementById('kandidat-modal-title').textContent = 'Tambah Kandidat';
      document.getElementById('cand-action').value = 'create';
      document.getElementById('cand-id').value = '';
      document.getElementById('cand-kode').value = '';
      document.getElementById('cand-nama').value = '';
      document.getElementById('cand-bidang').value = 'Pemrograman';
      document.querySelectorAll('.cand-score').forEach(input => input.value = '');
      document.getElementById('kandidat-modal').showModal();
    }
    function openEditKandidatModal(data) {
      document.getElementById('kandidat-modal-title').textContent = 'Edit Kandidat ' + data.kode;
      document.getElementById('cand-action').value = 'update';
      document.getElementById('cand-id').value = data.id;
      document.getElementById('cand-kode').value = data.kode;
      document.getElementById('cand-nama').value = data.nama;
      document.getElementById('cand-bidang').value = data.bidang_unggulan;
      document.querySelectorAll('.cand-score').forEach(input => input.value = data.scores && data.scores[input.name.match(/\d+/)[0]] !== undefined ? data.scores[input.name.match(/\d+/)[0]] : '');
      document.getElementById('kandidat-modal').showModal();
    }
    function openDeleteModal(id, name) {
      document.getElementById('delete-id').value = id;
      document.getElementById('delete-modal-text').textContent = 'Apakah Anda yakin ingin menghapus kandidat ' + name + '? Seluruh nilai kandidat ini akan ikut terhapus.';
      document.getElementById('delete-modal').showModal();
    }
  </script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();

$pdo = get_pdo();
$kriteriaList = fetch_kriteria($pdo);

$pageTitle = 'Data Kriteria';
$headerTitle = 'Data Kriteria';
$activePage = 'kriteria';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
          <div>
            <h2 class="font-headline text-headline-md text-on-surface" data-design-text-token="headline-md">Kelola Kriteria Penilaian (C1–C<?= count($kriteriaList) ?>)</h2>
            <p class="text-body-md text-on-surface-variant mt-1" data-design-text-token="body-md">
              Kriteria utama penilaian calon asisten laboratorium dengan tipe Benefit dan skala penilaian terstandar.
            </p>
          </div>
          <button data-component-id="button-with-icon" data-component-type="button" data-component-variant="with-icon" type="button" onclick="openAddKriteriaModal()" class="inline-flex items-center justify-center gap-gutter-sm px-gutter-md py-2.5 rounded bg-secondary text-on-secondary text-label-lg hover:bg-secondary-container transition-colors duration-state-change shrink-0">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
            <span data-design-text-token="label-lg">Tambah Kriteria</span>
          </button>
        </section>

        <!-- Criteria Table -->
        <div data-component-id="table-interactive" data-component-type="table" data-component-variant="interactive" class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead class="bg-surface-container-low border-b border-outline-variant">
                <tr>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Kode</th>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Nama Kriteria</th>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Jenis</th>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Skala</th>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Keterangan</th>
                  <th scope="col" class="px-gutter-md py-3 text-right text-label-md text-on-surface-variant uppercase tracking-wider">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant">
                <?php if (empty($kriteriaList)): ?>
                <tr>
                  <td colspan="6" class="px-gutter-md py-6 text-center text-body-md text-on-surface-variant">Belum ada data kriteria.</td>
                </tr>
                <?php else: ?>
                <?php foreach ($kriteriaList as $k):
                  $jenisBadge = ($k['jenis'] === 'Benefit')
                    ? 'bg-info-container text-on-info-container'
                    : 'bg-warning-container text-on-warning-container';
                ?>
                <tr class="hover:bg-surface-container-low/60">
                  <td class="px-gutter-md py-3.5 font-mono text-mono-md text-primary"><?= e($k['kode']) ?></td>
                  <td class="px-gutter-md py-3.5 text-body-md font-medium text-on-surface"><?= e($k['nama']) ?></td>
                  <td class="px-gutter-md py-3.5"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?= $jenisBadge ?> text-label-md"><?= e($k['jenis']) ?></span></td>
                  <td class="px-gutter-md py-3.5 text-body-md text-on-surface tabular-nums"><?= e($k['skala']) ?></td>
                  <td class="px-gutter-md py-3.5 text-body-md text-on-surface-variant"><?= e($k['keterangan']) ?></td>
                  <td class="px-gutter-md py-3.5 text-right">
                    <div class="inline-flex items-center gap-1">
                      <button type="button"
                        onclick='openEditKriteriaModal(<?= json_encode([
                          "id" => (int)$k["id"],
                          "kode" => $k["kode"],
                          "nama" => $k["nama"],
                          "jenis" => $k["jenis"],
                          "skala" => $k["skala"],
                          "nilai_maks" => (float)$k["nilai_maks"],
                          "keterangan" => $k["keterangan"] ?? "",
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

  <!-- Modal Tambah/Edit Kriteria -->
  <dialog id="form-modal" data-component-id="modal-standard" data-component-type="modal" data-component-variant="standard" class="rounded-lg bg-surface-container-lowest border border-outline-variant p-0 w-full max-w-lg shadow-xl backdrop:bg-scrim/50">
    <header class="px-gutter-lg py-gutter-md border-b border-outline-variant flex items-start justify-between gap-gutter-md">
      <div>
        <h2 id="form-modal-title" class="font-headline text-headline-sm text-on-surface">Tambah Kriteria</h2>
        <p class="text-body-sm text-on-surface-variant mt-0.5">Pastikan kode dan skala kriteria sesuai ketentuan AHP.</p>
      </div>
      <button type="button" onclick="document.getElementById('form-modal').close()" aria-label="Tutup dialog" class="w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </header>
    <form method="POST" action="<?= e(url('process/kriteria_action.php')) ?>" class="p-gutter-lg flex flex-col gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="action" id="k-action" value="create">
      <input type="hidden" name="id" id="k-id" value="">

      <div class="grid grid-cols-2 gap-gutter-md">
        <label class="flex flex-col gap-1.5">
          <span class="text-label-md text-on-surface">Kode Kriteria</span>
          <input type="text" name="kode" id="k-kode" required maxlength="10" placeholder="C6" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md font-mono focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
        </label>
        <label class="flex flex-col gap-1.5">
          <span class="text-label-md text-on-surface">Jenis</span>
          <select name="jenis" id="k-jenis" required class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
            <option value="Benefit">Benefit</option>
            <option value="Cost">Cost</option>
          </select>
        </label>
      </div>
      <label class="flex flex-col gap-1.5">
        <span class="text-label-md text-on-surface">Nama Kriteria</span>
        <input type="text" name="nama" id="k-nama" required maxlength="100" placeholder="Contoh: Skill" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
      </label>
      <div class="grid grid-cols-2 gap-gutter-md">
        <label class="flex flex-col gap-1.5">
          <span class="text-label-md text-on-surface">Skala Penilaian</span>
          <input type="text" name="skala" id="k-skala" required maxlength="30" value="0–100" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
        </label>
        <label class="flex flex-col gap-1.5">
          <span class="text-label-md text-on-surface">Nilai Maksimal Skala</span>
          <input type="number" name="nilai_maks" id="k-nilai-maks" required min="0.01" step="0.01" value="100" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md font-mono focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
        </label>
      </div>
      <label class="flex flex-col gap-1.5">
        <span class="text-label-md text-on-surface">Keterangan</span>
        <textarea name="keterangan" id="k-keterangan" rows="2" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary"></textarea>
      </label>
      <footer class="pt-gutter-md border-t border-outline-variant flex items-center justify-end gap-gutter-sm">
        <button type="button" onclick="document.getElementById('form-modal').close()" class="px-gutter-md py-2 rounded border border-outline-variant bg-surface-container-lowest text-on-surface text-label-lg">Batal</button>
        <button type="submit" class="px-gutter-md py-2 rounded bg-secondary text-on-secondary text-label-lg">Simpan Kriteria</button>
      </footer>
    </form>
  </dialog>

  <!-- Modal Konfirmasi Hapus -->
  <dialog id="delete-modal" role="alertdialog" data-component-id="modal-alert" data-component-type="modal" data-component-variant="alert" class="rounded-lg bg-surface-container-lowest border border-outline-variant p-0 w-full max-w-md shadow-xl backdrop:bg-scrim/50">
    <header class="px-gutter-lg pt-gutter-lg pb-gutter-sm flex items-center gap-gutter-md">
      <div class="w-10 h-10 rounded-full bg-error-container text-on-error-container flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">warning</span>
      </div>
      <h2 class="font-headline text-headline-sm text-on-surface">Konfirmasi Hapus</h2>
    </header>
    <form method="POST" action="<?= e(url('process/kriteria_action.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="delete-id" value="">
      <div class="px-gutter-lg pb-gutter-lg">
        <p id="delete-modal-text" class="text-body-md text-on-surface-variant">Apakah Anda yakin ingin menghapus data kriteria ini?</p>
      </div>
      <footer class="px-gutter-lg py-gutter-md bg-surface-container-low border-t border-outline-variant flex items-center justify-end gap-gutter-sm">
        <button type="button" onclick="document.getElementById('delete-modal').close()" class="px-gutter-md py-2 rounded border border-outline-variant bg-surface-container-lowest text-on-surface text-label-lg">Batal</button>
        <button type="submit" class="px-gutter-md py-2 rounded bg-error text-on-error text-label-lg">Hapus Data</button>
      </footer>
    </form>
  </dialog>

  <script>
    function openAddKriteriaModal() {
      document.getElementById('form-modal-title').textContent = 'Tambah Kriteria';
      document.getElementById('k-action').value = 'create';
      document.getElementById('k-id').value = '';
      document.getElementById('k-kode').value = '';
      document.getElementById('k-nama').value = '';
      document.getElementById('k-jenis').value = 'Benefit';
      document.getElementById('k-skala').value = '0–100';
      document.getElementById('k-nilai-maks').value = '100';
      document.getElementById('k-keterangan').value = '';
      document.getElementById('form-modal').showModal();
    }
    function openEditKriteriaModal(data) {
      document.getElementById('form-modal-title').textContent = 'Edit Kriteria ' + data.kode + ' — ' + data.nama;
      document.getElementById('k-action').value = 'update';
      document.getElementById('k-id').value = data.id;
      document.getElementById('k-kode').value = data.kode;
      document.getElementById('k-nama').value = data.nama;
      document.getElementById('k-jenis').value = data.jenis;
      document.getElementById('k-skala').value = data.skala;
      document.getElementById('k-nilai-maks').value = data.nilai_maks;
      document.getElementById('k-keterangan').value = data.keterangan;
      document.getElementById('form-modal').showModal();
    }
    function openDeleteModal(id, name) {
      document.getElementById('delete-id').value = id;
      document.getElementById('delete-modal-text').textContent = 'Apakah Anda yakin ingin menghapus kriteria ' + name + '? Seluruh nilai terkait kriteria ini juga akan terhapus.';
      document.getElementById('delete-modal').showModal();
    }
  </script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

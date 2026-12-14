<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();

$pdo = get_pdo();
$pks = fetch_pk($pdo);
$pkSummary = get_pk_completion_summary($pdo);

$pageTitle = 'Data Pengambil Keputusan';
$headerTitle = 'Data Pengambil Keputusan';
$activePage = 'pk';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
          <div>
            <h2 class="font-headline text-headline-md text-on-surface" data-design-text-token="headline-md">Pengambil Keputusan (<?= count($pks) ?> PK)</h2>
            <p class="text-body-md text-on-surface-variant mt-1" data-design-text-token="body-md">
              Lima PK melakukan penilaian di luar sistem. Admin memasukkan nilai rata-rata dan satu matriks perbandingan kriteria.
            </p>
          </div>
          <button data-component-id="button-with-icon" data-component-type="button" data-component-variant="with-icon" type="button" onclick="openAddPkModal()" class="inline-flex items-center justify-center gap-gutter-sm px-gutter-md py-2.5 rounded bg-secondary text-on-secondary text-label-lg hover:bg-secondary-container transition-colors duration-state-change shrink-0">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
            <span data-design-text-token="label-lg">Tambah PK</span>
          </button>
        </section>

        <div data-component-id="table-interactive" data-component-type="table" data-component-variant="interactive" class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead class="bg-surface-container-low border-b border-outline-variant">
                <tr>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Kode / Nomor</th>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Nama Pengambil Keputusan</th>
                  <th scope="col" class="px-gutter-md py-3 text-label-md text-on-surface-variant uppercase tracking-wider">Jabatan</th>
                  <th scope="col" class="px-gutter-md py-3 min-w-[200px] text-label-md text-on-surface-variant uppercase tracking-wider">Status Penilaian</th>
                  <th scope="col" class="px-gutter-md py-3 text-right text-label-md text-on-surface-variant uppercase tracking-wider">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant">
                <?php if (empty($pks)): ?>
                <tr>
                  <td colspan="5" class="px-gutter-md py-6 text-center text-body-md text-on-surface-variant">Belum ada data pengambil keputusan.</td>
                </tr>
                <?php else: ?>
                <?php foreach ($pks as $idx => $pk):
                  $pkId = (int) $pk['id'];
                  $sum = $pkSummary[$pkId] ?? ['status_label' => 'Belum Menilai', 'badge_variant' => 'warning', 'pairs_filled' => 0, 'pairs_expected' => 10, 'scores_filled' => 0, 'scores_expected' => 25];
                  $isSuccess = ($sum['badge_variant'] === 'success');
                  $badgeCls = $isSuccess ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container';
                  $dotCls = $isSuccess ? 'bg-success' : 'bg-warning';
                ?>
                <tr class="hover:bg-surface-container-low/60">
                  <td class="px-gutter-md py-3.5 font-mono text-mono-md text-primary tabular-nums"><?= e($pk['kode']) ?></td>
                  <td class="px-gutter-md py-3.5 text-body-md font-medium text-on-surface"><?= e($pk['nama']) ?></td>
                  <td class="px-gutter-md py-3.5 text-body-md text-on-surface-variant"><?= e($pk['jabatan']) ?></td>
                  <td class="px-gutter-md py-3.5 min-w-[200px]">
                    <div class="flex flex-col gap-1 items-start">
                      <span role="status" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full <?= $badgeCls ?> text-label-sm">
                        <span class="w-1.5 h-1.5 rounded-full <?= $dotCls ?> shrink-0" aria-hidden="true"></span>
                        <span><?= e($sum['status_label']) ?></span>
                      </span>
                      <span class="text-body-sm text-on-surface-variant font-mono tabular-nums">
                        Penilaian dilakukan di luar sistem
                      </span>
                    </div>
                  </td>
                  <td class="px-gutter-md py-3.5 text-right">
                    <div class="inline-flex items-center gap-1">
                      <button type="button"
                        onclick='openEditPkModal(<?= json_encode([
                          "id" => $pkId,
                          "kode" => $pk["kode"],
                          "nama" => $pk["nama"],
                          "jabatan" => $pk["jabatan"],
                        ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                        aria-label="Edit <?= e($pk['kode']) ?>"
                        class="w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-secondary inline-flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">edit</span>
                      </button>
                      <button type="button"
                        onclick='openDeleteModal(<?= $pkId ?>, <?= json_encode($pk["kode"] . " — " . $pk["jabatan"], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                        aria-label="Hapus <?= e($pk['kode']) ?>"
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

  <!-- Modal Tambah/Edit PK -->
  <dialog id="pk-modal" data-component-id="modal-standard" data-component-type="modal" data-component-variant="standard" class="rounded-lg bg-surface-container-lowest border border-outline-variant p-0 w-full max-w-lg shadow-xl backdrop:bg-scrim/50">
    <header class="px-gutter-lg py-gutter-md border-b border-outline-variant flex items-start justify-between gap-gutter-md">
      <div>
        <h2 id="pk-modal-title" class="font-headline text-headline-sm text-on-surface">Tambah Pengambil Keputusan</h2>
        <p class="text-body-sm text-on-surface-variant mt-0.5">Identitas PK digunakan untuk memisahkan hasil penilaian setiap penilai.</p>
      </div>
      <button type="button" onclick="document.getElementById('pk-modal').close()" aria-label="Tutup dialog" class="w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container flex items-center justify-center"><span class="material-symbols-outlined text-[20px]">close</span></button>
    </header>
    <form method="POST" action="<?= e(url('process/pk_action.php')) ?>" class="p-gutter-lg flex flex-col gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="action" id="pk-action" value="create">
      <input type="hidden" name="id" id="pk-id" value="">

      <label class="flex flex-col gap-1.5">
        <span class="text-label-md text-on-surface">Kode PK</span>
        <input type="text" name="kode" id="pk-kode" required maxlength="10" placeholder="PK6" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md font-mono focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
      </label>
      <label class="flex flex-col gap-1.5">
        <span class="text-label-md text-on-surface">Nama Pengambil Keputusan</span>
        <input type="text" name="nama" id="pk-nama" required maxlength="150" placeholder="Masukkan nama lengkap & gelar" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
      </label>
      <label class="flex flex-col gap-1.5">
        <span class="text-label-md text-on-surface">Jabatan Struktural</span>
        <input type="text" name="jabatan" id="pk-jabatan" required maxlength="150" placeholder="Contoh: Ketua Jurusan" class="px-3 py-2 rounded border border-outline-variant bg-surface-container-lowest text-body-md focus:border-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
      </label>
      <footer class="pt-gutter-md border-t border-outline-variant flex items-center justify-end gap-gutter-sm">
        <button type="button" onclick="document.getElementById('pk-modal').close()" class="px-gutter-md py-2 rounded border border-outline-variant bg-surface-container-lowest text-on-surface text-label-lg">Batal</button>
        <button type="submit" class="px-gutter-md py-2 rounded bg-secondary text-on-secondary text-label-lg">Simpan PK</button>
      </footer>
    </form>
  </dialog>

  <dialog id="delete-modal" role="alertdialog" data-component-id="modal-alert" data-component-type="modal" data-component-variant="alert" class="rounded-lg bg-surface-container-lowest border border-outline-variant p-0 w-full max-w-md shadow-xl backdrop:bg-scrim/50">
    <header class="px-gutter-lg pt-gutter-lg pb-gutter-sm flex items-center gap-gutter-md">
      <div class="w-10 h-10 rounded-full bg-error-container text-on-error-container flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]">warning</span></div>
      <h2 class="font-headline text-headline-sm text-on-surface">Konfirmasi Hapus</h2>
    </header>
    <form method="POST" action="<?= e(url('process/pk_action.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="delete-id" value="">
      <div class="px-gutter-lg pb-gutter-lg">
        <p id="delete-modal-text" class="text-body-md text-on-surface-variant">Apakah Anda yakin ingin menghapus data PK ini?</p>
      </div>
      <footer class="px-gutter-lg py-gutter-md bg-surface-container-low border-t border-outline-variant flex items-center justify-end gap-gutter-sm">
        <button type="button" onclick="document.getElementById('delete-modal').close()" class="px-gutter-md py-2 rounded border border-outline-variant bg-surface-container-lowest text-on-surface text-label-lg">Batal</button>
        <button type="submit" class="px-gutter-md py-2 rounded bg-error text-on-error text-label-lg">Hapus Data</button>
      </footer>
    </form>
  </dialog>

  <script>
    function openAddPkModal() {
      document.getElementById('pk-modal-title').textContent = 'Tambah Pengambil Keputusan';
      document.getElementById('pk-action').value = 'create';
      document.getElementById('pk-id').value = '';
      document.getElementById('pk-kode').value = '';
      document.getElementById('pk-nama').value = '';
      document.getElementById('pk-jabatan').value = '';
      document.getElementById('pk-modal').showModal();
    }
    function openEditPkModal(data) {
      document.getElementById('pk-modal-title').textContent = 'Edit ' + data.kode + ' — ' + data.jabatan;
      document.getElementById('pk-action').value = 'update';
      document.getElementById('pk-id').value = data.id;
      document.getElementById('pk-kode').value = data.kode;
      document.getElementById('pk-nama').value = data.nama;
      document.getElementById('pk-jabatan').value = data.jabatan;
      document.getElementById('pk-modal').showModal();
    }
    function openDeleteModal(id, name) {
      document.getElementById('delete-id').value = id;
      document.getElementById('delete-modal-text').textContent = 'Apakah Anda yakin ingin menghapus ' + name + '? Seluruh penilaian dari PK ini juga akan terhapus.';
      document.getElementById('delete-modal').showModal();
    }
  </script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

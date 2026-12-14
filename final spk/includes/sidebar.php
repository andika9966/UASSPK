<?php
/**
 * Sidebar Persisten + Top Navbar + Pembuka <main>
 */
$navGroups = [
    [
        'group' => 'Utama',
        'items' => [
            ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'href' => url('pages/dashboard.php')],
        ],
    ],
    [
        'group' => 'Data Master',
        'items' => [
            ['id' => 'kriteria', 'label' => 'Data Kriteria', 'icon' => 'tune', 'href' => url('pages/kriteria.php')],
            ['id' => 'kandidat', 'label' => 'Data Kandidat', 'icon' => 'groups', 'href' => url('pages/kandidat.php')],
        ],
    ],
    [
        'group' => 'Proses AHP',
        'items' => [
            ['id' => 'perbandingan', 'label' => 'Perbandingan AHP', 'icon' => 'compare_arrows', 'href' => url('pages/perbandingan_ahp.php')],
            ['id' => 'perhitungan', 'label' => 'Hasil Perhitungan', 'icon' => 'calculate', 'href' => url('pages/hasil_perhitungan.php')],
        ],
    ],
    [
        'group' => 'Evaluasi & Laporan',
        'items' => [
            ['id' => 'ranking', 'label' => 'Hasil Ranking', 'icon' => 'leaderboard', 'href' => url('pages/hasil_ranking.php')],
            ['id' => 'laporan', 'label' => 'Laporan Seleksi', 'icon' => 'description', 'href' => url('pages/laporan.php')],
        ],
    ],
];
$mainMaxWidth = $mainMaxWidth ?? 'max-w-7xl';
?>
    <!-- Persistent Left Sidebar -->
    <aside class="sticky top-0 h-screen w-64 bg-primary text-on-primary shrink-0 hidden lg:flex flex-col justify-between border-r border-primary-container no-print overflow-y-auto">
      <div class="flex flex-col">
        <div class="h-16 px-gutter-md flex items-center gap-3 border-b border-primary-container">
          <div class="w-9 h-9 rounded bg-secondary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-on-secondary text-[20px]" aria-hidden="true">terminal</span>
          </div>
          <div class="min-w-0">
            <p class="font-headline text-title-md text-on-primary truncate" data-design-text-token="title-md">SPK Asisten Lab</p>
            <p class="text-label-sm text-on-primary-container truncate" data-design-text-token="label-sm">Teknik Informatika • UNG</p>
          </div>
        </div>

        <nav aria-label="Navigasi Utama" class="p-gutter-md flex flex-col gap-gutter-lg">
          <?php foreach ($navGroups as $grp): ?>
          <div class="flex flex-col gap-1">
            <p class="px-3 text-label-sm uppercase tracking-wider text-on-primary-container/80 mb-1" data-design-text-token="label-sm"><?= e($grp['group']) ?></p>
            <?php foreach ($grp['items'] as $item):
              $isActive = ($activePage === $item['id']);
              $cls = $isActive
                ? 'flex items-center gap-3 px-3 py-2.5 rounded bg-secondary text-on-secondary text-label-lg transition-colors duration-state-change'
                : 'flex items-center gap-3 px-3 py-2.5 rounded text-on-primary-container hover:bg-primary-container hover:text-on-primary text-label-lg transition-colors duration-state-change';
            ?>
            <a href="<?= e($item['href']) ?>" <?= $isActive ? 'aria-current="page"' : '' ?> class="<?= $cls ?>">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?= e($item['icon']) ?></span>
              <span data-design-text-token="label-lg"><?= e($item['label']) ?></span>
            </a>
            <?php endforeach; ?>
          </div>
          <?php endforeach; ?>
        </nav>
      </div>

      <div class="p-gutter-md border-t border-primary-container flex items-center justify-between gap-2">
        <div class="min-w-0">
          <p class="text-label-md text-on-primary truncate" data-design-text-token="label-md"><?= e($admin['nama_lengkap']) ?></p>
          <p class="text-label-sm text-on-primary-container truncate" data-design-text-token="label-sm"><?= e($admin['email']) ?></p>
        </div>
      </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Top Navbar -->
      <header class="h-16 bg-surface-container-lowest border-b border-outline-variant px-gutter-lg flex items-center justify-between gap-gutter-md sticky top-0 z-20 no-print">
        <div class="flex items-center gap-3">
          <button type="button" onclick="document.getElementById('mobile-nav-drawer').showModal()" aria-label="Buka menu navigasi" class="lg:hidden w-9 h-9 rounded border border-outline-variant flex items-center justify-center text-on-surface">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
          </button>
          <div>
            <p class="text-label-sm text-on-surface-variant" data-design-text-token="label-sm">SPK Asisten Laboratorium • UNG</p>
            <h1 class="font-headline text-title-lg text-on-surface" data-design-text-token="title-lg"><?= e($headerTitle) ?></h1>
          </div>
        </div>

        <div class="flex items-center gap-gutter-md">
          <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary-tint text-primary text-label-md" data-design-text-token="label-md">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">calendar_today</span>
            Periode 2025/2026
          </span>
          <details class="relative pl-gutter-sm border-l border-outline-variant" id="admin-profile-menu">
            <summary class="list-none cursor-pointer flex items-center gap-2 rounded-md p-1 hover:bg-surface-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-secondary" aria-label="Buka menu Admin">
              <span class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center text-label-md font-semibold">AD</span>
              <span class="hidden md:inline text-label-lg text-on-surface" data-design-text-token="label-lg">Admin</span>
              <span class="material-symbols-outlined text-on-surface-variant text-[18px]" aria-hidden="true">expand_more</span>
            </summary>
            <div class="absolute right-0 top-full mt-2 w-64 rounded-lg border border-outline-variant bg-surface-container-lowest shadow-lg p-2 z-50">
              <div class="px-3 py-2 border-b border-outline-variant mb-1">
                <p class="text-label-md font-semibold text-on-surface truncate"><?= e($admin['nama_lengkap']) ?></p>
                <p class="text-label-sm text-on-surface-variant truncate"><?= e($admin['email']) ?></p>
              </div>
              <a href="<?= e(url('logout.php')) ?>" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?')" class="flex items-center gap-2 px-3 py-2 rounded-md text-error hover:bg-error-container text-label-lg">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                <span>Keluar</span>
              </a>
            </div>
          </details>
        </div>
      </header>

      <!-- Main Content -->
      <main class="p-gutter-lg flex flex-col gap-gutter-lg <?= e($mainMaxWidth) ?> w-full mx-auto">
        <?php if ($flash):
          $flashStyles = [
              'success' => 'bg-success-container text-on-success-container border border-success/20',
              'error' => 'bg-error-container text-on-error-container border border-error/20',
              'warning' => 'bg-warning-container text-on-warning-container border border-warning/20',
              'info' => 'bg-info-container text-on-info-container border border-info/20',
          ];
          $flashIcons = [
              'success' => 'check_circle',
              'error' => 'error',
              'warning' => 'warning',
              'info' => 'info',
          ];
          $fType = $flash['type'] ?? 'info';
        ?>
        <div id="flash-banner" role="status" class="px-gutter-md py-3 rounded-md <?= $flashStyles[$fType] ?? $flashStyles['info'] ?> text-body-md flex items-center justify-between gap-3 no-print">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true"><?= $flashIcons[$fType] ?? 'info' ?></span>
            <span><?= e($flash['message']) ?></span>
          </div>
          <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi" class="p-1 rounded hover:bg-black/5">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
          </button>
        </div>
        <?php endif; ?>

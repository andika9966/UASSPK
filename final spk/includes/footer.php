<?php
/**
 * Footer, Mobile Navigation Drawer, dan Script Bersama
 */
?>
      </main>
    </div>
  </div>

  <!-- Mobile Navigation Drawer -->
  <dialog id="mobile-nav-drawer" class="m-0 h-full max-h-full w-72 bg-primary text-on-primary p-0 backdrop:bg-scrim/50 no-print">
    <div class="p-gutter-md flex items-center justify-between border-b border-primary-container">
      <span class="font-headline text-title-md text-on-primary">SPK Asisten Lab</span>
      <button type="button" onclick="document.getElementById('mobile-nav-drawer').close()" aria-label="Tutup menu" class="w-8 h-8 rounded text-on-primary-container hover:bg-primary-container flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>
    <nav class="p-gutter-md flex flex-col gap-1">
      <?php foreach ($navGroups as $grp): ?>
        <?php foreach ($grp['items'] as $item):
          $isActive = ($activePage === $item['id']);
          $mCls = $isActive
            ? 'px-3 py-2.5 rounded bg-secondary text-on-secondary text-label-lg'
            : 'px-3 py-2.5 rounded text-on-primary-container hover:bg-primary-container text-label-lg';
        ?>
        <a href="<?= e($item['href']) ?>" class="<?= $mCls ?>"><?= e($item['label']) ?></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
  </dialog>

  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>

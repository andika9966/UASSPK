<?php
/**
 * Halaman Login Admin (Hanya 1 jenis akun: ADMIN)
 */
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/helpers/flash.php';

if (is_logged_in()) {
    redirect('pages/dashboard.php');
}

$flash = get_flash();
$oldUsername = $_SESSION['old_username'] ?? '';
unset($_SESSION['old_username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Admin — SPK Asisten Laboratorium</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'primary': '#00142F',
        'on-primary': '#FFFFFF',
        'primary-container': '#0F294A',
        'on-primary-container': '#D5E3FF',
        'primary-tint': '#EBF1FF',
        'secondary': '#0051D5',
        'on-secondary': '#FFFFFF',
        'secondary-container': '#316BF3',
        'on-secondary-container': '#FFFFFF',
        'secondary-tint': '#EEF0FF',
        'tertiary': '#7F552E',
        'on-tertiary': '#FFFFFF',
        'tertiary-container': '#FFDCC0',
        'on-tertiary-container': '#492904',
        'success': '#15803D',
        'on-success': '#FFFFFF',
        'success-container': '#DCFCE7',
        'on-success-container': '#14532D',
        'warning': '#B45309',
        'on-warning': '#FFFFFF',
        'warning-container': '#FEF3C7',
        'on-warning-container': '#78350F',
        'error': '#BA1A1A',
        'on-error': '#FFFFFF',
        'error-container': '#FFDAD6',
        'on-error-container': '#93000A',
        'info': '#0369A1',
        'on-info': '#FFFFFF',
        'info-container': '#E0F2FE',
        'on-info-container': '#0C4A6E',
        'background': '#FAF9FC',
        'on-background': '#1B1B1E',
        'surface': '#FAF9FC',
        'surface-dim': '#DBD9DD',
        'surface-bright': '#FFFFFF',
        'surface-container-lowest': '#FFFFFF',
        'surface-container-low': '#F5F3F6',
        'surface-container': '#EFEDF1',
        'surface-container-high': '#E9E7EB',
        'surface-container-highest': '#E3E2E5',
        'on-surface': '#1B1B1E',
        'surface-variant': '#E0E2EB',
        'on-surface-variant': '#44474E',
        'outline': '#74777F',
        'outline-variant': '#C4C6CF',
        'inverse-surface': '#2F3033',
        'inverse-on-surface': '#F2F0F3',
        'inverse-primary': '#B0C8F1',
        'shadow': '#000000',
        'scrim': '#000000',
      },
      borderRadius: {
        'sm': '4px',
        'DEFAULT': '8px',
        'md': '12px',
        'lg': '16px',
        'xl': '24px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section': '48px',
        'page-margin': '24px',
      },
      fontFamily: {
        'display': ['"Poppins"', 'sans-serif'],
        'headline': ['"Poppins"', 'sans-serif'],
        'title': ['"Inter"', 'sans-serif'],
        'body': ['"Inter"', 'sans-serif'],
        'label': ['"Inter"', 'sans-serif'],
        'mono': ['"JetBrains Mono"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['36px', { lineHeight: '44px', letterSpacing: '-0.5px', fontWeight: '700' }],
        'display-lg-mobile': ['28px', { lineHeight: '36px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-lg': ['28px', { lineHeight: '36px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-md': ['22px', { lineHeight: '28px', letterSpacing: '-0.15px', fontWeight: '600' }],
        'headline-sm': ['18px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
        'title-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
        'title-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
        'body-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '500' }],
        'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.1px', fontWeight: '500' }],
        'label-sm': ['11px', { lineHeight: '14px', letterSpacing: '0.2px', fontWeight: '500' }],
        'mono-md': ['13px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '500' }],
      },
      transitionDuration: {
        'state-change': '100ms',
        'surface-enter': '200ms',
        'surface-exit': '150ms',
      },
      transitionDelay: {
        'state-change': '0ms',
        'surface-enter': '0ms',
        'surface-exit': '0ms',
      },
      transitionTimingFunction: {
        'state-change': 'ease-out',
        'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
        'surface-exit': 'cubic-bezier(0.3, 0, 1, 1)',
      },
    },
  },
};
if (typeof module !== 'undefined') module.exports = globalThis.tailwind.config;
</script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&amp;family=Inter:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="bg-surface text-on-surface font-body antialiased">
  <main class="min-h-screen flex flex-col items-center justify-center p-gutter-lg bg-surface">
    <div class="w-full max-w-md bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-xl shadow-sm flex flex-col gap-gutter-lg">
      <header class="flex flex-col items-center text-center gap-2">
        <div class="w-12 h-12 rounded-md bg-primary flex items-center justify-center mb-1">
          <span class="material-symbols-outlined text-on-primary text-[26px]" aria-hidden="true">terminal</span>
        </div>
        <h1 class="font-headline text-headline-md text-on-surface text-balance" data-design-text-token="headline-md">
          Sistem Pemilihan Asisten Lab Komputer
        </h1>
      </header>

      <form id="login-form" method="POST" action="<?= e(url('process/auth_login.php')) ?>" class="flex flex-col gap-gutter-md" onsubmit="return validateLoginForm()">
        <?= csrf_field() ?>

        <label class="flex flex-col gap-1.5">
          <span class="text-label-md text-on-surface" data-design-text-token="label-md">Username</span>
          <div class="relative flex items-center">
            <span class="material-symbols-outlined text-[20px] text-on-surface-variant absolute left-3 pointer-events-none" aria-hidden="true">person</span>
            <input id="username" name="username" type="text" value="<?= e($oldUsername) ?>" placeholder="Masukkan username admin" required autocomplete="username" class="w-full pl-10 pr-3.5 py-2.5 rounded border border-outline-variant bg-surface-container-lowest text-body-md text-on-surface placeholder:text-on-surface-variant/60 focus:border-secondary focus-visible:ring-2 focus-visible:ring-secondary focus-visible:outline-none transition-colors duration-state-change">
          </div>
        </label>

        <label class="flex flex-col gap-1.5">
          <span class="text-label-md text-on-surface" data-design-text-token="label-md">Password</span>
          <div class="relative flex items-center">
            <span class="material-symbols-outlined text-[20px] text-on-surface-variant absolute left-3 pointer-events-none" aria-hidden="true">lock</span>
            <input id="password" name="password" type="password" placeholder="Masukkan password" required autocomplete="current-password" class="w-full pl-10 pr-10 py-2.5 rounded border border-outline-variant bg-surface-container-lowest text-body-md text-on-surface placeholder:text-on-surface-variant/60 focus:border-secondary focus-visible:ring-2 focus-visible:ring-secondary focus-visible:outline-none transition-colors duration-state-change">
            <button type="button" onclick="togglePassword()" aria-label="Tampilkan atau sembunyikan password" class="absolute right-2.5 text-on-surface-variant hover:text-on-surface p-1 rounded focus-visible:ring-2 focus-visible:ring-secondary focus-visible:outline-none">
              <span id="eye-icon" class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
            </button>
          </div>
        </label>

        <?php if ($flash):
          $isErr = ($flash['type'] ?? '') === 'error';
          $boxCls = $isErr ? 'bg-error-container text-on-error-container' : 'bg-info-container text-on-info-container';
        ?>
        <div id="login-alert" class="px-3 py-2 rounded <?= $boxCls ?> text-body-sm" role="alert">
          <?= e($flash['message']) ?>
        </div>
        <?php else: ?>
        <div id="login-alert" class="hidden px-3 py-2 rounded bg-error-container text-on-error-container text-body-sm" role="alert">
          Username dan password tidak boleh kosong.
        </div>
        <?php endif; ?>

        <button type="submit" class="w-full inline-flex items-center justify-center gap-gutter-sm px-gutter-md py-3 rounded bg-secondary text-on-secondary hover:bg-secondary-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary transition-colors duration-state-change ease-state-change mt-1">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
          <span data-design-text-token="label-lg">Login</span>
        </button>
      </form>
    </div>
  </main>

  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
  <script>
    function validateLoginForm() {
      const u = document.getElementById('username').value.trim();
      const p = document.getElementById('password').value.trim();
      const alertBox = document.getElementById('login-alert');
      if (!u || !p) {
        alertBox.textContent = 'Username dan password tidak boleh kosong.';
        alertBox.classList.remove('hidden');
        return false;
      }
      return true;
    }
  </script>
</body>
</html>

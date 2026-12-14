<?php
/**
 * Manajemen Session, Autentikasi Admin, dan Proteksi CSRF
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Menghitung base URL aplikasi relatif terhadap root web server
 */
function app_base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');

    if ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) {
        $rel = substr($appRoot, strlen($docRoot));
        $base = rtrim($rel, '/');
    } else {
        $base = '/final spk';
    }

    return $base;
}

function url(string $path = ''): string
{
    $base = app_base_url();
    $clean = ltrim($path, '/');
    return $clean === '' ? ($base === '' ? '/' : $base . '/') : ($base . '/' . $clean);
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function is_logged_in(): bool
{
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function require_admin(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Silakan login sebagai Admin terlebih dahulu.');
        redirect('login.php');
    }
}

function current_admin(): array
{
    return [
        'id' => $_SESSION['admin_id'] ?? 0,
        'username' => $_SESSION['admin_username'] ?? 'admin',
        'nama_lengkap' => $_SESSION['admin_nama'] ?? 'Admin Laboratorium',
        'email' => $_SESSION['admin_email'] ?? 'admin.labti@ung.ac.id',
    ];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Permintaan tidak valid (CSRF token mismatch). Silakan muat ulang halaman.');
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

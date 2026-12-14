<?php
/**
 * Proses Autentikasi Login Admin
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

verify_csrf();

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    $_SESSION['old_username'] = $username;
    set_flash('error', 'Username dan password wajib diisi.');
    redirect('login.php');
}

$pdo = get_pdo();
$stmt = $pdo->prepare('SELECT id, username, password_hash, nama_lengkap, email, role FROM users WHERE username = ? AND role = ? LIMIT 1');
$stmt->execute([$username, 'admin']);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    $_SESSION['old_username'] = $username;
    set_flash('error', 'Username atau password salah. Gunakan akun Admin yang terdaftar.');
    redirect('login.php');
}

session_regenerate_id(true);
$_SESSION['admin_id'] = (int) $user['id'];
$_SESSION['admin_username'] = $user['username'];
$_SESSION['admin_nama'] = $user['nama_lengkap'];
$_SESSION['admin_email'] = $user['email'];

set_flash('success', 'Selamat datang, ' . $user['nama_lengkap'] . '.');
redirect('pages/dashboard.php');

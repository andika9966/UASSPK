<?php
/**
 * Logout Admin & Hapus Session
 */
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/helpers/flash.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

session_start();
set_flash('info', 'Anda telah keluar dari sistem.');
redirect('login.php');

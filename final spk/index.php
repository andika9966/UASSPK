<?php
/**
 * Entry Point Utama Aplikasi
 */
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/helpers/flash.php';

if (is_logged_in()) {
    redirect('pages/dashboard.php');
} else {
    redirect('login.php');
}

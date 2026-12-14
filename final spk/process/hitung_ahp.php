<?php
/**
 * Sinkronisasi Manual Perhitungan AHP & Ranking ke Database
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();

$pdo = get_pdo();
$res = sync_ahp_results($pdo);

if ($res['ahp']['is_konsisten']) {
    set_flash('success', 'Perhitungan AHP berhasil disinkronkan. CR = ' . fmt_num($res['ahp']['cr'], 4) . ' (Konsisten).');
} elseif ($res['ahp']['has_data']) {
    set_flash('warning', 'Perhitungan AHP disinkronkan, namun CR = ' . fmt_num($res['ahp']['cr'], 4) . ' (> 0,10 — Tidak Konsisten).');
} else {
    set_flash('info', 'Belum ada data perbandingan AHP yang tersimpan.');
}

$back = $_GET['redirect'] ?? 'pages/hasil_perhitungan.php';
$allowed = ['pages/hasil_perhitungan.php', 'pages/hasil_ranking.php', 'pages/dashboard.php'];
if (!in_array($back, $allowed, true)) {
    $back = 'pages/hasil_perhitungan.php';
}
redirect($back);

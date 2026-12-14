<?php
/**
 * Flash Notification & Format Helper
 */

declare(strict_types=1);

function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type' => $type, // success | error | warning | info
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function fmt_num(float $value, int $decimals = 4): string
{
    $decimals = max(0, min(4, $decimals));
    $rounded = round($value, $decimals);

    // Rounded whole numbers are displayed without a decimal part.
    if ($rounded === (float)round($rounded)) {
        return number_format($rounded, 0, ',', '.');
    }

    $formatted = number_format($rounded, $decimals, ',', '.');
    // Keep four places when rounding changed the value (for example 1.709976 -> 1,7100).
    // Otherwise remove zeroes that do not add precision (for example 1.5000 -> 1,5).
    if (abs($value - $rounded) < 1e-12) {
        $formatted = rtrim(rtrim($formatted, '0'), ',');
    }
    return $formatted;
}

function fmt_pct(float $value, int $decimals = 4): string
{
    return fmt_num($value * 100, $decimals) . '%';
}

function fmt_score(float $value, string $skala): string
{
    if (str_contains($skala, '4')) {
        return number_format($value, 2, ',', '.');
    }
    return number_format($value, 2, ',', '.');
}

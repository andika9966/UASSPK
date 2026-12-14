<?php
/**
 * Validasi nilai penilaian kandidat (0..nilai maksimal, presisi dua desimal).
 */

declare(strict_types=1);

function parse_candidate_score(mixed $rawValue, float $maxValue, string $label): float
{
    if (!is_scalar($rawValue) || trim((string) $rawValue) === '' || !is_numeric($rawValue)) {
        throw new InvalidArgumentException("Nilai {$label} wajib diisi dengan angka.");
    }

    $value = (float) $rawValue;
    $roundedValue = round($value, 2);
    if (!is_finite($value) || $value < 0 || $value > $maxValue || abs($value - $roundedValue) > 1e-8) {
        throw new InvalidArgumentException("Nilai {$label} harus berada pada rentang 0 hingga {$maxValue} dengan maksimal dua angka desimal.");
    }

    return $roundedValue;
}

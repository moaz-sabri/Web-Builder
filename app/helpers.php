<?php
// Project helpers (Foundation's shared helpers are in app/Core/helpers.php).
declare(strict_types=1);

function money(mixed $v, string $currency = ''): string
{
    if ($v === null || $v === '') {
        return '';
    }
    $n = (float) $v;
    $s = floor($n) === $n ? number_format($n, 0) : number_format($n, 2);
    return trim($s . ' ' . $currency);
}

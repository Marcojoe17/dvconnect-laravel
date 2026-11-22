<?php
namespace App\Support;

class Money
{
    // Call only after numeric + decimal:0,2 + positive range validation.
    public static function cents(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}

<?php
namespace App\Support;

use Illuminate\Validation\ValidationException;

class BillingMath
{
    public const MAX_CENTS = 9999999999;

    public static function scaled(string $value, int $places, string $field): int
    {
        if (!preg_match('/^\d+(?:\.\d{1,'.$places.'})?$/D', $value)) {
            throw ValidationException::withMessages([$field => 'Enter a non-negative decimal number without commas.']);
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return ((int) $whole * (10 ** $places)) + (int) str_pad($fraction, $places, '0');
    }

    public static function meter(string $previous, string $present, string $rate, string $prefix): array
    {
        $before = self::scaled($previous, 3, $prefix.'_previous');
        $after = self::scaled($present, 3, $prefix.'_present');
        $tariff = self::scaled($rate, 4, $prefix.'_rate');
        if ($before > 9999999999 || $after > 9999999999 || $tariff > 99999999) {
            throw ValidationException::withMessages([$prefix.'_present' => 'Reading or rate exceeds the supported range.']);
        }
        if ($after < $before) {
            throw ValidationException::withMessages([$prefix.'_present' => 'Present reading must be at least the previous reading.']);
        }
        $consumption = $after - $before;
        if ($consumption > 0 && $tariff === 0) throw ValidationException::withMessages([$prefix.'_rate' => 'Enter a rate greater than zero for recorded consumption.']);
        $cents = intdiv($consumption * $tariff + 50000, 100000);
        if ($cents > self::MAX_CENTS) {
            throw ValidationException::withMessages([$prefix.'_rate' => 'The calculated utility amount is too large.']);
        }
        return ['previous' => $previous, 'present' => $present, 'rate' => $rate,
            'consumption_milli' => $consumption, 'amount_cents' => $cents];
    }

    public static function shares(int $water, int $electricity, array $tenancyIds): array
    {
        sort($tenancyIds, SORT_NUMERIC);
        $count = count($tenancyIds);
        if (!$count) throw ValidationException::withMessages(['tenancy_id' => 'An active tenancy is required.']);
        $shares = [];
        foreach ($tenancyIds as $i => $id) {
            $w = intdiv($water, $count) + ($i < $water % $count ? 1 : 0);
            $e = intdiv($electricity, $count) + (($i + $count - $water % $count) % $count < $electricity % $count ? 1 : 0);
            $shares[(string) $id] = ['water_cents' => $w, 'electricity_cents' => $e];
        }
        return $shares;
    }
}

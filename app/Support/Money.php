<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function toMinorUnits(float|int|string $amount): int
    {
        $value = trim((string) $amount);
        if (! preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $value, $matches)) {
            throw new InvalidArgumentException('Money amount must be a decimal number.');
        }

        $major = (int) $matches[2];
        $fraction = str_pad($matches[3] ?? '', 3, '0');
        $minor = ($major * 100) + (int) substr($fraction, 0, 2);
        if ((int) $fraction[2] >= 5) {
            $minor++;
        }

        return ($matches[1] ?? '') === '-' ? -$minor : $minor;
    }

    public static function fromMinorUnits(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absolute = abs($amount);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function divideRounded(int $numerator, int $denominator): int
    {
        if ($denominator < 1 || $numerator < 0) {
            throw new InvalidArgumentException('Money division expects non-negative values and a positive denominator.');
        }

        return intdiv($numerator + intdiv($denominator, 2), $denominator);
    }

    public static function finalProductUnitPrice(int|string $price, int $discountPercent): int
    {
        $base = self::toMinorUnits($price);
        $percent = min(100, max(0, $discountPercent));
        if ($percent === 0) {
            return $base;
        }

        $discounted = self::divideRounded($base * (100 - $percent), 100);

        // Product::final_price rounds discounted prices to the nearest 1,000 VND.
        return self::divideRounded($discounted, 100_000) * 100_000;
    }

    public static function formatVnd(int $amount): string
    {
        return number_format(intdiv($amount, 100), 0, ',', '.');
    }
}

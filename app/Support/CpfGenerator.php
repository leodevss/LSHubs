<?php

namespace App\Support;

/**
 * Generates checksum-valid (but not necessarily real) CPF numbers, for local
 * dev/test seeding. Faker core doesn't ship a Brazilian CPF provider.
 */
class CpfGenerator
{
    public static function generate(): string
    {
        $digits = [];
        for ($i = 0; $i < 9; $i++) {
            $digits[] = random_int(0, 9);
        }

        $digits[] = static::checkDigit($digits, 10);
        $digits[] = static::checkDigit($digits, 11);

        return implode('', $digits);
    }

    protected static function checkDigit(array $digits, int $startWeight): int
    {
        $sum = 0;
        $weight = $startWeight;

        foreach ($digits as $digit) {
            $sum += $digit * $weight;
            $weight--;
        }

        $remainder = $sum % 11;

        return $remainder < 2 ? 0 : 11 - $remainder;
    }
}

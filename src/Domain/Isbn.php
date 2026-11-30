<?php

declare(strict_types=1);

namespace App\Domain;

final class Isbn
{
    public static function normalize(string $value): ?string
    {
        $value = strtoupper(preg_replace('/[\s-]+/', '', trim($value)));
        if (preg_match('/^[0-9]{9}[0-9X]$/D', $value)) {
            $sum = 0;
            for ($i = 0; $i < 10; ++$i) {
                $digit = $value[$i] === 'X' ? 10 : (int) $value[$i];
                $sum += (10 - $i) * $digit;
            }
            if ($sum % 11 !== 0) {
                return null;
            }
            $prefix = '978'.substr($value, 0, 9);

            return $prefix.self::eanCheckDigit($prefix);
        }
        if (preg_match('/^97[89][0-9]{10}$/D', $value) && self::eanCheckDigit(substr($value, 0, 12)) === (int) $value[12]) {
            return $value;
        }

        return null;
    }

    private static function eanCheckDigit(string $digits): int
    {
        $sum = 0;
        for ($i = 0; $i < 12; ++$i) {
            $sum += (int) $digits[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - ($sum % 10)) % 10;
    }
}

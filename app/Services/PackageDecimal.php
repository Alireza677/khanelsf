<?php

namespace App\Services;

use InvalidArgumentException;

/** Quantities are decimal strings, never floating point monetary operands. */
final class PackageDecimal
{
    public static function positive(mixed $value): string
    {
        // SQLite PDO (and numeric form fields) may supply a scalar float. Convert
        // it to text at the boundary; all arithmetic below remains in BCMath.
        if (is_float($value) && is_finite($value)) {
            $value = json_encode($value, JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
            if (preg_match('/^(\d+)(?:\.(\d+))?e([+-]?\d+)$/iD', $value, $parts)) {
                $digits = $parts[1].($parts[2] ?? '');
                $point = strlen($parts[1]) + (int) $parts[3];
                $value = $point <= 0 ? '0.'.str_repeat('0', -$point).$digits
                    : ($point >= strlen($digits) ? str_pad($digits, $point, '0') : substr($digits, 0, $point).'.'.substr($digits, $point));
                if (str_contains($value, '.')) {
                    $value = rtrim(rtrim($value, '0'), '.');
                }
            }
        }
        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException('مقدار باید عدد مثبت با حداکثر شش رقم اعشار باشد.');
        }
        $value = strtr(trim((string) $value), array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩٫', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789.'),
        ));
        if (! preg_match('/^\d{1,12}(?:\.\d{1,6})?$/D', $value) || bccomp($value, '0', 6) <= 0) {
            throw new InvalidArgumentException('مقدار باید عدد مثبت با حداکثر شش رقم اعشار باشد.');
        }

        return bcadd($value, '0', 6);
    }

    public static function scale(string $value): int
    {
        return str_contains($value, '.') ? strlen(explode('.', $value, 2)[1]) : 0;
    }

    public static function multiply(string $first, string $second): string
    {
        return bcmul($first, $second, self::scale($first) + self::scale($second));
    }

    public static function add(string $first, string $second): string
    {
        return bcadd($first, $second, max(self::scale($first), self::scale($second)));
    }

    public static function ceilToStep(string $quantity, string $step): string
    {
        $steps = bcdiv($quantity, $step, 0);
        if (bccomp(self::multiply($steps, $step), $quantity, self::scale($quantity)) < 0) {
            $steps = bcadd($steps, '1', 0);
        }

        return self::multiply($steps, $step);
    }
}

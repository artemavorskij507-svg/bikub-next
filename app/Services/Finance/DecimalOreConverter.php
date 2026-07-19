<?php

declare(strict_types=1);

namespace App\Services\Finance;

use InvalidArgumentException;

/**
 * Strict, side-effect-free decimal (major-unit) to integer-øre converter.
 *
 * Rules:
 *  - only string/int repository-supported decimal inputs are accepted;
 *  - PHP floats are rejected (no floating-point arithmetic anywhere);
 *  - scientific notation is rejected;
 *  - malformed values are rejected;
 *  - more than 2 decimal places is rejected;
 *  - negative values are rejected (quote totals cannot be negative);
 *  - surrounding whitespace is tolerated; internal whitespace is rejected;
 *  - values beyond a safe integer-øre ceiling are rejected (overflow).
 *
 * Conversion is exact integer arithmetic: "1" -> 100, "1.2" -> 120, "1.23" -> 123.
 */
final class DecimalOreConverter
{
    private const MAX_UNITS = 1_000_000_000_000; // 1 trillion major units (10^12)
    private const MAX_ORE = 1_000_000_000_000_000; // 10^15 øre (well within 64-bit int)

    public static function toOre(int|float|string $value): int
    {
        if (is_float($value)) {
            throw new InvalidArgumentException('DECIMAL_FLOAT_REJECTED');
        }

        if (is_int($value)) {
            $value = (string) $value;
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException('DECIMAL_TYPE_UNSUPPORTED');
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new InvalidArgumentException('DECIMAL_EMPTY');
        }

        if (str_contains($trimmed, ' ')) {
            throw new InvalidArgumentException('DECIMAL_INTERNAL_WHITESPACE');
        }

        if (str_contains($trimmed, 'e') || str_contains($trimmed, 'E')) {
            throw new InvalidArgumentException('DECIMAL_SCIENTIFIC_NOTATION');
        }

        if (!preg_match('/^\d+(\.\d{1,2})?$/', $trimmed)) {
            throw new InvalidArgumentException('DECIMAL_MALFORMED');
        }

        if ($trimmed === '0' || $trimmed === '0.0' || $trimmed === '0.00') {
            return 0;
        }

        if (str_contains($trimmed, '.')) {
            [$intPart, $decPart] = explode('.', $trimmed, 2);
        } else {
            $intPart = $trimmed;
            $decPart = '';
        }

        $intUnits = (int) $intPart;

        if ($intUnits > self::MAX_UNITS) {
            throw new InvalidArgumentException('DECIMAL_OVERFLOW');
        }

        $decPart = str_pad($decPart, 2, '0');
        $ore = $intUnits * 100 + (int) $decPart;

        if ($ore > self::MAX_ORE) {
            throw new InvalidArgumentException('DECIMAL_OVERFLOW');
        }

        return $ore;
    }
}

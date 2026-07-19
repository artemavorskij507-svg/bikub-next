<?php

declare(strict_types=1);

namespace App\Services\Finance;

use InvalidArgumentException;

/**
 * Deterministic SHA-256 checksum builder for accepted quote allocation snapshots.
 *
 * Pure and side-effect-free: no timestamps generated internally, no UUID, no random.
 * The accepted_at value is supplied by the caller and is normalized to a canonical
 * string deterministically (UTC, no microseconds variance). The exact bytes fed to
 * SHA-256 are produced by canonicalizePayload(), which is order-independent for
 * metadata keys and for canonical line ordering.
 */
final class QuoteAllocationChecksumBuilder
{
    /** @param array<string,mixed> $payload */
    public static function build(array $payload): string
    {
        $canonical = self::canonicalizePayload($payload);
        $json = json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new InvalidArgumentException('CHECKSUM_JSON_ENCODE_FAILED');
        }
        $hash = hash('sha256', $json);
        if (!preg_match('/^[0-9a-f]{64}$/', $hash)) {
            throw new InvalidArgumentException('CHECKSUM_FORMAT_INVALID');
        }
        return $hash;
    }

    /** @param array<string,mixed> $payload */
    public static function canonicalizePayload(array $payload): array
    {
        $out = [];

        $out['order_id'] = self::stringify($payload['order_id'] ?? null);
        $out['quote_id'] = self::stringify($payload['quote_id'] ?? null);
        $out['quote_version_identity'] = self::stringify($payload['quote_version_identity'] ?? null);
        $out['accepted_at'] = self::normalizeAcceptedAt($payload['accepted_at'] ?? null);
        $out['calculation_version'] = self::stringify($payload['calculation_version'] ?? null);

        $lines = $payload['canonical_lines'] ?? [];
        if (!is_array($lines)) {
            throw new InvalidArgumentException('CHECKSUM_LINES_ARRAY_REQUIRED');
        }
        $normalizedLines = [];
        foreach ($lines as $line) {
            if (!is_array($line)) {
                throw new InvalidArgumentException('CHECKSUM_LINE_ARRAY_REQUIRED');
            }
            $normalizedLines[] = self::normalizeLine($line);
        }
        usort($normalizedLines, fn(array $a, array $b) => ($a['code'] ?? '') <=> ($b['code'] ?? ''));
        $out['canonical_lines'] = $normalizedLines;

        $out['gross_eligible_ore'] = self::intOrNull($payload['gross_eligible_ore'] ?? null);
        $out['discount_ore'] = self::intOrNull($payload['discount_ore'] ?? null);
        $out['points_redemption_ore'] = self::intOrNull($payload['points_redemption_ore'] ?? null);
        $out['final_eligible_ore'] = self::intOrNull($payload['final_eligible_ore'] ?? null);

        $out['quote_subtotal_ore'] = self::intOrNull($payload['quote_subtotal_ore'] ?? null);
        $out['quote_fees_ore'] = self::intOrNull($payload['quote_fees_ore'] ?? null);
        $out['quote_discounts_ore'] = self::intOrNull($payload['quote_discounts_ore'] ?? null);
        $out['quote_tax_ore'] = self::intOrNull($payload['quote_tax_ore'] ?? null);
        $out['quote_total_ore'] = self::intOrNull($payload['quote_total_ore'] ?? null);

        $out['source'] = self::stringify($payload['source'] ?? null);
        $out['metadata'] = self::canonicalizeMetadata($payload['metadata'] ?? []);

        return $out;
    }

    /** @param array<string,mixed> $line */
    private static function normalizeLine(array $line): array
    {
        return [
            'code' => self::stringify($line['code'] ?? null),
            'category' => self::stringify($line['category'] ?? null),
            'revenue_owner' => self::stringify($line['revenue_owner'] ?? null),
            'amount_ore' => self::intOrNull($line['amount_ore'] ?? null),
            'rewards_eligible' => self::boolOrNull($line['rewards_eligible'] ?? null),
            'refundable' => self::boolOrNull($line['refundable'] ?? null),
            'source' => self::stringify($line['source'] ?? null),
            'calculation_version' => self::stringify($line['calculation_version'] ?? null),
            'metadata' => self::canonicalizeMetadata($line['metadata'] ?? []),
        ];
    }

    /** @param mixed $meta */
    private static function canonicalizeMetadata(mixed $meta): mixed
    {
        if (!is_array($meta)) {
            return $meta;
        }
        $result = [];
        foreach ($meta as $key => $value) {
            $result[$key] = is_array($value) ? self::canonicalizeMetadata($value) : $value;
        }
        ksort($result, SORT_STRING);
        return $result;
    }

    private static function normalizeAcceptedAt(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('c');
        }
        if (is_numeric($value)) {
            $value = '@' . $value;
        }
        $dt = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, (string) $value);
        if ($dt === false) {
            $dt = new \DateTimeImmutable((string) $value);
        }
        return $dt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }

    private static function stringify(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        return (string) $value;
    }

    private static function intOrNull(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }
        if (!is_int($value) && !is_string($value) && !is_float($value)) {
            throw new InvalidArgumentException('CHECKSUM_ORE_INTEGER_REQUIRED');
        }
        return (int) $value;
    }

    private static function boolOrNull(mixed $value): ?bool
    {
        if ($value === null) {
            return null;
        }
        return (bool) $value;
    }
}

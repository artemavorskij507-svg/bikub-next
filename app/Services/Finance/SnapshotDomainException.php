<?php

declare(strict_types=1);

namespace App\Services\Finance;

use RuntimeException;

/**
 * Stable, caller-safe domain exception for quote allocation snapshot operations.
 * Carries a machine-readable code (never raw SQL) plus a human message.
 */
final class SnapshotDomainException extends RuntimeException
{
    public function __construct(
        public readonly string $reasonCode,
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public static function of(string $reasonCode, string $detail = ''): self
    {
        return new self($reasonCode, $detail === '' ? $reasonCode : ($reasonCode . ': ' . $detail));
    }
}

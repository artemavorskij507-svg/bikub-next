<?php

declare(strict_types=1);

namespace App\Services\Rewards;

final readonly class RewardGrantReversalBasis
{
    private function __construct(public string $type, public string $persistedId, public string $idempotencyKey, public string $scope) {}

    public static function trustedFullCancellation(string $type, string $persistedId, string $idempotencyKey): self
    {
        foreach ([$type,$persistedId,$idempotencyKey] as $value) if (trim($value)==='') throw new \InvalidArgumentException('trusted_reversal_basis_invalid');
        return new self($type,$persistedId,$idempotencyKey,'full');
    }

    public static function trustedPartialRefund(string $type, string $persistedId, string $idempotencyKey): never
    {
        throw new \DomainException('trusted_partial_refund_snapshot_missing');
    }

    public function snapshot(): array { return ['type'=>$this->type,'persisted_id'=>$this->persistedId,'scope'=>$this->scope]; }
}

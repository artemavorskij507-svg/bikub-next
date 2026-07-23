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

    public static function verifiedFullRefundSnapshot(\App\Models\RefundAllocationSnapshot $snapshot): self
    {
        $snapshot->loadMissing('lines');
        $canonical = $snapshot->lines->sortBy('ordinal')->values()->map(fn ($line) => [
            'ordinal'=>(int)$line->ordinal,'source_type'=>$line->source_type,'source_id'=>$line->source_id,
            'amount_ore'=>(int)$line->amount_ore,'currency'=>$line->currency,
        ])->all();
        $checksum=hash('sha256',json_encode($canonical,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
        if ($snapshot->scope!=='full' || !hash_equals($snapshot->checksum,$checksum) || array_sum(array_column($canonical,'amount_ore'))!==$snapshot->refund_amount_ore) {
            throw new \DomainException('trusted_full_refund_snapshot_invalid');
        }
        return new self('refund_allocation_snapshot',(string)$snapshot->uuid,'refund-snapshot:'.$snapshot->uuid,'full');
    }

    public static function trustedPartialRefund(string $type, string $persistedId, string $idempotencyKey): never
    {
        throw new \DomainException('trusted_partial_refund_snapshot_missing');
    }

    public function snapshot(): array { return ['type'=>$this->type,'persisted_id'=>$this->persistedId,'scope'=>$this->scope]; }
}

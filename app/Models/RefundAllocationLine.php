<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class RefundAllocationLine extends Model
{
    public $timestamps=false;
    protected $guarded=[];
    protected function casts(): array { return ['ordinal'=>'integer','amount_ore'=>'integer']; }
    protected static function booted(): void
    {
        static::updating(fn () => throw new \DomainException('refund_allocation_snapshot_immutable'));
        static::deleting(fn () => throw new \DomainException('refund_allocation_snapshot_immutable'));
    }
}

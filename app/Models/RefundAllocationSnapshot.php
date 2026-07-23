<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class RefundAllocationSnapshot extends Model
{
    public $timestamps=false;
    protected $guarded=[];
    protected function casts(): array { return ['refund_amount_ore'=>'integer','canonical_allocations'=>'array','created_at'=>'datetime']; }
    protected static function booted(): void
    {
        static::updating(fn () => throw new \DomainException('refund_allocation_snapshot_immutable'));
        static::deleting(fn () => throw new \DomainException('refund_allocation_snapshot_immutable'));
    }
    public function lines() { return $this->hasMany(RefundAllocationLine::class); }
}

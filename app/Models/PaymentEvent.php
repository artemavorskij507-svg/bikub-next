<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentEvent extends Model
{
    public $timestamps=false;
    protected $fillable=['payment_record_id','order_id','actor_id','event_type','provider','provider_reference','idempotency_key','description','payload_hash','canonical_input','canonical_input_hash','metadata','created_at'];
    protected function casts():array{return ['canonical_input'=>'array','metadata'=>'array','created_at'=>'datetime'];}
    protected static function booted(): void
    {
        static::updating(fn () => throw new \DomainException('payment_event_immutable'));
        static::deleting(fn () => throw new \DomainException('payment_event_immutable'));
    }
    public function paymentRecord(){return $this->belongsTo(PaymentRecord::class);}
}

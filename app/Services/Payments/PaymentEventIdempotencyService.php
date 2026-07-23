<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\PaymentEvent;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class PaymentEventIdempotencyService
{
    public function record(string $provider, string $key, string $payloadHash, array $input): PaymentEvent
    {
        $provider=trim($provider); $key=trim($key);
        if ($provider==='' || $key==='' || !preg_match('/^[a-f0-9]{64}$/',$payloadHash)) throw new \InvalidArgumentException('payment_event_idempotency_contract_invalid');
        $canonical=$this->canonicalize($input);
        $json=json_encode($canonical, JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
        $inputHash=hash('sha256',$json);
        return DB::transaction(function () use ($provider,$key,$payloadHash,$canonical,$inputHash) {
            $existing=PaymentEvent::where('provider',$provider)->where('idempotency_key',$key)->first();
            if ($existing) return $this->sameOrConflict($existing,$payloadHash,$inputHash);
            DB::table('payment_events')->insertOrIgnore([
                'payment_record_id'=>$canonical['payment_record_id']??null,'order_id'=>$canonical['order_id']??null,
                'event_type'=>$canonical['event_type'],'provider'=>$provider,'provider_reference'=>$canonical['provider_reference']??null,
                'idempotency_key'=>$key,'payload_hash'=>$payloadHash,'canonical_input'=>json_encode($canonical,JSON_THROW_ON_ERROR),
                'canonical_input_hash'=>$inputHash,'metadata'=>isset($canonical['metadata'])?json_encode($canonical['metadata'],JSON_THROW_ON_ERROR):null,'created_at'=>now(),
            ]);
            $existing=PaymentEvent::where('provider',$provider)->where('idempotency_key',$key)->firstOrFail();
            return $this->sameOrConflict($existing,$payloadHash,$inputHash);
        }, 3);
    }
    private function sameOrConflict(PaymentEvent $event,string $payloadHash,string $inputHash): PaymentEvent
    {
        if (!hash_equals((string)$event->payload_hash,$payloadHash) || !hash_equals((string)$event->canonical_input_hash,$inputHash)) throw new \DomainException('payment_event_idempotency_conflict');
        return $event;
    }
    private function canonicalize(array $value): array
    {
        foreach ($value as $k=>$v) if (is_array($v)) $value[$k]=$this->canonicalize($v);
        if (!array_is_list($value)) ksort($value,SORT_STRING);
        return $value;
    }
}

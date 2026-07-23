<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\PaymentRecord;
use App\Models\RefundAllocationSnapshot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RefundAllocationSnapshotService
{
    public function record(PaymentRecord $payment,string $provider,string $refundId,string $eventKey,string $currency,int $amountOre,array $allocations): RefundAllocationSnapshot
    {
        $currency=strtoupper(trim($currency));
        if ($amountOre<=0 || !preg_match('/^[A-Z]{3}$/',$currency) || $currency!==strtoupper((string)$payment->currency)) throw new \DomainException('refund_allocation_invalid');
        if ($allocations===[]) throw new \DomainException('refund_allocation_invalid');
        $sum=0; $canonical=[];
        foreach (array_values($allocations) as $i=>$line) {
            $lineAmount=(int)($line['amount_ore']??0); $sourceType=trim((string)($line['source_type']??'')); $sourceId=trim((string)($line['source_id']??''));
            if ($lineAmount<=0 || $sourceType==='' || $sourceId==='') throw new \DomainException('refund_allocation_invalid');
            $sum+=$lineAmount; $canonical[]=['ordinal'=>$i,'source_type'=>$sourceType,'source_id'=>$sourceId,'amount_ore'=>$lineAmount,'currency'=>$currency];
        }
        if ($sum!==$amountOre) throw new \DomainException('refund_allocation_total_mismatch');
        $json=json_encode($canonical,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
        $checksum=hash('sha256',$json);
        return DB::transaction(function () use ($payment,$provider,$refundId,$eventKey,$currency,$amountOre,$canonical,$checksum) {
            $existing=RefundAllocationSnapshot::where('provider',$provider)->where('provider_refund_id',$refundId)->first();
            if ($existing) {
                if ($existing->checksum!==$checksum || $existing->refund_amount_ore!==$amountOre) throw new \DomainException('payment_event_idempotency_conflict');
                return $existing;
            }
            $already=(int)RefundAllocationSnapshot::where('payment_record_id',$payment->id)->sum('refund_amount_ore');
            $paymentOre=(int)round(((float)$payment->amount)*100);
            if ($already+$amountOre>$paymentOre) throw new \DomainException('refund_allocation_exceeds_payment');
            $snapshot=RefundAllocationSnapshot::create(['uuid'=>(string)Str::uuid(),'payment_record_id'=>$payment->id,'provider'=>$provider,'provider_refund_id'=>$refundId,'payment_event_idempotency_key'=>$eventKey,'currency'=>$currency,'refund_amount_ore'=>$amountOre,'scope'=>$already===0 && $amountOre===$paymentOre?'full':'partial','canonical_allocations'=>$canonical,'checksum'=>$checksum,'created_at'=>now()]);
            foreach ($canonical as $line) $snapshot->lines()->create($line+['checksum'=>hash('sha256',json_encode($line,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES))]);
            return $snapshot->load('lines');
        },3);
    }
}

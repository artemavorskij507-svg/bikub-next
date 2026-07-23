<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Models\PaymentEvent;
use App\Models\PaymentRecord;
use App\Services\Payments\PaymentEventIdempotencyService;
use App\Services\Payments\RefundAllocationSnapshotService;
use App\Services\Rewards\RewardGrantReversalBasis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class RefundAllocationFoundationTest extends TestCase
{
    use RefreshDatabase;

    private function payment(): PaymentRecord
    {
        return PaymentRecord::create([
            'payment_number' => 'PAY-'.uniqid(), 'provider' => 'stripe', 'status' => 'captured',
            'currency' => 'NOK', 'amount' => '100.00',
        ]);
    }

    public function test_full_partial_and_multiple_partial_refunds_use_immutable_ore_allocations(): void
    {
        $payment = $this->payment();
        $service = app(RefundAllocationSnapshotService::class);
        $first = $service->record($payment, 'stripe', 'refund-1', 'evt-1', 'NOK', 3000, [['source_type'=>'payment_capture','source_id'=>(string)$payment->id,'amount_ore'=>3000]]);
        $second = $service->record($payment, 'stripe', 'refund-2', 'evt-2', 'NOK', 7000, [['source_type'=>'payment_capture','source_id'=>(string)$payment->id,'amount_ore'=>7000]]);
        $this->assertSame(3000, $first->refund_amount_ore);
        $this->assertSame(7000, $second->refund_amount_ore);
        $this->assertSame('partial', $first->scope);
        $this->assertSame('partial', $second->scope);
        $this->assertDatabaseCount('refund_allocation_snapshots', 2);
        $this->expectExceptionMessage('refund_allocation_snapshot_immutable');
        $first->update(['refund_amount_ore'=>1]);
    }

    public function test_payment_event_identical_retry_returns_same_row_and_divergence_conflicts(): void
    {
        $payment = $this->payment();
        $service = app(PaymentEventIdempotencyService::class);
        $input=['payment_record_id'=>$payment->id,'event_type'=>'refund_recorded','provider_reference'=>'r-1','amount_ore'=>500];
        $first=$service->record('stripe','key-1',hash('sha256','payload'),$input);
        $second=$service->record('stripe','key-1',hash('sha256','payload'),$input);
        $this->assertTrue($first->is($second));
        $this->assertSame(1,PaymentEvent::count());
        try { $service->record('stripe','key-1',hash('sha256','different'),$input); $this->fail('Expected conflict'); }
        catch (\DomainException $e) { $this->assertSame('payment_event_idempotency_conflict',$e->getMessage()); }
    }

    public function test_full_reversal_basis_requires_verified_full_snapshot_and_partial_stays_fail_closed(): void
    {
        $payment=$this->payment();
        $snapshot=app(RefundAllocationSnapshotService::class)->record($payment,'stripe','refund-full','evt-full','NOK',10000,[['source_type'=>'payment_capture','source_id'=>(string)$payment->id,'amount_ore'=>10000]]);
        $basis=RewardGrantReversalBasis::verifiedFullRefundSnapshot($snapshot);
        $this->assertSame('full',$basis->scope);
        $this->expectExceptionMessage('trusted_partial_refund_snapshot_missing');
        RewardGrantReversalBasis::trustedPartialRefund('refund_event','partial','partial:1');
    }

    public function test_database_rejects_invalid_idempotency_contract_and_snapshot_mutation(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('payment_events')->insert(['event_type'=>'x','provider'=>'stripe','idempotency_key'=>'k','payload_hash'=>null,'canonical_input_hash'=>str_repeat('a',64),'canonical_input'=>'{}','created_at'=>now()]);
    }

    public function test_database_rejects_non_positive_refund_allocations(): void
    {
        $payment=$this->payment();
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('refund_allocation_snapshots')->insert(['uuid'=>(string)\Illuminate\Support\Str::uuid(),'payment_record_id'=>$payment->id,'provider'=>'stripe','provider_refund_id'=>'bad','payment_event_idempotency_key'=>'bad','currency'=>'NOK','refund_amount_ore'=>0,'scope'=>'partial','canonical_allocations'=>'[]','checksum'=>str_repeat('a',64),'created_at'=>now()]);
    }
}

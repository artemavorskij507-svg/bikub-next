<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use App\Services\Finance\SnapshotDomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Phase 2A1-C2: atomic accepted-allocation snapshot on manual quote acceptance.
 *
 * When a supported typed manual quote is accepted, exactly one immutable
 * accepted allocation snapshot is persisted atomically with the quote acceptance.
 * Unsupported (legacy / untyped) quotes fail closed and cannot enter the new
 * trusted acceptance path. This slice never grants rewards, never mutates loyalty
 * balances/ledger, never reserves payment, and never changes order status.
 */
final class ManualQuoteAcceptanceSnapshotTest extends TestCase
{
    use RefreshDatabase;

    private ManualQuoteService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(ManualQuoteService::class);
        Config::set('reward_benefits.activation_enabled', true);
    }

    private function scenario(): ServiceScenario
    {
        return ServiceScenario::firstOrCreate(
            ['scenario_key' => 'test.snapshot'],
            ['slug' => 'test-snapshot', 'title' => 'Test Snapshot', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
    }

    private function order(): Order
    {
        $user = User::factory()->create();
        $scenario = $this->scenario();

        return Order::create([
            'order_number' => 'ORD-' . \Illuminate\Support\Str::random(10),
            'customer_id' => $user->id,
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => $scenario->scenario_key,
            'customer_name' => 'Guest',
            'customer_email' => 'guest@example.test',
            'status' => 'submitted',
            'payment_status' => 'not_required',
            'currency' => 'NOK',
            'source' => 'public_manual_quote',
            'locale' => 'en',
            'metadata' => ['intake' => ['quote_type' => true]],
        ]);
    }

    private function bikubeServiceLine(int $ore, string $code = 'svc_1'): array
    {
        return [
            'code' => $code,
            'label' => 'BiKuBe service fee',
            'category' => 'service_fee',
            'amount_ore' => $ore,
            'revenue_owner' => 'bikube',
            'rewards_eligible' => true,
            'refundable' => false,
            'source' => 'manual_quote_preparation',
            'calculation_version' => 'v1',
            'metadata' => [],
        ];
    }

    private function prepareTypedQuote(Order $order, User $actor, int $ore = 10000): OrderPriceQuote
    {
        return $this->service->prepare($order, $actor, [
            'subtotal' => number_format($ore / 100, 2, '.', ''),
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => number_format($ore / 100, 2, '.', ''),
            'currency' => 'NOK',
            'canonical_lines' => [$this->bikubeServiceLine($ore)],
        ]);
    }

    // ---------------------------------------------------------------------
    // Supported acceptance
    // ---------------------------------------------------------------------

    public function test_supported_typed_quote_acceptance_creates_snapshot(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);

        $accepted = $this->service->accept($order, $actor);

        $this->assertSame('quote_accepted', $accepted->status);
        $this->assertNotNull($accepted->accepted_at);
        $this->assertSame($actor->id, $accepted->accepted_by_user_id);

        $snapshot = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $accepted->id)->first();
        $this->assertNotNull($snapshot);
        $this->assertSame($actor->id, $snapshot->accepted_by_user_id);
        $this->assertSame(10000, $snapshot->eligible_bikube_owned_amount_ore);
        $this->assertCount(1, $snapshot->canonical_lines);
    }

    public function test_quote_and_snapshot_commit_atomically(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);

        $this->service->accept($order, $actor);

        $this->assertSame(1, OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->count());
        $this->assertSame('quote_accepted', $quote->refresh()->status);
    }

    public function test_accepted_by_persisted_on_quote_and_snapshot(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);

        $this->service->accept($order, $actor);

        $quote->refresh();
        $snapshot = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->firstOrFail();
        $this->assertSame($actor->id, $quote->accepted_by_user_id);
        $this->assertSame($actor->id, $snapshot->accepted_by_user_id);
    }

    public function test_order_status_not_changed_only_payment_status(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $this->prepareTypedQuote($order, $actor);

        $this->service->accept($order, $actor);

        $order->refresh();
        $this->assertSame('submitted', $order->status->value);
        $this->assertSame('pending', $order->payment_status->value);
    }

    public function test_no_reward_balance_or_ledger_mutation(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $this->prepareTypedQuote($order, $actor);
        $balBefore = RewardLoyaltyBalance::query()->count();
        $ledgerBefore = RewardPointLedger::query()->count();

        $this->service->accept($order, $actor);

        $this->assertSame($balBefore, RewardLoyaltyBalance::query()->count());
        $this->assertSame($ledgerBefore, RewardPointLedger::query()->count());
    }

    public function test_no_payment_action_on_acceptance(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $this->prepareTypedQuote($order, $actor);

        $this->service->accept($order, $actor);

        $this->assertSame(0, $order->paymentRecords()->count());
    }

    public function test_acceptance_event_emitted_only_after_commit(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $this->prepareTypedQuote($order, $actor);

        $this->service->accept($order, $actor);

        $event = $order->events()->where('event_type', 'manual_quote.accepted')->first();
        $this->assertNotNull($event);
        $this->assertSame(true, $event->payload['canonical_snapshot_created'] ?? null);
    }

    // ---------------------------------------------------------------------
    // Rollback on failure
    // ---------------------------------------------------------------------

    public function test_reconciliation_failure_rolls_back_quote(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);

        // Tamper quote total so canonical lines no longer reconcile against totals.
        $quote->update(['total' => '50.00']);

        $this->expectException(ValidationException::class);
        try {
            $this->service->accept($order, $actor);
        } finally {
            $quote->refresh();
            $this->assertSame('quote_prepared', $quote->status, 'quote must remain unprepared after rollback');
            $this->assertNull($quote->accepted_at);
            $this->assertNull($quote->accepted_by_user_id);
            $this->assertSame('not_required', $order->refresh()->payment_status->value, 'payment status must be unchanged after rollback');
            $this->assertSame(0, OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->count());
            $this->assertSame(0, $order->events()->where('event_type', 'manual_quote.accepted')->count());
        }
    }

    // ---------------------------------------------------------------------
    // Fail-closed legacy / unsupported
    // ---------------------------------------------------------------------

    public function test_missing_canonical_allocation_fails_closed(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        // Legacy preparation path: no canonical lines -> canonical_allocation null.
        $quote = $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
        ]);
        $this->assertNull($quote->canonical_allocation);

        $this->expectException(ValidationException::class);
        $this->service->accept($order, $actor);
    }

    public function test_arbitrary_breakdown_does_not_help(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
        ]);
        // Manually stuff a breakdown; canonical still null -> must fail closed.
        $quote->update(['breakdown' => [['code' => 'manual_service_price', 'label' => 'x', 'amount' => 100]]]);

        $this->expectException(ValidationException::class);
        $this->service->accept($order, $actor);
    }

    public function test_declined_quote_cannot_be_accepted(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);
        $quote->update(['status' => 'quote_declined']);

        $this->expectException(ValidationException::class);
        $this->service->accept($order, $actor);
    }

    public function test_unprepared_quote_cannot_be_accepted(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->service->accept($order, $actor);
    }

    public function test_wrong_order_quote_rejected(): void
    {
        $order = $this->order();
        $other = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);
        // Reassign quote to a different order without changing canonical.
        $quote->update(['order_id' => $other->id]);

        $this->expectException(ValidationException::class);
        $this->service->accept($order, $actor);
    }

    public function test_malformed_canonical_allocation_rejected(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);
        // Tamper canonical lines into an invalid shape.
        $alloc = $quote->canonical_allocation;
        $alloc['lines'][0]['amount_ore'] = -5;
        $quote->update(['canonical_allocation' => $alloc]);

        $this->expectException(ValidationException::class);
        $this->service->accept($order, $actor);
    }

    public function test_stale_allocation_not_reconciling_with_totals_rejected(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);
        $quote->update(['total' => '1.00']);

        $this->expectException(ValidationException::class);
        $this->service->accept($order, $actor);
    }

    // ---------------------------------------------------------------------
    // Idempotent retry
    // ---------------------------------------------------------------------

    public function test_retry_returns_existing_snapshot(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);

        $first = $this->service->accept($order, $actor);
        $second = $this->service->accept($order, $actor);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->count());
    }

    public function test_retry_preserves_accepted_at_and_accepted_by(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);

        $first = $this->service->accept($order, $actor);
        $this->service->accept($order, $actor);

        $quote->refresh();
        $this->assertSame($first->accepted_at->timestamp, $quote->accepted_at->timestamp);
        $this->assertSame($actor->id, $quote->accepted_by_user_id);
    }

    public function test_retry_by_different_user_keeps_original_accepted_by(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $other = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);

        $this->service->accept($order, $actor);
        // A different user retries; the original accepting user must be preserved.
        $this->service->accept($order, $other);

        $quote->refresh();
        $this->assertSame($actor->id, $quote->accepted_by_user_id);
        $snapshot = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->firstOrFail();
        $this->assertSame($actor->id, $snapshot->accepted_by_user_id);
        $this->assertSame(1, OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->count());
    }

    public function test_retry_does_not_duplicate_side_effects(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $this->prepareTypedQuote($order, $actor);

        $this->service->accept($order, $actor);
        $this->service->accept($order, $actor);

        $this->assertSame(1, $order->events()->where('event_type', 'manual_quote.accepted')->count());
        $this->assertSame(1, OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $order->latestPriceQuote()->id)->count());
    }

    public function test_divergent_retry_conflicts(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);

        $this->service->accept($order, $actor);

        // Diverge canonical content after acceptance.
        $alloc = $quote->refresh()->canonical_allocation;
        $alloc['lines'][0]['amount_ore'] = 3000;
        $quote->update(['canonical_allocation' => $alloc]);

        $this->expectException(ValidationException::class);
        try {
            $this->service->accept($order, $actor);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first();
            // Safe, stable conflict message — must not leak raw internal strings.
            $this->assertStringNotContainsString('QUOTE_EQUATION_MISMATCH', $msg);
            $this->assertStringNotContainsString('CANONICAL_QUOTE_TOTAL_DIVERGENCE', $msg);
            $this->assertStringContainsString('cannot be accepted', $msg);
            throw $e;
        }
    }

    // ---------------------------------------------------------------------
    // Immutability of snapshot
    // ---------------------------------------------------------------------

    public function test_snapshot_remains_immutable(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();
        $quote = $this->prepareTypedQuote($order, $actor);
        $this->service->accept($order, $actor);

        $snapshot = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->firstOrFail();

        $this->expectException(\Throwable::class);
        $snapshot->update(['eligible_bikube_owned_amount_ore' => 999]);
    }
}

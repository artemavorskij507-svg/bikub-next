<?php

declare(strict_types=1);

namespace Tests\Feature\Controllers;

use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Customer-facing contract for AccountManualQuoteController::accept().
 * Verifies the real route renders a safe redirect+message on canonical
 * failure and a successful redirect on a supported typed quote. Asserts no
 * internal exception text, SQL, table names or raw checksum values leak.
 */
final class AccountManualQuoteAcceptanceControllerTest extends TestCase
{
    use RefreshDatabase;

    private function scenario(): ServiceScenario
    {
        return ServiceScenario::firstOrCreate(
            ['scenario_key' => 'test.snapshot'],
            ['slug' => 'test-snapshot', 'title' => 'Test Snapshot', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
    }

    private function makeOrder(User $user): Order
    {
        return Order::create([
            'order_number' => 'ORD-' . \Illuminate\Support\Str::random(10),
            'customer_id' => $user->id,
            'service_scenario_id' => $this->scenario()->id,
            'service_scenario_key' => 'test.snapshot',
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

    private function prepareTypedQuote(Order $order, User $user): void
    {
        /** @var ManualQuoteService $service */
        $service = app(ManualQuoteService::class);
        $service->prepare($order, $user, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => [
                [
                    'code' => 'svc_1',
                    'label' => 'Service',
                    'category' => 'service_fee',
                    'amount_ore' => 10000,
                    'revenue_owner' => 'bikube',
                    'rewards_eligible' => true,
                    'refundable' => false,
                    'source' => 'manual_quote_preparation',
                    'calculation_version' => 'v1',
                    'metadata' => [],
                ],
            ],
        ]);
    }

    private function assertNoInternalLeak(\Illuminate\Testing\TestResponse $response, array $bag): void
    {
        $text = (string) $response->getContent();
        foreach (['QUOTE_EQUATION_MISMATCH', 'CANONICAL_QUOTE_TOTAL_DIVERGENCE', 'SQLSTATE', 'order_price_quote_allocation_snapshots', 'checksum', 'SELECT', 'INSERT'] as $leak) {
            $this->assertStringNotContainsString($leak, $text, "Leak detected: {$leak}");
        }
        foreach ($bag as $msg) {
            foreach (['QUOTE_EQUATION_MISMATCH', 'SQLSTATE', 'order_price_quote_allocation_snapshots', 'checksum'] as $leak) {
                $this->assertStringNotContainsString($leak, (string) $msg, "Leak in session: {$leak}");
            }
        }
    }

    public function test_canonical_allocation_missing_redirects_back_with_safe_message(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);
        // Legacy preparation path: no canonical lines -> canonical_allocation null.
        /** @var ManualQuoteService $service */
        $service = app(ManualQuoteService::class);
        $service->prepare($order, $user, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
        ]);

        $response = $this->actingAs($user)
            ->post(route("account.orders.manual-quote.accept", $order));

        $response->assertRedirect();
        $response->assertSessionHasErrors('quote');
        $errors = session('errors')->get('quote');
        $this->assertNotEmpty($errors);
        $msg = (string) $errors[0];
        $this->assertStringContainsString('cannot be accepted', $msg);
        $this->assertNoInternalLeak($response, [$msg]);

        // No snapshot, no quote mutation.
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 0);
        $this->assertNull($order->refresh()->accepted_at);
    }

    public function test_supported_typed_quote_acceptance_redirects_successfully(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);
        $this->prepareTypedQuote($order, $user);

        $response = $this->actingAs($user)
            ->post(route("account.orders.manual-quote.accept", $order));

        $response->assertRedirect();
        $response->assertSessionHas('status');
        $quote = $order->refresh()->latestPriceQuote();
        $this->assertNotNull($quote->accepted_at);
        $this->assertSame($user->id, $quote->accepted_by_user_id);
        $this->assertSame(1, DB::table('order_price_quote_allocation_snapshots')->count());
        $this->assertSame('pending', $order->refresh()->payment_status->value);
    }

    public function test_accept_without_referer_uses_safe_dashboard_fallback(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);
        $this->prepareTypedQuote($order, $user);

        // No Referer header -> back() falls back to the existing customer route.
        $response = $this->actingAs($user)
            ->post(route('account.orders.manual-quote.accept', $order));

        $response->assertRedirect(route('account.dashboard'));
        $this->assertSame(1, DB::table('order_price_quote_allocation_snapshots')->count());
    }

    public function test_decline_redirects_without_missing_route_failure(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);
        $this->prepareTypedQuote($order, $user);

        $response = $this->actingAs($user)
            ->post(route('account.orders.manual-quote.decline', $order), ['reason' => 'not needed']);

        $response->assertRedirect();
        $response->assertSessionHas('status');
        $quote = $order->refresh()->latestPriceQuote();
        $this->assertSame('quote_declined', $quote->status);
        // Decline must not create an acceptance snapshot or change payment status.
        $this->assertSame(0, DB::table('order_price_quote_allocation_snapshots')->count());
        $this->assertSame('not_required', $order->refresh()->payment_status->value);
        $this->assertNull($quote->accepted_at);
    }
}

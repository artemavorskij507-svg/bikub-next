<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderPriceQuoteAllocationSnapshot> */
class OrderPriceQuoteAllocationSnapshotFactory extends Factory
{
    protected $model = OrderPriceQuoteAllocationSnapshot::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $scenario = app(ServiceScenario::class)::firstOrCreate(
            ['scenario_key' => 'test.snapshot.factory'],
            ['slug' => 'test-snapshot-factory', 'title' => 'Test Snapshot Factory', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
        $order = Order::factory()->create(['service_scenario_id' => $scenario->id]);
        $quote = OrderPriceQuote::factory()->create(['order_id' => $order->id, 'status' => 'quote_accepted', 'accepted_at' => now()]);
        $user = User::factory()->create();

        return [
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'order_id' => $order->id,
            'order_price_quote_id' => $quote->id,
            'accepted_by_user_id' => $user->id,
            'accepted_at' => now(),
            'calculation_version' => 'v1',
            'canonical_lines' => [['code' => 'service', 'amount_ore' => 10000]],
            'gross_bikube_eligible_ore' => 10000,
            'internal_discount_ore' => 0,
            'points_redemption_ore' => 0,
            'eligible_bikube_owned_amount_ore' => 10000,
            'quote_subtotal_ore' => 10000,
            'quote_fees_ore' => 0,
            'quote_discounts_ore' => 0,
            'quote_tax_ore' => 0,
            'quote_total_ore' => 10000,
            'checksum' => str_repeat('a', 64),
            'source' => 'test',
            'metadata' => [],
        ];
    }
}

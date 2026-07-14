<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Support\Orders\OrderTruth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Proves the unified OrderTruth::workerNextAction() reproduces exactly the
 * historic WorkerOrderWorkflowService::nextAction() logic that it replaced.
 * The reference closure below is a verbatim copy of the pre-refactor method.
 */
class OrderTruthNextActionParityTest extends TestCase
{
    use RefreshDatabase;

    private function legacyNextAction(Order $order): ?array
    {
        $hasEvent = fn (Order $o, string $e): bool => $o->events()->where('event_type', $e)->exists();

        if (str_starts_with((string) $order->service_scenario_key, 'delivery.groceries')
            && in_array($order->status, [OrderStatus::Accepted, OrderStatus::InProgress], true)
            && $order->activeDispatchAssignment()?->status === 'accepted') {
            return ['key' => 'shopping', 'label' => 'Open shopping list'];
        }

        return match ($order->status) {
            OrderStatus::Submitted => ['key' => 'accept', 'label' => 'Accept assignment'],
            OrderStatus::Accepted => ['key' => 'start', 'label' => 'Start order'],
            OrderStatus::InProgress => ! $hasEvent($order, 'worker.arrived_pickup')
                ? ['key' => 'arrived-pickup', 'label' => 'Arrived at pickup']
                : (! $hasEvent($order, 'worker.picked_up')
                    ? ['key' => 'picked-up', 'label' => 'Confirm pickup']
                    : (! $hasEvent($order, 'worker.arrived_dropoff')
                        ? ['key' => 'arrived-dropoff', 'label' => 'Arrived at drop-off']
                        : ['key' => null, 'label' => 'Submit completion proof before final completion'])),
            default => null,
        };
    }

    private function makeOrder(OrderStatus $status, string $key): Order
    {
        $scenario = ServiceScenario::create([
            'scenario_key' => $key.'.'.uniqid(),
            'slug' => 'parity-'.uniqid(),
            'title' => 'Parity',
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);

        return Order::create([
            'order_number' => 'ORD-P-'.uniqid(),
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => $key,
            'customer_name' => 'Parity',
            'customer_email' => 'p@example.test',
            'status' => $status,
            'payment_status' => PaymentStatus::Pending,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ])->refresh();
    }

    public function test_new_next_action_matches_legacy_across_statuses_and_scenarios(): void
    {
        foreach (['delivery.parcel', 'delivery.groceries'] as $key) {
            foreach (OrderStatus::cases() as $status) {
                $order = $this->makeOrder($status, $key);
                $this->assertSame(
                    $this->legacyNextAction($order),
                    OrderTruth::for($order)->workerNextAction(),
                    "next-action drift for {$key} / {$status->value}"
                );
            }
        }
    }

    public function test_new_next_action_matches_legacy_for_accepted_grocery_assignment(): void
    {
        $order = $this->makeOrder(OrderStatus::Accepted, 'delivery.groceries');
        $worker = User::factory()->create();
        DispatchAssignment::create([
            'order_id' => $order->id,
            'assigned_user_id' => $worker->id,
            'assigned_by_user_id' => $worker->id,
            'status' => 'accepted',
            'assignment_type' => 'manual',
            'assigned_at' => now(),
            'accepted_at' => now(),
        ]);
        $order->refresh();

        $this->assertSame($this->legacyNextAction($order), OrderTruth::for($order)->workerNextAction());
        $this->assertSame('shopping', OrderTruth::for($order)->workerNextAction()['key']);
    }
}

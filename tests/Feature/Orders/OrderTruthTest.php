<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Support\Orders\OrderTruth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTruthTest extends TestCase
{
    use RefreshDatabase;

    private function seedOperationsSettings(): void
    {
        // Only the operational booleans are absent in a fresh schema; the
        // vipps_* / provider_key properties are already seeded by the app's
        // own settings migrations. Add each defensively.
        $repository = app(\Spatie\LaravelSettings\SettingsRepositories\SettingsRepository::class);
        $defaults = [
            'dispatch_enabled' => false,
            'gps_tracking_enabled' => false,
            'payment_provider_enabled' => false,
            'customer_tracking_enabled' => false,
            'manual_review_required_default' => false,
        ];
        foreach ($defaults as $name => $value) {
            if (! $repository->checkIfPropertyExists('operations', $name)) {
                $repository->createProperty('operations', $name, $value);
            }
        }
    }

    private function scenario(string $key = 'delivery.parcel'): ServiceScenario
    {
        $suffix = uniqid();

        return ServiceScenario::create([
            'scenario_key' => $key.'.'.$suffix,
            'slug' => str_replace('.', '-', $key).'-'.$suffix,
            'title' => 'Truth Test '.$key,
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);
    }

    private function order(OrderStatus $status, string $key = 'delivery.parcel', PaymentStatus $pay = PaymentStatus::Pending): Order
    {
        $scenario = $this->scenario($key);

        return Order::create([
            'order_number' => 'ORD-'.$status->value.'-'.uniqid(),
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => $key,
            'customer_name' => 'Truth Guest',
            'customer_email' => 'guest@example.test',
            'status' => $status,
            'payment_status' => $pay,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ])->refresh();
    }

    public function test_operational_status_and_next_action_per_status(): void
    {
        $cases = [
            [OrderStatus::Draft, null],
            [OrderStatus::Submitted, 'accept'],
            [OrderStatus::Accepted, 'start'],
            [OrderStatus::InProgress, 'arrived-pickup'],
            [OrderStatus::Completed, null],
            [OrderStatus::Cancelled, null],
        ];

        foreach ($cases as [$status, $expectedKey]) {
            $order = $this->order($status);
            $truth = OrderTruth::for($order);

            $this->assertSame($status, $truth->operationalStatus(), "status accessor for {$status->value}");
            $this->assertSame($expectedKey, $truth->workerNextAction()['key'] ?? null, "next-action for {$status->value}");
        }
    }

    public function test_board_column_membership_per_status(): void
    {
        $expected = [
            'draft' => ['Submitted'],
            'submitted' => ['Submitted', 'Waiting Dispatch'],
            'accepted' => ['Waiting Dispatch'],
            'in_progress' => ['In Progress'],
            'completed' => ['Completed'],
            'cancelled' => ['Cancelled'],
        ];

        foreach ($expected as $statusValue => $columns) {
            $order = $this->order(OrderStatus::from($statusValue));
            $truth = OrderTruth::for($order);

            foreach (OrderTruth::boardColumns() as $column) {
                $this->assertSame(
                    in_array($column, $columns, true),
                    $truth->matchesBoardColumn($column),
                    "Order status {$statusValue} column {$column} bucketing mismatch"
                );
            }
        }
    }

    public function test_assignment_moves_order_out_of_waiting_dispatch_into_assigned(): void
    {
        $order = $this->order(OrderStatus::Accepted);
        $worker = User::factory()->create();
        DispatchAssignment::create([
            'order_id' => $order->id,
            'assigned_user_id' => $worker->id,
            'assigned_by_user_id' => $worker->id,
            'status' => 'assigned',
            'assignment_type' => 'manual',
            'assigned_at' => now(),
        ]);
        $truth = OrderTruth::for($order->refresh());

        $this->assertTrue($truth->isAssigned());
        $this->assertSame('assigned', $truth->assignmentStatus());
        $this->assertFalse($truth->matchesBoardColumn('Waiting Dispatch'));
        $this->assertTrue($truth->matchesBoardColumn('Assigned'));
    }

    public function test_grocery_shopping_phase_next_action_requires_accepted_assignment(): void
    {
        $order = $this->order(OrderStatus::Accepted, 'delivery.groceries');
        $worker = User::factory()->create();
        $assignment = DispatchAssignment::create([
            'order_id' => $order->id,
            'assigned_user_id' => $worker->id,
            'assigned_by_user_id' => $worker->id,
            'status' => 'accepted',
            'assignment_type' => 'manual',
            'assigned_at' => now(),
            'accepted_at' => now(),
        ]);

        $this->assertSame('shopping', OrderTruth::for($order->refresh())->workerNextAction()['key']);

        // Downgrade acceptance: falls back to the generic ladder (start).
        $assignment->update(['status' => 'assigned']);
        $this->assertSame('start', OrderTruth::for($order->refresh())->workerNextAction()['key']);
    }

    public function test_proof_status_reflects_latest_completion_proof(): void
    {
        $order = $this->order(OrderStatus::InProgress, 'delivery.groceries');
        $worker = User::factory()->create();
        $this->assertSame('not_submitted', OrderTruth::for($order)->proofStatus());

        OrderCompletionProof::create([
            'order_id' => $order->id,
            'worker_id' => $worker->id,
            'status' => 'submitted',
            'proof_type' => 'text',
            'worker_note' => 'proof',
            'submitted_at' => now(),
        ]);

        $this->assertSame('submitted', OrderTruth::for($order->refresh())->proofStatus());
    }

    public function test_payment_hold_short_circuits_execution_ladder(): void
    {
        $order = $this->order(OrderStatus::InProgress, 'delivery.parcel', PaymentStatus::Failed);
        $state = OrderTruth::for($order)->workerExecutionState([]);

        $this->assertTrue(OrderTruth::for($order)->isPaymentHold());
        $this->assertSame('Payment hold', $state['state_label']);
        $this->assertSame('payment-hold', $state['next_action']['key']);
    }

    public function test_attention_delegates_to_health_service_and_returns_reasons(): void
    {
        $this->seedOperationsSettings();
        $order = $this->order(OrderStatus::Submitted);
        $attention = OrderTruth::for($order)->attention();

        // Delegation contract: OrderTruth must return exactly what the health
        // service returns (it composes it in, never re-implements it).
        $this->assertEquals(
            app(\App\Services\Orders\OrderHealthService::class)->evaluate($order),
            $attention
        );

        $this->assertIsArray($attention);
        // No customer + no quote + no assignment => several attention reasons.
        $this->assertNotEmpty($attention);
        $this->assertArrayHasKey('severity', $attention[0]);
    }
}

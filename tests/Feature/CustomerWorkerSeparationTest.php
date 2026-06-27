<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\PaymentRecord;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Account\CustomerOwnershipService;
use App\Services\Finance\PaymentReadinessService;
use App\Services\Orders\OrderCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerWorkerSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_cannot_be_linked_as_customer_for_own_order(): void
    {
        [$order, $worker, $actor] = $this->selfConfirmedFixture();

        $this->expectException(ValidationException::class);

        app(CustomerOwnershipService::class)->linkOrderToCustomer(
            $order,
            $worker,
            $actor,
            'C1.4 regression: must block worker-as-customer ownership link.'
        );
    }

    public function test_worker_cannot_accept_or_dispute_own_completion_proof_as_customer(): void
    {
        [$order, $worker] = $this->selfConfirmedFixture();
        $proof = $order->completionProofs()->latest()->first();
        $order->update(['customer_id' => $worker->id]);

        $this->expectException(ValidationException::class);
        app(OrderCompletionService::class)->acceptByCustomer($proof, $worker, 'self accept should fail');
    }

    public function test_worker_cannot_dispute_own_completion_proof_as_customer(): void
    {
        [$order, $worker] = $this->selfConfirmedFixture();
        $proof = $order->completionProofs()->latest()->first();
        $order->update(['customer_id' => $worker->id]);

        $this->expectException(ValidationException::class);
        app(OrderCompletionService::class)->disputeByCustomer($proof, $worker, 'self dispute should fail');
    }

    public function test_capture_readiness_blocks_self_confirmed_completion(): void
    {
        [$order, $worker] = $this->selfConfirmedFixture();
        $order->update([
            'customer_id' => $worker->id,
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Reserved,
            'completed_at' => now(),
        ]);
        $order->completionProofs()->latest()->first()->update([
            'status' => 'accepted',
            'accepted_at' => now(),
            'reviewed_by_customer_id' => $worker->id,
        ]);
        PaymentRecord::create([
            'payment_number' => 'PAY-C14-TEST',
            'order_id' => $order->id,
            'customer_id' => $worker->id,
            'provider' => 'stripe',
            'provider_reference' => 'pi_c14_test',
            'status' => 'reserved',
            'currency' => 'NOK',
            'amount' => 58.85,
            'metadata' => [
                'stripe_pi_status' => 'requires_capture',
                'capture_method' => 'manual',
                'amount_capturable' => 5885,
                'amount_received' => 0,
            ],
            'authorized_at' => now(),
        ]);

        $readiness = app(PaymentReadinessService::class)->getOrderPaymentReadModel($order->refresh());

        $this->assertFalse($readiness['capture_allowed']);
        $this->assertContains('Completion proof was self-confirmed by the worker/proof submitter.', $readiness['capture_blockers']);
        $this->assertContains('Completion proof reviewer is or was assigned as worker for this order.', $readiness['capture_blockers']);
    }

    private function selfConfirmedFixture(): array
    {
        $worker = User::factory()->create(['email' => 'worker-c14@example.test']);
        $actor = User::factory()->create(['email' => 'actor-c14@example.test']);
        $scenario = ServiceScenario::create([
            'scenario_key' => 'delivery.groceries.c14',
            'slug' => 'delivery-groceries-c14',
            'title' => 'C1.4 Test Groceries',
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);
        $order = Order::create([
            'order_number' => 'ORD-C14-TEST',
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => 'delivery.groceries',
            'customer_name' => 'C1.4 Test Guest',
            'customer_email' => 'guest-c14@example.test',
            'status' => OrderStatus::InProgress,
            'payment_status' => PaymentStatus::Reserved,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ]);
        $assignment = DispatchAssignment::create([
            'order_id' => $order->id,
            'assigned_user_id' => $worker->id,
            'assigned_by_user_id' => $actor->id,
            'status' => 'accepted',
            'assignment_type' => 'manual',
            'assigned_at' => now(),
            'accepted_at' => now(),
        ]);
        OrderCompletionProof::create([
            'order_id' => $order->id,
            'dispatch_assignment_id' => $assignment->id,
            'worker_id' => $worker->id,
            'status' => 'submitted',
            'proof_type' => 'text',
            'worker_note' => 'C1.4 test proof',
            'submitted_at' => now(),
        ]);

        return [$order->refresh(), $worker, $actor];
    }
}

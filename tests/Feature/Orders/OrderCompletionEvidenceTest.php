<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Orders\OrderCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderCompletionEvidenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function scenario(string $key): ServiceScenario
    {
        $suffix = uniqid();

        return ServiceScenario::create([
            'scenario_key' => $key.'.'.$suffix,
            'slug' => str_replace('.', '-', $key).'-'.$suffix,
            'title' => 'Evidence Test '.$key,
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);
    }

    private function inProgressOrderWithWorker(string $scenarioKey = 'delivery.groceries'): array
    {
        $worker = User::factory()->create();
        $scenario = $this->scenario($scenarioKey);
        $order = Order::create([
            'order_number' => 'ORD-EV-'.uniqid(),
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => $scenarioKey,
            'customer_name' => 'Evidence Guest',
            'customer_email' => 'evidence@example.test',
            'status' => OrderStatus::InProgress,
            'payment_status' => PaymentStatus::Reserved,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ]);
        DispatchAssignment::create([
            'order_id' => $order->id,
            'assigned_user_id' => $worker->id,
            'assigned_by_user_id' => $worker->id,
            'status' => 'accepted',
            'assignment_type' => 'manual',
            'assigned_at' => now(),
            'accepted_at' => now(),
        ]);
        $order->events()->create(['event_type' => 'worker.shopping_completed', 'created_at' => now()]);
        $order->events()->create(['event_type' => 'worker.arrived_dropoff', 'created_at' => now()]);

        return [$order->refresh(), $worker];
    }

    public function test_worker_can_submit_photo_evidence_with_a_file_and_it_is_stored_via_media_library(): void
    {
        [$order, $worker] = $this->inProgressOrderWithWorker();
        $file = UploadedFile::fake()->image('pickup.jpg', 100, 100);

        $proof = app(OrderCompletionService::class)->submitProof($order, $worker, [
            'proof_type' => 'photo_pickup',
            'file' => $file,
        ]);

        $this->assertSame('photo_pickup', $proof->proof_type);
        $this->assertSame('submitted', $proof->status);
        $this->assertNotNull($proof->file_checksum);
        $this->assertCount(1, $proof->getMedia('completion_proof_evidence'));
    }

    public function test_duplicate_submission_with_the_same_idempotency_key_returns_the_existing_proof(): void
    {
        [$order, $worker] = $this->inProgressOrderWithWorker();
        $service = app(OrderCompletionService::class);

        $first = $service->submitProof($order, $worker, ['proof_type' => 'photo_pickup', 'idempotency_key' => 'retry-key-1']);
        $second = $service->submitProof($order, $worker, ['proof_type' => 'photo_pickup', 'idempotency_key' => 'retry-key-1']);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, OrderCompletionProof::where('order_id', $order->id)->count());
    }

    public function test_canSubmitProof_is_scoped_per_type_so_pickup_evidence_does_not_block_delivery_or_final_proof(): void
    {
        [$order, $worker] = $this->inProgressOrderWithWorker();
        $service = app(OrderCompletionService::class);

        $service->submitProof($order, $worker, ['proof_type' => 'photo_pickup']);

        $this->assertTrue($service->canSubmitProof($order->refresh(), $worker, 'photo_delivery')['allowed']);
        $this->assertTrue($service->canSubmitProof($order, $worker, 'text')['allowed']);
        $this->assertFalse($service->canSubmitProof($order, $worker, 'photo_pickup')['allowed'], 'A second pickup submission of the same type should be blocked while one is active.');
    }

    public function test_required_and_outstanding_proof_types_reflect_scenario_config(): void
    {
        [$order, $worker] = $this->inProgressOrderWithWorker('delivery.groceries');
        $service = app(OrderCompletionService::class);

        $this->assertSame(['photo_pickup', 'photo_delivery'], $service->requiredProofTypes($order));
        $this->assertSame(['photo_pickup', 'photo_delivery'], $service->outstandingRequiredProofTypes($order));

        $service->submitProof($order, $worker, ['proof_type' => 'photo_pickup']);

        $this->assertSame(['photo_delivery'], $service->outstandingRequiredProofTypes($order->refresh()));
    }

    public function test_admin_can_approve_reject_and_request_revision_on_supplementary_evidence_only(): void
    {
        [$order, $worker] = $this->inProgressOrderWithWorker();
        $admin = User::factory()->create();
        $service = app(OrderCompletionService::class);

        $pickup = $service->submitProof($order, $worker, ['proof_type' => 'photo_pickup']);
        $approved = $service->approveEvidence($pickup, $admin, 'Looks good');
        $this->assertSame('admin_approved', $approved->status);
        $this->assertSame($admin->id, $approved->reviewed_by_admin_id);
        $this->assertNotNull($approved->admin_reviewed_at);

        $damage = $service->submitProof($order->refresh(), $worker, ['proof_type' => 'photo_damage']);
        $rejected = $service->rejectEvidence($damage, $admin, 'Photo is blurry');
        $this->assertSame('admin_rejected', $rejected->status);
        $this->assertSame('Photo is blurry', $rejected->admin_note);

        $receipt = $service->submitProof($order->refresh(), $worker, ['proof_type' => 'photo_receipt']);
        $revision = $service->requestEvidenceRevision($receipt, $admin, 'Please retake, receipt is cut off');
        $this->assertSame('revision_requested', $revision->status);
        $this->assertSame('Please retake, receipt is cut off', $revision->revision_reason);
    }

    public function test_admin_cannot_review_the_final_text_completion_proof(): void
    {
        [$order, $worker] = $this->inProgressOrderWithWorker();
        $admin = User::factory()->create();
        $service = app(OrderCompletionService::class);

        $finalProof = $service->submitProof($order, $worker, ['worker_note' => 'Delivered to door.']);

        $this->expectException(ValidationException::class);
        $service->approveEvidence($finalProof, $admin);
    }

    public function test_customer_cannot_accept_or_dispute_supplementary_evidence(): void
    {
        [$order, $worker] = $this->inProgressOrderWithWorker();
        $customer = User::factory()->create();
        $order->update(['customer_id' => $customer->id]);
        $service = app(OrderCompletionService::class);

        $pickup = $service->submitProof($order->refresh(), $worker, ['proof_type' => 'photo_pickup']);

        $this->expectException(ValidationException::class);
        $service->acceptByCustomer($pickup, $customer, null);
    }

    public function test_payout_blockers_and_completion_state_ignore_supplementary_evidence_rows(): void
    {
        [$order, $worker] = $this->inProgressOrderWithWorker();
        $customer = User::factory()->create();
        $order->update(['customer_id' => $customer->id]);
        $service = app(OrderCompletionService::class);

        // Final proof submitted first, then a supplementary evidence photo
        // submitted after it (both while still in_progress) - the damage
        // photo is now the most-recently-created proof row for this order.
        $finalProof = $service->submitProof($order->refresh(), $worker, ['worker_note' => 'Delivered.']);
        $service->submitProof($order->refresh(), $worker, ['proof_type' => 'photo_damage']);

        $order->update(['status' => OrderStatus::Completed]);
        $service->acceptByCustomer($finalProof, $customer, 'All good');

        // Without proof_type scoping, getPayoutBlockers()/getCompletionState()
        // would pick up the newer, still-'submitted' photo_damage row via
        // ->latest()->first() and wrongly report the proof as unaccepted.
        $state = $service->getCompletionState($order->refresh());
        $this->assertSame('accepted', $state['status']);
        $this->assertNotContains('Completion proof is not accepted by customer.', $service->getPayoutBlockers($order));
    }
}

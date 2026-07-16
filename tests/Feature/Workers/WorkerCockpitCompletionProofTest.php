<?php

namespace Tests\Feature\Workers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkerCockpitCompletionProofTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function approvedWorker(): User
    {
        $worker = User::factory()->create();
        WorkerProfile::create(['user_id' => $worker->id, 'display_name' => 'Test Worker', 'worker_type' => 'delivery', 'status' => 'approved']);

        return $worker;
    }

    private function inProgressGroceryOrderFor(User $worker): Order
    {
        $scenario = ServiceScenario::create([
            'scenario_key' => 'delivery.groceries.'.uniqid(),
            'slug' => 'wcp-'.uniqid(),
            'title' => 'Worker Cockpit Proof Test',
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);
        $order = Order::create([
            'order_number' => 'ORD-WCP-'.uniqid(),
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => 'delivery.groceries',
            'customer_name' => 'WCP Guest',
            'customer_email' => 'wcp@example.test',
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

        return $order->refresh();
    }

    public function test_cockpit_shows_outstanding_proof_types_and_a_photo_upload_form(): void
    {
        $worker = $this->approvedWorker();
        $order = $this->inProgressGroceryOrderFor($worker);

        $this->actingAs($worker)
            ->get(route('worker.orders.show', $order))
            ->assertOk()
            ->assertSee('Still needed')
            ->assertSee('Photo Pickup')
            ->assertSee('name="proof_type"', false)
            ->assertSee('type="file"', false);
    }

    public function test_worker_can_submit_photo_evidence_through_the_real_route(): void
    {
        $worker = $this->approvedWorker();
        $order = $this->inProgressGroceryOrderFor($worker);

        $this->actingAs($worker)
            ->post(route('worker.orders.completion-proof.submit', $order), [
                'proof_type' => 'photo_pickup',
                'file' => UploadedFile::fake()->image('pickup.jpg'),
                'worker_note' => 'Groceries collected.',
            ])
            ->assertRedirect();

        $proof = OrderCompletionProof::where('order_id', $order->id)->where('proof_type', 'photo_pickup')->first();
        $this->assertNotNull($proof);
        $this->assertCount(1, $proof->getMedia('completion_proof_evidence'));
    }

    public function test_final_completion_proof_form_accepts_an_optional_photo(): void
    {
        $worker = $this->approvedWorker();
        $order = $this->inProgressGroceryOrderFor($worker);
        $order->events()->create(['event_type' => 'worker.arrived_pickup', 'created_at' => now()]);
        $order->events()->create(['event_type' => 'worker.picked_up', 'created_at' => now()]);
        $order->events()->create(['event_type' => 'worker.arrived_dropoff', 'created_at' => now()]);

        $this->actingAs($worker)
            ->post(route('worker.orders.completion-proof.submit', $order), [
                'worker_note' => 'Delivered to customer at the door.',
                'file' => UploadedFile::fake()->image('delivery.jpg'),
            ])
            ->assertRedirect();

        $proof = OrderCompletionProof::where('order_id', $order->id)->where('proof_type', 'text')->first();
        $this->assertNotNull($proof);
        $this->assertCount(1, $proof->getMedia('completion_proof_evidence'));
    }

    /**
     * Regression test for a genuine pre-existing bug found during the Stage K
     * audit: the grocery shopping-list feature (WorkerShoppingController, a
     * fully built controller + view) had zero route registration anywhere in
     * routes/web.php, so action-sheet.blade.php's route('worker.shopping.session', ...)
     * call would throw a fatal RouteNotFoundException for every grocery-order
     * worker. This proves the real HTTP route now exists and renders.
     */
    public function test_shopping_session_route_exists_and_renders_for_a_grocery_order(): void
    {
        $worker = $this->approvedWorker();
        $order = $this->inProgressGroceryOrderFor($worker);
        $order->items()->create(['title' => 'Milk', 'quantity' => 1, 'unit_price' => 20, 'total_price' => 20, 'metadata' => ['ean' => '1234567890123']]);

        $this->actingAs($worker)
            ->get(route('worker.shopping.session', $order))
            ->assertOk();
    }

    public function test_order_card_partial_no_longer_hardcodes_russian_status_labels(): void
    {
        $worker = $this->approvedWorker();
        $order = $this->inProgressGroceryOrderFor($worker);

        $response = $this->actingAs($worker)->get(route('worker.orders.index'));

        $response->assertOk();
        foreach (['Активный', 'Назначен', 'Выполнен', 'Отменён'] as $cyrillic) {
            $response->assertDontSee($cyrillic);
        }
    }
}

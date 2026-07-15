<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminOrderProofMediaControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function admin(): User
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate('admin', 'web');
        $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('admin.orders.view', 'web'));
        $user->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function proofWithMedia(): OrderCompletionProof
    {
        $scenario = ServiceScenario::create([
            'scenario_key' => 'delivery.parcel.'.uniqid(),
            'slug' => 'delivery-parcel-'.uniqid(),
            'title' => 'Media Test', 'service_type' => 'delivery', 'status' => 'active', 'currency' => 'NOK',
        ]);
        $order = Order::create([
            'order_number' => 'ORD-MEDIA-'.uniqid(), 'service_scenario_id' => $scenario->id,
            'service_scenario_key' => 'delivery.parcel', 'customer_name' => 'Guest', 'customer_email' => 'g@example.test',
            'status' => OrderStatus::InProgress, 'payment_status' => PaymentStatus::Reserved,
            'currency' => 'NOK', 'source' => 'test', 'locale' => 'en',
        ]);
        $proof = OrderCompletionProof::create([
            'order_id' => $order->id, 'status' => 'submitted', 'proof_type' => 'photo_delivery', 'submitted_at' => now(),
        ]);
        $proof->addMedia(UploadedFile::fake()->image('evidence.jpg'))->toMediaCollection('completion_proof_evidence');

        return $proof->fresh();
    }

    public function test_admin_with_permission_can_download_and_preview_evidence(): void
    {
        $proof = $this->proofWithMedia();
        $media = $proof->getFirstMedia('completion_proof_evidence');

        $this->actingAs($this->admin())
            ->get(route('admin.order-proofs.media.download', ['proof' => $proof->id, 'media' => $media->id]))
            ->assertOk();

        $this->actingAs($this->admin())
            ->get(route('admin.order-proofs.media.preview', ['proof' => $proof->id, 'media' => $media->id]))
            ->assertOk()
            ->assertHeader('Content-Security-Policy');
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $proof = $this->proofWithMedia();
        $media = $proof->getFirstMedia('completion_proof_evidence');
        $plain = User::factory()->create();

        $this->actingAs($plain)
            ->get(route('admin.order-proofs.media.download', ['proof' => $proof->id, 'media' => $media->id]))
            ->assertForbidden();
    }

    public function test_media_belonging_to_a_different_proof_is_not_found(): void
    {
        $proof = $this->proofWithMedia();
        $otherProof = $this->proofWithMedia();
        $otherMedia = $otherProof->getFirstMedia('completion_proof_evidence');

        $this->actingAs($this->admin())
            ->get(route('admin.order-proofs.media.download', ['proof' => $proof->id, 'media' => $otherMedia->id]))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $proof = $this->proofWithMedia();
        $media = $proof->getFirstMedia('completion_proof_evidence');

        $this->get(route('admin.order-proofs.media.download', ['proof' => $proof->id, 'media' => $media->id]))
            ->assertRedirect();
    }
}

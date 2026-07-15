<?php

namespace Tests\Feature\Orders;

use App\Models\BillingDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminBillingDocumentMediaControllerTest extends TestCase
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

    private function documentWithFile(): BillingDocument
    {
        $document = BillingDocument::create([
            'document_number' => 'INV-'.uniqid(), 'document_type' => 'invoice', 'status' => 'draft',
            'currency' => 'NOK', 'subtotal_amount' => 100, 'tax_amount' => 0, 'total_amount' => 100,
        ]);
        $document->addMedia(UploadedFile::fake()->create('invoice.pdf', 10, 'application/pdf'))->toMediaCollection('billing_documents');

        return $document->fresh();
    }

    public function test_admin_with_permission_can_download_and_preview_the_attached_file(): void
    {
        $document = $this->documentWithFile();

        $this->actingAs($this->admin())
            ->get(route('admin.billing-documents.download', ['billingDocument' => $document->id]))
            ->assertOk();

        $this->actingAs($this->admin())
            ->get(route('admin.billing-documents.preview', ['billingDocument' => $document->id]))
            ->assertOk()
            ->assertHeader('Content-Security-Policy');
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $document = $this->documentWithFile();
        $plain = User::factory()->create();

        $this->actingAs($plain)
            ->get(route('admin.billing-documents.download', ['billingDocument' => $document->id]))
            ->assertForbidden();
    }

    public function test_document_without_an_attached_file_returns_not_found(): void
    {
        $document = BillingDocument::create([
            'document_number' => 'INV-'.uniqid(), 'document_type' => 'invoice', 'status' => 'draft',
            'currency' => 'NOK', 'subtotal_amount' => 100, 'tax_amount' => 0, 'total_amount' => 100,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.billing-documents.download', ['billingDocument' => $document->id]))
            ->assertNotFound();
    }
}

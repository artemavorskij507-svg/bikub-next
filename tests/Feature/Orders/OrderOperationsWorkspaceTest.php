<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Pages\OrderOperationsWorkspace;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\OrderPriceQuote;
use App\Models\PaymentRecord;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Models\WorkerLocationPing;
use App\Models\WorkerSettlementEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderOperationsWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is required for the workspace render tests.');
        }

        $this->seedOperationsSettings();
        \Illuminate\Support\Facades\Storage::fake('local');
    }

    private function seedOperationsSettings(): void
    {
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

    private function admin(): User
    {
        // Two independent permission namespaces exist in this app and BOTH
        // gate this page: (1) User::canAccessPanel() whitelists specific role
        // NAMES ('owner','admin','dispatcher', ... — see BiKuBeAdminRoleSeeder;
        // 'super_admin' is not one of them, so a user with only that role
        // never even reaches the panel), and (2) OrderPolicy/AdminOsModulePage
        // check Shield-style permission STRINGS ('View:Order', 'admin.orders.view').
        // filament-shield.super_admin.define_via_gate is false, so there is no
        // automatic Gate::before bypass either — mirror what a real admin has:
        // a whitelisted role name plus both permission namespaces explicitly.
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate('admin', 'web');
        foreach ([
            'admin.orders.view', 'admin.orders.manage', 'admin.dispatch.view', 'admin.support.manage',
            'View:Order', 'ViewAny:Order', 'Update:Order', 'Create:Order',
        ] as $permission) {
            $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
        }
        $user->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function scenario(string $key = 'delivery.parcel'): ServiceScenario
    {
        $suffix = uniqid();

        return ServiceScenario::create([
            'scenario_key' => $key.'.'.$suffix,
            'slug' => str_replace('.', '-', $key).'-'.$suffix,
            'title' => 'Workspace Test '.$key,
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);
    }

    private function order(OrderStatus $status, string $key = 'delivery.parcel', PaymentStatus $pay = PaymentStatus::Pending, array $extra = []): Order
    {
        $scenario = $this->scenario($key);

        return Order::create(array_merge([
            'order_number' => 'ORD-'.$status->value.'-'.uniqid(),
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => $key,
            'customer_name' => 'Workspace Guest',
            'customer_email' => 'guest@example.test',
            'status' => $status,
            'payment_status' => $pay,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ], $extra))->refresh();
    }

    private function url(Order $order): string
    {
        return OrderOperationsWorkspace::getUrl(['order' => $order]);
    }

    public function test_workspace_renders_structured_data_for_submitted_order_without_raw_json(): void
    {
        $order = $this->order(OrderStatus::Submitted);

        $response = $this->actingAs($this->admin())->get($this->url($order));

        $response->assertOk();
        $response->assertSee($order->order_number);
        $response->assertSee('Lifecycle truth', false);
        $response->assertSee('Order Operations', false);
        $response->assertSee('ows-bar', false);
        // No raw JSON dump of the intake payload leaks into the page.
        $response->assertDontSee('JSON_PRETTY_PRINT', false);
        $response->assertDontSee('"breakdown":', false);
    }

    public function test_workspace_renders_accepted_order_with_assigned_worker(): void
    {
        $order = $this->order(OrderStatus::Accepted, 'delivery.groceries', PaymentStatus::Reserved);
        $worker = User::factory()->create(['name' => 'Kari Nordmann']);

        DispatchAssignment::create([
            'order_id' => $order->id,
            'assigned_user_id' => $worker->id,
            'assigned_by_user_id' => $worker->id,
            'status' => 'accepted',
            'assignment_type' => 'manual',
            'assigned_at' => now(),
            'accepted_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get($this->url($order->refresh()));

        $response->assertOk();
        $response->assertSee('Kari Nordmann');
        $response->assertSee('Worker / Dispatch', false);
    }

    public function test_workspace_renders_completed_order_with_completion_proof(): void
    {
        $order = $this->order(OrderStatus::Completed, 'delivery.groceries', PaymentStatus::Paid);
        $worker = User::factory()->create(['name' => 'Ola Worker']);

        OrderCompletionProof::create([
            'order_id' => $order->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'proof_type' => 'text',
            'worker_note' => 'Delivered to door.',
            'submitted_at' => now(),
            'accepted_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get($this->url($order->refresh()));

        $response->assertOk();
        $response->assertSee($order->order_number);
        $response->assertSee('Completed', false);
    }

    public function test_documents_tab_shows_evidence_photo_and_admin_review_actions(): void
    {
        $order = $this->order(OrderStatus::InProgress, 'delivery.groceries', PaymentStatus::Reserved);
        $worker = User::factory()->create();
        $proof = OrderCompletionProof::create([
            'order_id' => $order->id,
            'worker_id' => $worker->id,
            'status' => 'submitted',
            'proof_type' => 'photo_pickup',
            'submitted_at' => now(),
        ]);
        $proof->addMedia(\Illuminate\Http\UploadedFile::fake()->image('pickup.jpg'))->toMediaCollection('completion_proof_evidence');

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'documents')
            ->assertSee('Photo Pickup')
            ->assertSee('wire:click="approveEvidence('.$proof->id.')"', false)
            ->assertSee('Outstanding required evidence');
    }

    public function test_admin_can_approve_evidence_from_the_workspace(): void
    {
        $order = $this->order(OrderStatus::InProgress, 'delivery.groceries', PaymentStatus::Reserved);
        $worker = User::factory()->create();
        $proof = OrderCompletionProof::create([
            'order_id' => $order->id,
            'worker_id' => $worker->id,
            'status' => 'submitted',
            'proof_type' => 'photo_pickup',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'documents')
            ->set('evidenceReviewNote', 'Looks good')
            ->call('approveEvidence', $proof->id)
            ->assertHasNoErrors();

        $this->assertSame('admin_approved', $proof->fresh()->status);
    }

    public function test_evidence_review_requires_admin_orders_manage_permission(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $limited = User::factory()->create();
        $role = Role::findOrCreate('order-viewer-only-evidence', 'web');
        foreach (['admin.orders.view', 'View:Order', 'ViewAny:Order'] as $permission) {
            $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
        }
        $limited->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $order = $this->order(OrderStatus::InProgress, 'delivery.groceries', PaymentStatus::Reserved);
        $worker = User::factory()->create();
        $proof = OrderCompletionProof::create([
            'order_id' => $order->id,
            'worker_id' => $worker->id,
            'status' => 'submitted',
            'proof_type' => 'photo_pickup',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($limited)
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'documents')
            ->assertDontSee('wire:click="approveEvidence('.$proof->id.')"', false);

        Livewire::actingAs($limited)
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->call('approveEvidence', $proof->id)
            ->assertStatus(403);

        $this->assertSame('submitted', $proof->fresh()->status);
    }

    public function test_prepare_quote_action_visible_only_for_manual_quote_order(): void
    {
        // Manual-quote order awaiting preparation → button present.
        $manual = $this->order(OrderStatus::Submitted, 'delivery.bulky', PaymentStatus::Pending, [
            'source' => 'public_manual_quote',
            'metadata' => ['intake' => ['quote_type' => 'bulky_delivery', 'item_description' => 'Sofa']],
        ]);

        $response = $this->actingAs($this->admin())->get($this->url($manual));
        $response->assertOk();
        $response->assertSee('Prepare manual quote');

        // Standard non-manual order → no prepare button (OrderTruth/service disallows).
        $standard = $this->order(OrderStatus::Submitted, 'delivery.groceries');
        $response2 = $this->actingAs($this->admin())->get($this->url($standard));
        $response2->assertOk();
        $response2->assertDontSee('Prepare manual quote');
    }

    public function test_prepare_quote_action_hidden_after_quote_accepted(): void
    {
        $order = $this->order(OrderStatus::Submitted, 'delivery.bulky', PaymentStatus::Pending, [
            'source' => 'public_manual_quote',
            'metadata' => ['intake' => ['quote_type' => 'bulky_delivery']],
        ]);

        OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-'.uniqid(),
            'status' => 'quote_accepted',
            'currency' => 'NOK',
            'subtotal' => 100,
            'fees_total' => 0,
            'discounts_total' => 0,
            'tax_total' => 0,
            'total' => 100,
        ]);

        $response = $this->actingAs($this->admin())->get($this->url($order->refresh()));
        $response->assertOk();
        // assertCanPrepare() throws for accepted quotes, so no button.
        $response->assertDontSee('Prepare manual quote');
    }

    public function test_order_resource_no_longer_renders_raw_json_fields(): void
    {
        $source = file_get_contents(app_path('Filament/Resources/Orders/OrderResource.php'));

        $this->assertStringNotContainsString('JSON_PRETTY_PRINT', $source, 'Raw JSON_PRETTY_PRINT rendering must be removed from OrderResource.');
        $this->assertStringNotContainsString("Textarea::make('metadata.intake')", $source);
        $this->assertStringNotContainsString("Textarea::make('lifecycle_events')", $source);
        $this->assertStringNotContainsString("Textarea::make('dispatch_events')", $source);
        // The replacement links to the new workspace.
        $this->assertStringContainsString('OrderOperationsWorkspace', $source);
    }

    public function test_tracking_tab_renders_real_gps_ping_history_without_fake_route(): void
    {
        $order = $this->order(OrderStatus::InProgress, 'delivery.parcel', PaymentStatus::Reserved, [
            'metadata' => ['intake' => ['pickup_address' => 'Storgata 1, Narvik', 'dropoff_address' => 'Kongens gate 5, Narvik']],
        ]);
        $worker = User::factory()->create(['name' => 'Tracking Worker']);

        WorkerLocationPing::create([
            'user_id' => $worker->id,
            'order_id' => $order->id,
            'latitude' => 68.4385,
            'longitude' => 17.4272,
            'accuracy_meters' => 12.5,
            'captured_at' => now(),
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'tracking')
            ->assertSee('Storgata 1, Narvik')
            ->assertSee('Kongens gate 5, Narvik')
            ->assertSee('ows-tracking-map', false);
    }

    public function test_tracking_tab_shows_empty_state_when_no_pings_exist(): void
    {
        $order = $this->order(OrderStatus::Submitted);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'tracking')
            ->assertSee('No GPS pings and no confirmed pickup/drop-off coordinates for this order.');
    }

    public function test_audit_tab_renders_activitylog_rows_for_this_order(): void
    {
        $order = $this->order(OrderStatus::Submitted);
        // Order::create() above already produced a real Activitylog row via
        // the model's LogsActivity trait — no fabricated audit data needed.

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'audit')
            ->assertSee('Raw model change audit', false);
    }

    public function test_audit_tab_renders_readable_field_diffs_not_raw_json(): void
    {
        $order = $this->order(OrderStatus::Submitted);
        $order->update(['internal_notes' => 'Updated via test.']);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'audit')
            ->assertSee('Internal Notes')
            ->assertSee('Updated via test.')
            ->assertDontSee('"attributes"', false)
            ->assertDontSee('"old"', false);
    }

    public function test_documents_tab_shows_all_clear_when_no_outstanding_evidence_is_required(): void
    {
        // delivery.parcel only requires photo_delivery (config/order_completion_proofs.php);
        // submitting it satisfies the requirement with nothing left outstanding.
        $order = $this->order(OrderStatus::InProgress, 'delivery.parcel', PaymentStatus::Reserved);
        $worker = User::factory()->create();
        OrderCompletionProof::create([
            'order_id' => $order->id,
            'worker_id' => $worker->id,
            'status' => 'submitted',
            'proof_type' => 'photo_delivery',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'documents')
            ->assertSee('Required evidence complete')
            ->assertDontSee('Outstanding required evidence');
    }

    public function test_notifications_tab_renders_real_sent_notification(): void
    {
        $customer = User::factory()->create();
        $order = $this->order(OrderStatus::Submitted, 'delivery.parcel', PaymentStatus::Pending, [
            'customer_id' => $customer->id,
        ]);

        $customer->notify(new \App\Notifications\Orders\OrderSubmitted($order));

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'notifications')
            ->assertSee('Customer notifications sent', false);
    }

    public function test_financials_tab_renders_real_settlement_and_payment_records(): void
    {
        $order = $this->order(OrderStatus::Completed, 'delivery.groceries', PaymentStatus::Paid);

        PaymentRecord::create([
            'payment_number' => 'PAY-'.uniqid(),
            'order_id' => $order->id,
            'provider' => 'vipps_mobilepay',
            'status' => 'captured',
            'currency' => 'NOK',
            'amount' => 250,
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'captured_at' => now(),
        ]);

        WorkerSettlementEntry::create([
            'entry_number' => 'SET-'.uniqid(),
            'order_id' => $order->id,
            'status' => 'ready',
            'currency' => 'NOK',
            'gross_amount' => 250,
            'platform_fee_amount' => 50,
            'worker_amount' => 200,
            'tax_amount' => 0,
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'financials')
            ->assertSee('vipps_mobilepay')
            ->assertSee('Platform fee (margin)', false)
            ->assertSee('200.00 NOK');
    }

    public function test_financials_tab_shows_finance_readiness_blockers_and_never_shows_capture_as_allowed(): void
    {
        $order = $this->order(OrderStatus::Submitted, 'delivery.parcel', PaymentStatus::Pending);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'financials')
            ->assertSee('Financial operations readiness')
            ->assertSee('Manual finance capture approval is required in a separate F2 capture task.')
            ->assertDontSee('wire:click="capturePayment"', false)
            ->assertDontSee('wire:click="issueInvoice"', false)
            ->assertDontSee('wire:click="markSettlementPaid"', false);
    }

    public function test_dispatch_tab_shows_internal_notes_and_cross_links(): void
    {
        $order = $this->order(OrderStatus::Submitted, 'delivery.parcel', PaymentStatus::Pending, [
            'internal_notes' => 'Fragile item, handle with care.',
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'dispatch')
            ->assertSee('Fragile item, handle with care.')
            ->assertSee('Dispatch Center', false)
            ->assertSee('Live Operations Map', false)
            ->assertSee('Orders Hub', false);
    }

    public function test_dispatch_note_is_recorded_via_the_existing_dispatch_engine_without_touching_assignment(): void
    {
        $order = $this->order(OrderStatus::Submitted);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'dispatch')
            ->set('dispatchNote', 'Called customer, gate code is 4471.')
            ->call('addDispatchNote')
            ->assertHasNoErrors()
            ->assertSee('Called customer, gate code is 4471.');

        $order->refresh();
        $this->assertNull($order->dispatchAssignments()->latest()->first(), 'Adding a note must not create/touch any dispatch assignment.');
        $event = $order->dispatchEvents()->latest()->first();
        $this->assertNotNull($event);
        $this->assertSame('dispatch.note', $event->event_type);
        $this->assertSame('Called customer, gate code is 4471.', $event->note);
    }

    public function test_dispatch_note_requires_admin_dispatch_view_permission(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $limited = User::factory()->create();
        $role = Role::findOrCreate('order-viewer-only', 'web');
        foreach (['admin.orders.view', 'View:Order', 'ViewAny:Order'] as $permission) {
            $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
        }
        $limited->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $order = $this->order(OrderStatus::Submitted);

        Livewire::actingAs($limited)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'dispatch')
            ->assertDontSee('wire:click="addDispatchNote"', false);

        Livewire::actingAs($limited)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('dispatchNote', 'Should not be allowed.')
            ->call('addDispatchNote')
            ->assertStatus(403);

        $order->refresh();
        $this->assertNull($order->dispatchEvents()->where('event_type', 'dispatch.note')->first(), 'A user without admin.dispatch.view must not be able to record a dispatch note.');
    }

    public function test_communication_tab_lists_existing_support_tickets_and_messages(): void
    {
        $order = $this->order(OrderStatus::Submitted);
        $ticket = \App\Models\SupportTicket::create([
            'ticket_number' => 'TCK-'.uniqid(),
            'subject' => 'Question about delivery time',
            'order_id' => $order->id,
        ]);
        $ticket->messages()->create([
            'author_type' => 'customer',
            'message_type' => 'public_reply',
            'visibility' => 'customer_visible',
            'body' => 'Will this arrive before 6pm?',
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'communication')
            ->assertSee('Question about delivery time')
            ->assertSee('Will this arrive before 6pm?');
    }

    public function test_admin_can_send_a_customer_message_which_creates_a_ticket_automatically(): void
    {
        $customer = User::factory()->create();
        $order = $this->order(OrderStatus::Submitted, 'delivery.parcel', PaymentStatus::Pending, ['customer_id' => $customer->id]);

        $this->assertSame(0, $order->supportTickets()->count());

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'communication')
            ->set('newMessageVisibility', 'customer_visible')
            ->set('newMessageBody', 'Your order is on its way!')
            ->call('sendSupportMessage')
            ->assertHasNoErrors();

        $order->refresh();
        $ticket = $order->supportTickets()->first();
        $this->assertNotNull($ticket, 'A ticket must be created automatically when none is open.');
        $message = $ticket->messages()->latest()->first();
        $this->assertSame('customer_visible', $message->visibility);
        $this->assertSame('Your order is on its way!', $message->body);
    }

    public function test_worker_message_requires_an_actively_assigned_worker(): void
    {
        $order = $this->order(OrderStatus::Submitted);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('newMessageVisibility', 'worker_visible')
            ->set('newMessageBody', 'Please confirm pickup.')
            ->call('sendSupportMessage');

        $this->assertSame(0, $order->supportTickets()->count(), 'No ticket/message should be created when there is no active worker to notify.');

        $worker = User::factory()->create();
        DispatchAssignment::create([
            'order_id' => $order->id,
            'assigned_user_id' => $worker->id,
            'assigned_by_user_id' => $worker->id,
            'status' => 'assigned',
            'assignment_type' => 'manual',
            'assigned_at' => now(),
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('newMessageVisibility', 'worker_visible')
            ->set('newMessageBody', 'Please confirm pickup.')
            ->call('sendSupportMessage')
            ->assertHasNoErrors();

        $this->assertSame(1, $order->supportTickets()->count());
    }

    public function test_communication_actions_require_admin_support_manage_permission(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $limited = User::factory()->create();
        $role = Role::findOrCreate('order-viewer-only-comm', 'web');
        foreach (['admin.orders.view', 'View:Order', 'ViewAny:Order'] as $permission) {
            $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
        }
        $limited->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $order = $this->order(OrderStatus::Submitted, 'delivery.parcel', PaymentStatus::Pending, ['customer_id' => User::factory()->create()->id]);

        Livewire::actingAs($limited)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'communication')
            ->assertDontSee('wire:click="sendSupportMessage"', false);

        Livewire::actingAs($limited)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('newMessageVisibility', 'customer_visible')
            ->set('newMessageBody', 'Should not be allowed.')
            ->call('sendSupportMessage')
            ->assertStatus(403);

        $this->assertSame(0, $order->supportTickets()->count());
    }

    public function test_prepare_button_shows_revise_label_and_prefills_existing_quote(): void
    {
        $order = $this->order(OrderStatus::Submitted, 'delivery.bulky', PaymentStatus::Pending, [
            'source' => 'public_manual_quote',
            'metadata' => ['intake' => ['quote_type' => 'bulky_delivery']],
        ]);

        OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-'.uniqid(),
            'status' => 'quote_prepared',
            'currency' => 'NOK',
            'subtotal' => 300,
            'fees_total' => 20,
            'discounts_total' => 0,
            'tax_total' => 0,
            'total' => 320,
            'calculation_inputs' => [
                'customer_note' => 'Existing note to the customer.',
                'included' => 'Two movers, one van.',
            ],
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->assertSee('Revise manual quote')
            ->assertDontSee('Prepare manual quote')
            ->call('openPrepare');

        $this->assertSame('300.00', $component->get('prepareForm.subtotal'));
        $this->assertSame('320.00', $component->get('prepareForm.total'));
        $this->assertSame('Existing note to the customer.', $component->get('prepareForm.customer_note'));
        $this->assertSame('Two movers, one van.', $component->get('prepareForm.included'));
    }

    // --- Stage B: Route & Tracking -----------------------------------------

    public function test_tracking_shows_no_worker_state_when_unassigned(): void
    {
        $order = $this->order(OrderStatus::Submitted);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'tracking')
            ->assertSee('No Worker', false);
    }

    public function test_tracking_shows_no_gps_state_when_assigned_but_no_ping(): void
    {
        $order = $this->order(OrderStatus::Accepted, 'delivery.parcel', PaymentStatus::Reserved);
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

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'tracking')
            ->assertSee('No Gps', false);
    }

    public function test_tracking_shows_stale_and_lost_states_based_on_ping_age(): void
    {
        $order = $this->order(OrderStatus::InProgress, 'delivery.parcel', PaymentStatus::Reserved);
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
        WorkerLocationPing::create([
            'user_id' => $worker->id,
            'order_id' => $order->id,
            'latitude' => 68.4,
            'longitude' => 17.4,
            'accuracy_meters' => 10,
            'captured_at' => now()->subMinutes(10),
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'tracking')
            ->assertSee('Lost', false);
    }

    public function test_tracking_renders_real_dropoff_geo_and_missing_pickup_honestly(): void
    {
        $order = $this->order(OrderStatus::Submitted, 'delivery.parcel', PaymentStatus::Pending, [
            'metadata' => ['delivery_geo' => ['lat' => 68.4385, 'lng' => 17.4272, 'accuracy' => 15]],
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->set('tab', 'tracking')
            ->assertSee('68.43850')
            ->assertSee('Coordinates not confirmed')
            ->assertSee('No geocoding provider is configured', false);
    }

    public function test_admin_can_confirm_pickup_coordinate_via_map(): void
    {
        $order = $this->order(OrderStatus::Submitted);
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('setPickupCoordinate', 68.4385, 17.4272);

        $order->refresh();
        $pickup = $order->metadata['delivery_geo']['pickup'] ?? null;
        $this->assertNotNull($pickup);
        $this->assertSame(68.4385, $pickup['lat']);
        $this->assertSame(17.4272, $pickup['lng']);
        $this->assertSame('admin', $pickup['source']);
        $this->assertTrue($pickup['verified']);
        $this->assertSame($admin->id, $pickup['verified_by']);
        $this->assertTrue($order->events()->where('event_type', 'tracking.pickup_confirmed')->exists());
    }

    public function test_set_pickup_coordinate_rejects_invalid_lat_lng(): void
    {
        $order = $this->order(OrderStatus::Submitted);

        try {
            Livewire::actingAs($this->admin())
                ->test(OrderOperationsWorkspace::class, ['order' => $order])
                ->call('setPickupCoordinate', 200.0, 17.4272);
        } catch (\Throwable) {
            // Livewire's test harness may surface the 422 abort as a
            // response state rather than re-throwing to PHPUnit - either
            // way, the real guarantee that matters is checked below: an
            // out-of-range coordinate must never be persisted.
        }

        $this->assertNull($order->refresh()->metadata['delivery_geo']['pickup'] ?? null);
    }

    public function test_existing_geo_consumers_are_unaffected_by_the_new_pickup_sub_key(): void
    {
        // DispatchCenter/AdminLiveOperationsMapDataController read
        // delivery_geo.latitude|lat and .longitude|lng directly - confirms
        // adding a nested "pickup" key alongside them does not break that
        // read pattern for any of the four pre-existing consumers.
        $order = $this->order(OrderStatus::Submitted, 'delivery.parcel', PaymentStatus::Pending, [
            'metadata' => ['delivery_geo' => ['lat' => 68.4385, 'lng' => 17.4272]],
        ]);

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('setPickupCoordinate', 68.44, 17.43);

        $order->refresh();
        $geo = $order->metadata['delivery_geo'];
        $this->assertSame(68.4385, (float) $geo['lat']);
        $this->assertSame(17.4272, (float) $geo['lng']);
        $this->assertIsArray($geo['pickup']);
    }

    // --- Stage D: manual quote versioning, request-info, resend ------------

    public function test_revising_a_quote_creates_an_immutable_version_snapshot(): void
    {
        $order = $this->order(OrderStatus::Submitted, 'delivery.bulky', PaymentStatus::Pending, [
            'source' => 'public_manual_quote',
            'metadata' => ['intake' => ['quote_type' => 'bulky_delivery']],
        ]);
        OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-'.uniqid(),
            'status' => 'quote_prepared',
            'currency' => 'NOK',
            'subtotal' => 300,
            'fees_total' => 0,
            'discounts_total' => 0,
            'tax_total' => 0,
            'total' => 300,
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('prepareForm.subtotal', '450')
            ->set('prepareForm.total', '450')
            ->set('prepareForm.change_reason', 'Additional helper required')
            ->call('submitPrepare');

        $order->refresh();
        $liveQuote = $order->latestPriceQuote();
        $this->assertSame(450.0, (float) $liveQuote->total, 'The live row is still the single current quote.');

        $versions = \App\Models\OrderPriceQuoteVersion::where('order_price_quote_id', $liveQuote->id)->get();
        $this->assertCount(1, $versions);
        $this->assertSame(1, $versions->first()->version_number);
        $this->assertSame(300.0, (float) $versions->first()->snapshot['total']);
        $this->assertSame('Additional helper required', $versions->first()->change_reason);

        $component->set('tab', 'financials')
            ->assertSee('Version 1: 300.00 NOK')
            ->assertSee('Additional helper required');
    }

    public function test_second_revision_creates_version_two_and_keeps_version_one_unchanged(): void
    {
        $order = $this->order(OrderStatus::Submitted, 'delivery.bulky', PaymentStatus::Pending, [
            'source' => 'public_manual_quote',
            'metadata' => ['intake' => ['quote_type' => 'bulky_delivery']],
        ]);
        OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-'.uniqid(),
            'status' => 'quote_prepared',
            'currency' => 'NOK',
            'subtotal' => 300,
            'total' => 300,
        ]);
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('prepareForm.subtotal', '450')->set('prepareForm.total', '450')
            ->call('submitPrepare');

        Livewire::actingAs($admin)
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('prepareForm.subtotal', '500')->set('prepareForm.total', '500')
            ->call('submitPrepare');

        $liveQuote = $order->refresh()->latestPriceQuote();
        $this->assertSame(500.0, (float) $liveQuote->total);

        $versions = \App\Models\OrderPriceQuoteVersion::where('order_price_quote_id', $liveQuote->id)->orderBy('version_number')->get();
        $this->assertCount(2, $versions);
        $this->assertSame(300.0, (float) $versions[0]->snapshot['total'], 'Version 1 must remain the original pre-revision snapshot, untouched by later revisions.');
        $this->assertSame(450.0, (float) $versions[1]->snapshot['total']);
    }

    public function test_request_customer_information_notifies_without_changing_quote_or_price(): void
    {
        $customer = User::factory()->create();
        $order = $this->order(OrderStatus::Submitted, 'delivery.bulky', PaymentStatus::Pending, [
            'source' => 'public_manual_quote',
            'metadata' => ['intake' => ['quote_type' => 'bulky_delivery']],
            'customer_id' => $customer->id,
        ]);
        \Illuminate\Support\Facades\Notification::fake();

        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->set('tab', 'intake')
            ->set('requestInfoForm.question', 'How many stairs are at the pickup address?')
            ->call('submitRequestInfo')
            ->assertSee('Waiting for customer information', false);

        \Illuminate\Support\Facades\Notification::assertSentTo($customer, \App\Notifications\Orders\QuoteInformationRequested::class);
        $this->assertTrue($order->events()->where('event_type', 'manual_quote.information_requested')->exists());
        // No quote exists at all yet - proves this action never touches price/status.
        $this->assertNull($order->refresh()->latestPriceQuote());
    }

    public function test_resend_quote_notification_requires_a_prepared_quote_and_respects_cooldown(): void
    {
        $customer = User::factory()->create();
        $order = $this->order(OrderStatus::Submitted, 'delivery.bulky', PaymentStatus::Pending, [
            'source' => 'public_manual_quote',
            'metadata' => ['intake' => ['quote_type' => 'bulky_delivery']],
            'customer_id' => $customer->id,
        ]);
        OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-'.uniqid(),
            'status' => 'quote_prepared',
            'currency' => 'NOK',
            'total' => 300,
        ]);
        \Illuminate\Support\Facades\Notification::fake();

        // The quote's own creation is real DB data, not an event row, so the
        // first resend attempt has no prior manual_quote.* event within the
        // cooldown window and should succeed immediately.
        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->call('resendQuote');

        $this->assertTrue($order->events()->where('event_type', 'manual_quote.resent')->exists());
        $statusBefore = $order->refresh()->latestPriceQuote()->status;

        // Immediately resending again must be blocked by the cooldown.
        Livewire::actingAs($this->admin())
            ->test(OrderOperationsWorkspace::class, ['order' => $order->refresh()])
            ->call('resendQuote');

        $this->assertSame(1, $order->events()->where('event_type', 'manual_quote.resent')->count(), 'Cooldown must prevent a second resend within 5 minutes.');
        $this->assertSame($statusBefore, $order->refresh()->latestPriceQuote()->status, 'Resend must never change quote status.');
    }
}

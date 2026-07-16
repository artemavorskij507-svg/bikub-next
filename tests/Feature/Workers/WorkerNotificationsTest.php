<?php

namespace Tests\Feature\Workers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Notifications\CustomerTransactionalNotification;
use App\Notifications\Workers\NewDispatchAssignment;
use App\Notifications\Workers\SupportReplyReceived;
use App\Services\Dispatch\DispatchEngine;
use App\Services\Support\SupportTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WorkerNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function approvedWorker(): User
    {
        $worker = User::factory()->create();
        WorkerProfile::create(['user_id' => $worker->id, 'display_name' => 'Test Worker', 'worker_type' => 'delivery', 'status' => 'approved']);

        return $worker;
    }

    private function submittedOrderReadyForDispatch(): Order
    {
        $scenario = ServiceScenario::create([
            'scenario_key' => 'delivery.parcel.'.uniqid(),
            'slug' => 'wn-'.uniqid(),
            'title' => 'Worker Notification Test',
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);
        $customer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'ORD-WN-'.uniqid(),
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => 'delivery.parcel',
            'customer_id' => $customer->id,
            'customer_name' => 'WN Guest',
            'customer_email' => 'wn@example.test',
            'status' => OrderStatus::Submitted,
            'payment_status' => PaymentStatus::Reserved,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
            'estimated_total' => 250,
            'metadata' => ['delivery_address' => 'Kongensgate 1, 8514 Narvik'],
        ]);
        \App\Models\PaymentRecord::create([
            'payment_number' => 'PAY-WN-'.uniqid(),
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'provider' => 'stripe',
            'provider_reference' => 'pi_wn_'.uniqid(),
            'status' => 'reserved',
            'currency' => 'NOK',
            'amount' => 250,
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'authorized_at' => now(),
        ]);

        return $order->refresh();
    }

    private function dispatchEligibleWorker(): User
    {
        $worker = User::factory()->create();
        $profile = WorkerProfile::create([
            'user_id' => $worker->id,
            'display_name' => 'Test Worker',
            'worker_type' => 'delivery',
            'status' => 'approved',
            'can_deliver' => true,
            'metadata' => ['dispatch_eligibility_intended' => true],
        ]);
        \App\Models\WorkerAvailability::create(['user_id' => $worker->id, 'worker_profile_id' => $profile->id, 'status' => 'online']);

        return $worker;
    }

    public function test_worker_is_notified_when_assigned_a_new_dispatch(): void
    {
        Notification::fake();
        $worker = $this->dispatchEligibleWorker();
        $order = $this->submittedOrderReadyForDispatch();
        $admin = User::factory()->create();

        app(DispatchEngine::class)->assign($order, $worker, $admin);

        Notification::assertSentTo($worker, NewDispatchAssignment::class);
        Notification::assertSentTo($order->customer, \App\Notifications\Orders\WorkerAssigned::class);
    }

    public function test_worker_notifications_page_renders_and_marks_read(): void
    {
        $worker = $this->approvedWorker();
        $order = $this->submittedOrderReadyForDispatch();
        $worker->notify(new NewDispatchAssignment($order));

        $notification = $worker->notifications()->first();
        $this->assertNotNull($notification);

        $this->actingAs($worker)
            ->get(route('worker.notifications.index'))
            ->assertOk()
            ->assertSee('New job assigned');

        $this->actingAs($worker)
            ->post(route('worker.notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_worker_notifications_mark_all_read(): void
    {
        $worker = $this->approvedWorker();
        $order = $this->submittedOrderReadyForDispatch();
        $worker->notify(new NewDispatchAssignment($order));
        $worker->notify(new NewDispatchAssignment($order));

        $this->assertSame(2, $worker->unreadNotifications()->count());

        $this->actingAs($worker)->post(route('worker.notifications.read-all'))->assertRedirect();

        $this->assertSame(0, $worker->fresh()->unreadNotifications()->count());
    }

    public function test_worker_nav_shows_unread_badge(): void
    {
        $worker = $this->approvedWorker();
        $order = $this->submittedOrderReadyForDispatch();
        $worker->notify(new NewDispatchAssignment($order));

        $this->actingAs($worker)
            ->get(route('worker.dashboard'))
            ->assertOk()
            ->assertSee('worker-nav-badge', false);
    }

    public function test_admin_reply_to_a_worker_visible_message_notifies_the_worker(): void
    {
        Notification::fake();
        $worker = $this->approvedWorker();
        $profile = WorkerProfile::where('user_id', $worker->id)->first();
        $order = $this->submittedOrderReadyForDispatch();
        $admin = User::factory()->create();
        $ticket = SupportTicket::create([
            'ticket_number' => 'SUP-WN-'.uniqid(),
            'subject' => 'Worker notification test',
            'order_id' => $order->id,
            'worker_profile_id' => $profile->id,
        ]);

        app(SupportTicketService::class)->addMessage($ticket, [
            'body' => 'We have addressed your concern.',
            'message_type' => 'public_reply',
            'visibility' => 'worker_visible',
        ], $admin);

        Notification::assertSentTo($worker, SupportReplyReceived::class);
    }

    public function test_admin_reply_to_a_customer_visible_message_notifies_the_customer(): void
    {
        Notification::fake();
        $order = $this->submittedOrderReadyForDispatch();
        $admin = User::factory()->create();
        $ticket = SupportTicket::create([
            'ticket_number' => 'SUP-WN2-'.uniqid(),
            'subject' => 'Customer notification test',
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
        ]);

        app(SupportTicketService::class)->addMessage($ticket, [
            'body' => 'We have addressed your concern.',
            'message_type' => 'public_reply',
            'visibility' => 'customer_visible',
        ], $admin);

        Notification::assertSentTo(
            $order->customer,
            CustomerTransactionalNotification::class,
            fn ($n) => $n->event === 'support_reply'
        );
    }

    public function test_internal_notes_never_notify_anyone(): void
    {
        Notification::fake();
        $order = $this->submittedOrderReadyForDispatch();
        $admin = User::factory()->create();
        $ticket = SupportTicket::create([
            'ticket_number' => 'SUP-WN3-'.uniqid(),
            'subject' => 'Internal note test',
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
        ]);

        app(SupportTicketService::class)->addMessage($ticket, [
            'body' => 'Internal-only note.',
            'message_type' => 'internal_note',
        ], $admin);

        Notification::assertNothingSent();
    }
}

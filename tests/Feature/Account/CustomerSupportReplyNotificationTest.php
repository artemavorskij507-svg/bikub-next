<?php

namespace Tests\Feature\Account;

use App\Events\Support\SupportReplyCreated;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\Support\SupportReplyToCustomerNotification;
use App\Services\Support\SupportNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerSupportReplyNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeTicket(User $customer): SupportTicket
    {
        return SupportTicket::create([
            'ticket_number' => 'SUP-TEST-'.uniqid(),
            'status' => 'open',
            'priority' => 'normal',
            'category' => 'general',
            'subject' => 'Test ticket',
            'source' => 'account',
            'visibility' => 'customer_visible',
            'customer_id' => $customer->id,
            'created_by_id' => $customer->id,
        ]);
    }

    private function addSupportReply(SupportTicket $ticket, User $author): SupportMessage
    {
        return SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'author_id' => $author->id,
            'author_type' => 'support',
            'message_type' => 'reply',
            'body' => 'We received your request and are looking into it.',
            'visibility' => 'customer_visible',
        ]);
    }

    public function test_support_reply_creates_in_app_database_notification(): void
    {
        Event::fake([SupportReplyCreated::class]);
        $customer = User::factory()->create(['communication_preferences' => ['email' => false, 'sms' => false, 'marketing' => false]]);
        $agent = User::factory()->create();
        $ticket = $this->makeTicket($customer);
        $this->addSupportReply($ticket, $agent);

        (new SupportNotificationService())->adminReplyToCustomer($ticket);

        $note = $customer->notifications()->latest()->first();
        $this->assertNotNull($note, 'A database notification must be created for the customer');
        $this->assertSame(SupportReplyToCustomerNotification::class, $note->type);
        $this->assertSame('support', $note->data['category'] ?? null);
        $this->assertSame($ticket->id, $note->data['ticket_id'] ?? null);
        $this->assertStringStartsWith('/account/support/', $note->data['href']);
        $this->assertArrayHasKey('idempotency_key', $note->toArray());
        $this->assertSame('support_reply:'.$ticket->messages()->latest('id')->first()->id, $note->idempotency_key);
    }

    public function test_support_reply_broadcasts_safe_event_after_commit(): void
    {
        Event::fake([SupportReplyCreated::class]);
        $customer = User::factory()->create();
        $agent = User::factory()->create();
        $ticket = $this->makeTicket($customer);
        $this->addSupportReply($ticket, $agent);

        (new SupportNotificationService())->adminReplyToCustomer($ticket);

        Event::assertDispatched(SupportReplyCreated::class, function (SupportReplyCreated $event) use ($customer, $ticket) {
            $payload = $event->broadcastWith();
            $this->assertSame('SupportReplyCreated.v1', $event->broadcastAs());
            $this->assertSame($customer->id, $payload['customer_id']);
            $this->assertSame($ticket->id, $payload['ticket_id']);
            $this->assertSame('support_reply', $payload['notification_type']);
            $this->assertArrayNotHasKey('body', $payload);
            $this->assertArrayNotHasKey('email', $payload);
            $this->assertArrayNotHasKey('phone', $payload);
            return true;
        });
        // Event must broadcast to the customer's private channel only.
        $message = $ticket->messages()->latest('id')->first();
        $channels = SupportReplyCreated::fromPersisted($ticket, $message, $customer, 'nid')->broadcastOn();
        $this->assertSame('private-user.'.$customer->id, $channels[0]->name);
    }

    public function test_support_reply_is_idempotent_per_message(): void
    {
        $customer = User::factory()->create();
        $agent = User::factory()->create();
        $ticket = $this->makeTicket($customer);
        $this->addSupportReply($ticket, $agent);

        $service = new SupportNotificationService();
        $service->adminReplyToCustomer($ticket);
        $service->adminReplyToCustomer($ticket); // duplicate call, same message

        $count = DatabaseNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $customer->id)
            ->where('type', SupportReplyToCustomerNotification::class)
            ->count();
        $this->assertSame(1, $count, 'No duplicate notification for the same support reply');
    }

    public function test_message_without_customer_visible_reply_creates_no_notification(): void
    {
        $customer = User::factory()->create();
        $ticket = $this->makeTicket($customer);
        // Internal note only — must NOT notify the customer in-app.
        SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'author_id' => $customer->id,
            'author_type' => 'support',
            'message_type' => 'internal_note',
            'body' => 'internal',
            'visibility' => 'internal',
        ]);

        (new SupportNotificationService())->adminReplyToCustomer($ticket);

        $this->assertSame(0, $customer->notifications()->count());
    }

    public function test_web_push_dispatched_only_when_subscribed_and_enabled(): void
    {
        Notification::fake();
        $enabled = User::factory()->create([
            'communication_preferences' => ['email' => false, 'sms' => false, 'push' => true],
        ]);
        $enabled->pushSubscriptions()->create(['endpoint' => 'https://example.com/sub/1', 'keys' => ['p256dh' => 'x', 'auth' => 'y']]);
        $ticket = $this->makeTicket($enabled);
        $this->addSupportReply($ticket, User::factory()->create());
        (new SupportNotificationService())->adminReplyToCustomer($ticket);
        Notification::assertSentTo($enabled, \App\Notifications\CustomerWebPushNotification::class);

        Notification::fake();
        $noSub = User::factory()->create(['communication_preferences' => ['push' => true]]);
        $ticket2 = $this->makeTicket($noSub);
        $this->addSupportReply($ticket2, User::factory()->create());
        (new SupportNotificationService())->adminReplyToCustomer($ticket2);
        Notification::assertNotSentTo($noSub, \App\Notifications\CustomerWebPushNotification::class);
    }

    public function test_settings_sound_preference_persists(): void
    {
        $user = User::factory()->create(['communication_preferences' => ['email' => true, 'sms' => false, 'push' => false, 'marketing' => false]]);
        $this->actingAs($user);

        $this->patchJson('/account/api/settings', [
            'locale' => 'en',
            'sound_notifications' => true,
        ])->assertOk();

        $user->refresh();
        $this->assertTrue($user->communication_preferences['sound'] ?? false);

        $this->patchJson('/account/api/settings', ['locale' => 'en', 'sound_notifications' => false])
            ->assertOk();
        $user->refresh();
        $this->assertFalse($user->communication_preferences['sound'] ?? true);
    }
}

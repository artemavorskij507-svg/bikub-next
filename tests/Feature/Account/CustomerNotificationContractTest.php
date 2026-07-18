<?php

namespace Tests\Feature\Account;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\Orders\OrderStatusChanged;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Notifications\Orders\OrderLifecycleNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerNotificationContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_projects_canonical_and_legacy_payloads_with_owned_links_only(): void
    {
        $user = User::factory()->create();
        $owned = $this->order($user);
        $other = $this->order(User::factory()->create());
        $user->notify(new OrderLifecycleNotification($owned, 'order_accepted'));
        DatabaseNotification::query()->create([
            'id' => (string) Str::uuid(), 'type' => 'Legacy', 'notifiable_type' => User::class, 'notifiable_id' => $user->id,
            'data' => ['title' => 'Legacy title', 'event_type' => 'legacy_event', 'action_url' => '/account/orders/'.$other->id],
        ]);

        $items = $this->actingAs($user)->getJson('/account/api/notifications')->assertOk()->json('data.items');
        $canonical = collect($items)->firstWhere('eventType', 'order_accepted');
        $this->assertSame(['eventType', 'category', 'title', 'body', 'href', 'createdAt', 'readAt'], array_values(array_intersect(['eventType', 'category', 'title', 'body', 'href', 'createdAt', 'readAt'], array_keys($canonical))));
        $this->assertSame('/account/orders/'.$owned->id, $canonical['href']);
        $this->assertFalse($canonical['legacyFallback']);
        $legacy = collect($items)->firstWhere('eventType', 'legacy_event');
        $this->assertNull($legacy['href']);
    }

    public function test_significant_status_events_create_one_localized_database_notification(): void
    {
        config(['broadcasting.default' => 'null']);

        foreach (['en', 'nb', 'ru', 'uk'] as $locale) {
            $user = User::factory()->create(['preferred_locale' => $locale]);
            $order = $this->order($user);
            foreach (['submitted' => 'order_submitted', 'accepted' => 'order_accepted', 'in_progress' => 'order_in_progress', 'completed' => 'order_completed', 'cancelled' => 'order_cancelled'] as $status => $eventType) {
                event(new OrderStatusChanged($order->id, 'previous', $status, now()->toIso8601String()));
                $notification = $user->notifications()->where('data->eventType', $eventType)->firstOrFail();
                $this->assertSame($eventType, $notification->data['eventType']);
                $this->assertNotSame('', $notification->data['title']);
                $this->assertNotSame('', $notification->data['body']);
            }
            $this->assertSame(5, $user->notifications()->count());
        }
    }

    public function test_profile_and_security_use_the_same_email_verification_truth(): void
    {
        foreach ([null, now()] as $verifiedAt) {
            $user = User::factory()->create(['email_verified_at' => $verifiedAt]);
            $profile = $this->actingAs($user)->getJson('/account/api/profile')->assertOk()->json('data.emailVerified');
            $security = $this->getJson('/account/api/security')->assertOk()->json('data.emailVerified');
            $this->assertSame($verifiedAt !== null, $profile);
            $this->assertSame($profile, $security);
        }
    }

    private function order(User $customer): Order
    {
        $scenario = ServiceScenario::create(['scenario_key' => 'notification.'.Str::uuid(), 'slug' => 'notification-'.Str::random(8), 'title' => 'Notification', 'service_type' => 'delivery', 'status' => 'active', 'currency' => 'NOK']);
        return Order::create(['order_number' => 'NOT-'.Str::random(8), 'customer_id' => $customer->id, 'service_scenario_id' => $scenario->id, 'service_scenario_key' => $scenario->scenario_key, 'customer_name' => $customer->name, 'customer_email' => $customer->email, 'status' => OrderStatus::Submitted, 'payment_status' => PaymentStatus::Pending, 'currency' => 'NOK', 'source' => 'test', 'locale' => 'en'])->refresh();
    }
}

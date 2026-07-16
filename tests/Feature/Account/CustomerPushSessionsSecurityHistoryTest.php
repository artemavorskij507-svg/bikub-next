<?php

namespace Tests\Feature\Account;

use App\Models\CustomerSecurityEvent;
use App\Models\CustomerSession;
use App\Models\User;
use App\Notifications\CustomerWebPushNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class CustomerPushSessionsSecurityHistoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_push_subscription_lifecycle_persists_preference_and_never_exposes_private_vapid_key(): void
    {
        config(['webpush.vapid.subject' => 'mailto:push@example.test', 'webpush.vapid.public_key' => 'public-test-key', 'webpush.vapid.private_key' => 'private-test-key']);
        $user = User::factory()->create(['communication_preferences' => ['push' => false]]);

        // DatabaseTransactions reuses the user ID, while throttles persist in Redis.
        // Clear only this fixture key so route limits remain exercised in production.
        RateLimiter::clear((string) $user->getAuthIdentifier());

        $payload = [
            'endpoint' => 'https://push.example.test/subscription',
            'keys' => ['p256dh' => 'key', 'auth' => 'token'],
            'content_encoding' => 'aesgcm',
        ];

        $this->actingAs($user)->postJson('/account/api/push-subscriptions', $payload)
            ->assertCreated()
            ->assertJsonPath('data.subscribed', true);
        $this->assertDatabaseHas('push_subscriptions', ['subscribable_id' => $user->id, 'endpoint' => $payload['endpoint']]);
        $this->assertTrue((bool) $user->fresh()->communication_preferences['push']);

        $bootstrap = $this->actingAs($user)->getJson('/account/api/bootstrap')->assertOk();
        $this->assertSame('public-test-key', $bootstrap->json('data.push.publicKey'));
        $this->assertStringNotContainsString('private-test-key', $bootstrap->getContent());

        Notification::fake();
        $this->actingAs($user)->postJson('/account/api/push-subscriptions/test')
            ->assertAccepted()
            ->assertJsonPath('data.queued', true);
        Notification::assertSentTo($user, CustomerWebPushNotification::class);

        $message = (new CustomerWebPushNotification('BiKuBe', 'Test', '/account/notifications'))->toWebPush($user)->toArray();
        $this->assertSame('/account/notifications', $message['data']['url']);

        $this->actingAs($user)->deleteJson('/account/api/push-subscriptions', [])
            ->assertOk()
            ->assertJsonPath('data.subscribed', false);
        $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => $payload['endpoint']]);
        $this->assertFalse((bool) $user->fresh()->communication_preferences['push']);

        RateLimiter::clear((string) $user->getAuthIdentifier());
        // This assertion verifies readiness validation, not rate limiting. The route limiter is covered in production.
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->actingAs($user)->postJson('/account/api/push-subscriptions/test')->assertStatus(422);
    }

    public function test_session_registry_lists_safe_projection_and_revokes_one_and_all_other_sessions_with_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPassword123!')]);
        $this->actingAs($user)->getJson('/account/api/security')->assertOk();
        $other = CustomerSession::query()->create([
            'user_id' => $user->id,
            'public_id' => (string) str()->uuid(),
            'session_id_hash' => hash('sha256', 'other-session'),
            'ip_address' => '203.0.113.8',
            'user_agent' => 'Firefox',
            'last_activity_at' => now()->subHour(),
        ]);
        $response = $this->actingAs($user)->getJson('/account/api/security')->assertOk();
        $json = $response->getContent();
        $this->assertStringNotContainsString(session()->getId(), $json);
        $this->assertStringNotContainsString('other-session', $json);
        $response->assertJsonPath('data.sessionManagement', true)->assertJsonCount(2, 'data.sessions');
        $this->actingAs($user)->deleteJson('/account/api/security/sessions/'.$other->public_id, ['password' => 'wrong'])->assertStatus(422);
        $this->actingAs($user)->deleteJson('/account/api/security/sessions/'.$other->public_id, ['password' => 'OldPassword123!'])->assertOk();
        $this->assertDatabaseHas('customer_sessions', ['id' => $other->id]);
        $this->assertNotNull($other->fresh()->revoked_at);
        CustomerSession::query()->create(['user_id' => $user->id, 'public_id' => (string) str()->uuid(), 'session_id_hash' => hash('sha256', 'third'), 'last_activity_at' => now()]);
        $this->actingAs($user)->deleteJson('/account/api/security/sessions', ['password' => 'OldPassword123!'])->assertOk();
        $this->assertSame(1, CustomerSession::query()->where('user_id', $user->id)->whereNull('revoked_at')->count());
    }

    public function test_customer_security_history_is_owned_and_customer_safe(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        CustomerSecurityEvent::record($user, 'password_changed', request());
        CustomerSecurityEvent::record($other, 'two_factor_enabled', request());
        $response = $this->actingAs($user)->getJson('/account/api/security')->assertOk();
        $response->assertJsonCount(1, 'data.history')->assertJsonPath('data.history.0.type', 'password_changed');
        $json = $response->getContent();
        $this->assertStringNotContainsString('session_id', $json);
        $this->assertStringNotContainsString('user_agent', $json);
        $this->assertStringNotContainsString('203.0.113.8', $json);
    }
}

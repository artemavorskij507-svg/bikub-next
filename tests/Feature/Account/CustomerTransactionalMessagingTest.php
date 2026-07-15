<?php

namespace Tests\Feature\Account;

use App\Channels\TwilioSmsChannel;
use App\Events\Orders\OrderStatusChanged;
use App\Listeners\DispatchCustomerTransactionalMessage;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\CustomerTransactionalNotification;
use App\Notifications\CustomerVerifyEmail;
use App\Services\Messaging\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerTransactionalMessagingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Notification::fake();
        $this->seedOperationsSettings();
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

    public function test_essential_security_delivery_ignores_opt_out_but_marketing_never_enters_transactional_channels(): void
    {
        $user = User::factory()->create(['phone' => '+4799991234', 'phone_verified_at' => now(), 'communication_preferences' => ['email' => false, 'sms' => false, 'marketing' => true]]);
        $notification = new CustomerTransactionalNotification('password_changed', essential: true, smsEligible: true);
        $this->assertSame(['mail', TwilioSmsChannel::class], $notification->via($user));
        $this->assertSame('Password changed', $notification->toMail($user->forceFill(['preferred_locale' => 'en']))->subject);
    }

    public function test_admin_email_kill_switch_blocks_even_essential_mail(): void
    {
        app(\App\Settings\OperationsSettings::class)->email_notifications_enabled = false;
        app(\App\Settings\OperationsSettings::class)->save();

        $user = User::factory()->make(['communication_preferences' => ['email' => true, 'sms' => false]]);
        $notification = new CustomerTransactionalNotification('password_changed', essential: true, smsEligible: true);

        $this->assertSame([], $notification->via($user));
    }

    public function test_admin_sms_kill_switch_blocks_sms_even_when_essential_and_opted_in(): void
    {
        app(\App\Settings\OperationsSettings::class)->sms_notifications_enabled = false;
        app(\App\Settings\OperationsSettings::class)->save();

        $user = User::factory()->make(['phone' => '+4799991234', 'phone_verified_at' => now(), 'communication_preferences' => ['email' => false, 'sms' => true]]);
        $notification = new CustomerTransactionalNotification('password_changed', essential: true, smsEligible: true);

        // Essential still forces mail (the email kill-switch is untouched here) -
        // only the SMS channel must be blocked by the SMS kill-switch.
        $this->assertSame(['mail'], $notification->via($user));
    }

    public function test_kill_switches_enabled_by_default_do_not_change_existing_behavior(): void
    {
        $user = User::factory()->make(['phone' => '+4799991234', 'phone_verified_at' => now(), 'communication_preferences' => ['email' => false, 'sms' => false]]);
        $notification = new CustomerTransactionalNotification('password_changed', essential: true, smsEligible: true);

        $this->assertSame(['mail', TwilioSmsChannel::class], $notification->via($user));
    }

    public function test_optional_transactional_preferences_and_locales_are_enforced(): void
    {
        foreach (['ru', 'nb', 'en', 'uk'] as $locale) {
            $user = User::factory()->make(['preferred_locale' => $locale, 'communication_preferences' => ['email' => false, 'sms' => false]]);
            $notification = new CustomerTransactionalNotification('quote_ready', ['order_number' => 'BKB-1']);
            $this->assertSame([], $notification->via($user));
            $this->assertNotEmpty($notification->toMail($user)->subject);
        }
    }

    public function test_email_verification_uses_the_queued_transactional_notification(): void
    {
        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();
        Notification::assertSentTo($user, CustomerVerifyEmail::class, fn (CustomerVerifyEmail $notification) => $notification->locale === 'nb');
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, new CustomerVerifyEmail());
    }

    public function test_meaningful_order_statuses_dispatch_once_and_noise_does_not(): void
    {
        $user = User::factory()->create(['communication_preferences' => ['email' => true, 'sms' => false]]);
        $scenario = ServiceScenario::create(['scenario_key' => 'wave4.test', 'slug' => 'wave4-test', 'title' => 'Wave 4', 'service_type' => 'delivery', 'status' => 'active', 'currency' => 'NOK']);
        $order = Order::create(['order_number' => 'BKB-W4', 'customer_id' => $user->id, 'service_scenario_id' => $scenario->id, 'service_scenario_key' => $scenario->scenario_key, 'status' => 'draft', 'payment_status' => 'not_required', 'currency' => 'NOK']);
        $listener = app(DispatchCustomerTransactionalMessage::class);
        $listener->orderStatus(new OrderStatusChanged($order->id, 'draft', 'submitted', now()->toIso8601String()));
        $listener->orderStatus(new OrderStatusChanged($order->id, 'draft', 'submitted', now()->toIso8601String()));
        $listener->orderStatus(new OrderStatusChanged($order->id, 'submitted', 'awaiting_dispatch', now()->toIso8601String()));
        Notification::assertSentToTimes($user, CustomerTransactionalNotification::class, 1);
        Notification::assertSentTo($user, CustomerTransactionalNotification::class, fn ($n) => $n->event === 'order_created' && $n->idempotencyKey === 'order-status:'.$order->id.':submitted');
    }

    public function test_customer_visible_support_reply_dispatches_but_internal_and_customer_messages_do_not(): void
    {
        $user = User::factory()->create(['communication_preferences' => ['email' => true]]);
        $ticket = SupportTicket::create(['ticket_number' => 'SUP-W4', 'status' => 'open', 'priority' => 'normal', 'category' => 'general', 'subject' => 'Wave 4', 'source' => 'account', 'visibility' => 'customer_visible', 'customer_id' => $user->id, 'created_by_id' => $user->id]);
        SupportMessage::create(['support_ticket_id' => $ticket->id, 'author_id' => $user->id, 'author_type' => 'support', 'message_type' => 'reply', 'body' => 'Reply', 'visibility' => 'customer_visible']);
        SupportMessage::create(['support_ticket_id' => $ticket->id, 'author_id' => $user->id, 'author_type' => 'support', 'message_type' => 'internal_note', 'body' => 'Internal', 'visibility' => 'internal']);
        Notification::assertSentToTimes($user, CustomerTransactionalNotification::class, 1);
    }

    public function test_twilio_is_faked_and_delivery_logs_are_redacted(): void
    {
        config()->set('services.twilio', ['sid' => 'ACfake', 'token' => 'fake-token', 'from' => '+4700000000']);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SMfake'], 201)]);
        app(SmsService::class)->send('+4799991234', 'test body', ['event' => 'password_changed', 'idempotency_key' => 'w4']);
        Http::assertSent(fn ($request) => $request['To'] === '+4799991234' && $request['Body'] === 'test body');
        $method = new \ReflectionMethod(SmsService::class, 'redact');
        $this->assertSame('*******1234', $method->invoke(app(SmsService::class), '+4799991234'));
    }
    public function test_phone_otp_uses_customer_locale_and_twilio_fake(): void
    {
        config()->set('services.twilio', ['sid' => 'ACfake', 'token' => 'fake-token', 'from' => '+4700000000']);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SMfake'], 201)]);
        $user = User::factory()->create(['preferred_locale' => 'ru']);
        $this->actingAs($user)->postJson('/account/api/profile/phone/request', ['phone' => '+4790001234'])->assertOk();
        Http::assertSent(fn ($request) => $request['To'] === '+4790001234' && str_starts_with((string) $request['Body'], 'Код подтверждения BiKuBe: '));
    }

    public function test_twilio_retries_and_failure_log_contains_no_message_or_credentials(): void
    {
        config()->set('services.twilio', ['sid' => 'ACfake', 'token' => 'fake-token', 'from' => '+4700000000']);
        Http::fakeSequence()->push(['message' => 'temporary'], 503)->push(['message' => 'temporary'], 503)->push(['message' => 'rejected'], 503);
        Log::spy();
        try {
            app(SmsService::class)->send('+4790001234', 'sensitive body', ['event' => 'order_completed', 'idempotency_key' => 'w4-failure']);
            $this->fail('Expected provider rejection.');
        } catch (RuntimeException) {
            $this->assertCount(3, Http::recorded());
        }
        Log::shouldHaveReceived('warning')->once()->with('transactional_sms_failed', \Mockery::on(function (array $context): bool {
            return $context['recipient'] === '*******1234'
                && $context['event'] === 'order_completed'
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'sensitive body')
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'fake-token');
        }));
    }

    public function test_phone_otp_resend_cooldown_prevents_duplicate_provider_send(): void
    {
        $sms = \Mockery::mock(SmsService::class);
        $sms->shouldReceive('send')->once();
        $this->app->instance(SmsService::class, $sms);
        $user = User::factory()->create(['preferred_locale' => 'en']);
        $this->actingAs($user)->postJson('/account/api/profile/phone/request', ['phone' => '+4790001234'])->assertOk()->assertJsonPath('data.resendAfter', 60);
        $this->postJson('/account/api/profile/phone/request', ['phone' => '+4790001234'])->assertStatus(429);
    }

    public function test_branded_transactional_mail_is_fully_norwegian_without_framework_fallback_copy(): void
    {
        $user = User::factory()->create(['preferred_locale' => 'nb']);
        $mail = (new CustomerTransactionalNotification('support_reply', ['url' => '/account/support/1']))->toMail($user);
        $html = $mail->render();

        $this->assertStringContainsString('Nytt svar fra kundestøtte', $html);
        $this->assertStringContainsString('Åpne BiKuBe', $html);
        $this->assertStringContainsString('Hvis knappen ikke virker', $html);
        $this->assertStringContainsString('/images/email/bikube-arctic-header.jpg', $html);
        $this->assertStringNotContainsString("If you're having trouble", $html);
    }

    public function test_branded_verification_mail_uses_norwegian_copy_and_a_valid_signed_url(): void
    {
        $user = User::factory()->create(['preferred_locale' => 'nb']);
        $mail = (new \App\Notifications\CustomerVerifyEmail())->toMail($user);
        $html = $mail->render();

        $this->assertStringContainsString('Bekreft e-postadressen din', $html);
        $this->assertStringContainsString('Bekreft e-post', $html);
        $this->assertStringContainsString('/email/verify-link/'.$user->id.'/', $html);
        $this->assertStringContainsString('signature=', $html);
        $this->assertStringNotContainsString('Verify Email Address', $html);

        $this->get($mail->viewData['url'])->assertRedirect('/login?verified=1');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

}

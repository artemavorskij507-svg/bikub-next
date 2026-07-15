<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class CustomerVerificationPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_request_with_common_norwegian_format_and_confirm_phone_otp(): void
    {
        $this->fakeSmsAccepted();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/account/api/profile/phone/request', ['phone' => '+47 412 34 567'])
            ->assertOk()
            ->assertJsonPath('data.phone', '+4741234567')
            ->assertJsonPath('data.pending', true);

        $this->assertSame('+4741234567', $user->fresh()->phone);
        $this->assertNull($user->fresh()->phone_verified_at);

        $request = Http::recorded()->first()[0];
        preg_match('/([0-9]{6})$/', (string) $request['Body'], $matches);

        $this->postJson('/account/api/profile/phone/confirm', ['code' => $matches[1]])
            ->assertOk()
            ->assertJsonPath('data.phone', '+4741234567')
            ->assertJsonPath('data.phoneVerified', true)
            ->assertJsonPath('data.pending', false);

        $this->assertNotNull($user->fresh()->phone_verified_at);
    }

    public function test_local_and_0047_formats_are_normalized(): void
    {
        $this->fakeSmsAccepted();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/account/api/profile/phone/request', ['phone' => '412 34 567'])
            ->assertOk()
            ->assertJsonPath('data.phone', '+4741234567');

        cache()->flush();

        $this->postJson('/account/api/profile/phone/request', ['phone' => '0047 987 65 432'])
            ->assertOk()
            ->assertJsonPath('data.phone', '+47'.'98765432');
    }

    public function test_international_number_is_persisted_for_a_fresh_session(): void
    {
        $this->fakeSmsAccepted();
        $user = User::factory()->create();
        $internationalPhone = '+44'.'7700900123';

        $this->actingAs($user)
            ->postJson('/account/api/profile/phone/request', ['phone' => '0044 7700 900123'])
            ->assertOk()
            ->assertJsonPath('data.phone', $internationalPhone)
            ->assertJsonPath('data.pending', true);

        $this->assertSame($internationalPhone, $user->fresh()->phone);
        $this->assertNull($user->fresh()->phone_verified_at);

        $this->flushSession();
        $this->actingAs($user->fresh())
            ->getJson('/account/api/profile')
            ->assertOk()
            ->assertJsonPath('data.phone', $internationalPhone)
            ->assertJsonPath('data.phoneVerified', false);
    }

    public function test_provider_failure_preserves_existing_verified_phone(): void
    {
        config(['services.twilio.sid' => 'AC_test', 'services.twilio.token' => 'token', 'services.twilio.from' => '+4712345678']);
        Http::fake(['api.twilio.com/*' => Http::response(['message' => 'down'], 500)]);
        $verifiedAt = now()->subDay();
        $user = User::factory()->create(['phone' => '+4740000000', 'phone_verified_at' => $verifiedAt]);

        $this->actingAs($user)
            ->postJson('/account/api/profile/phone/request', ['phone' => '41234567'])
            ->assertStatus(503)
            ->assertJsonStructure(['message', 'errors']);

        $fresh = $user->fresh();
        $this->assertSame('+4740000000', $fresh->phone);
        $this->assertNotNull($fresh->phone_verified_at);
        $this->assertSame($verifiedAt->format('Y-m-d H:i:s'), $fresh->phone_verified_at->format('Y-m-d H:i:s'));
    }

    public function test_changing_verified_phone_clears_verification_after_provider_acceptance(): void
    {
        $this->fakeSmsAccepted();
        $user = User::factory()->create(['phone' => '+4740000000', 'phone_verified_at' => now()]);

        $this->actingAs($user)
            ->postJson('/account/api/profile/phone/request', ['phone' => '41234567'])
            ->assertOk()
            ->assertJsonPath('data.pending', true);

        $this->assertSame('+4741234567', $user->fresh()->phone);
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_invalid_phone_and_cooldown_return_precise_json_errors(): void
    {
        $this->fakeSmsAccepted();
        $user = User::factory()->create(['preferred_locale' => 'en']);

        $this->actingAs($user)
            ->postJson('/account/api/profile/phone/request', ['phone' => '123'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Enter a country code and phone number, or an 8-digit Norwegian number.')
            ->assertJsonStructure(['errors' => ['phone']]);

        $this->postJson('/account/api/profile/phone/request', ['phone' => '41234567'])->assertOk();
        $this->postJson('/account/api/profile/phone/request', ['phone' => '41234567'])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Wait 60 seconds before requesting another code.');
    }

    private function fakeSmsAccepted(): void
    {
        config(['services.twilio.sid' => 'AC_test', 'services.twilio.token' => 'token', 'services.twilio.from' => '+4712345678']);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM_test'], 201)]);
    }
}

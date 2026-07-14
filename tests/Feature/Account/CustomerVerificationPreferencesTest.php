<?php
namespace Tests\Feature\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
final class CustomerVerificationPreferencesTest extends TestCase
{
    use RefreshDatabase;
    public function test_customer_can_request_and_confirm_phone_otp_and_persist_preferences(): void
    {
        config(['services.twilio.sid' => 'AC_test', 'services.twilio.token' => 'token', 'services.twilio.from' => '+4712345678']);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM_test'], 201)]);
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/account/api/profile/phone/request', ['phone' => '+4791234567'])->assertOk();
        $request = Http::recorded()->first()[0];
        preg_match('/([0-9]{6})$/', (string) $request['Body'], $matches);
        $this->postJson('/account/api/profile/phone/confirm', ['code' => $matches[1]])->assertOk()->assertJsonPath('data.phoneVerified', true);
        $this->patchJson('/account/api/settings', ['locale' => 'nb', 'email_notifications' => true, 'sms_notifications' => false, 'push_notifications' => true, 'marketing_notifications' => false])->assertOk()->assertJsonPath('data.preferences.push', true);
        $this->assertNotNull($user->fresh()->phone_verified_at);
    }
}

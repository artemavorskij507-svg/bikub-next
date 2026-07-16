<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Tests\TestCase;

class CustomerStrongAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_strong_authentication_schema_and_model_contracts_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']));
        $this->assertTrue(Schema::hasTable('passkeys'));
        $this->assertContains(TwoFactorAuthenticatable::class, class_uses_recursive(User::class));
        $this->assertInstanceOf(PasskeyUser::class, new User());
    }

    public function test_security_api_exposes_only_safe_strong_authentication_state(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPassword123!')]);
        $response = $this->actingAs($user)->getJson('/account/api/security');
        $response->assertOk()->assertJsonPath('data.twoFactor.enabled', false)->assertJsonPath('data.passkeys', []);
        $body = $response->getContent();
        $this->assertStringNotContainsString('two_factor_secret', $body);
        $this->assertStringNotContainsString('recovery_codes', $body);
        $this->assertStringNotContainsString('credential_id', $body);
    }

    public function test_official_fortify_and_passkey_routes_are_registered(): void
    {
        foreach (['two-factor.enable', 'two-factor.confirm', 'two-factor.disable', 'two-factor.recovery-codes', 'passkey.login', 'passkey.store', 'passkey.destroy'] as $name) {
            $this->assertTrue(Route::has($name), "Missing route {$name}");
        }
    }

    public function test_passkey_management_requires_recent_password_confirmation(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->getJson('/user/passkeys/options');
        $this->assertSame(423, $response->status());
    }

    public function test_second_user_cannot_list_or_delete_another_users_passkey_after_password_confirmation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $passkey = $owner->passkeys()->create([
            'name' => 'Owner passkey',
            'credential_id' => 'credential-owner-only',
            'credential' => ['aaguid' => '00000000-0000-0000-0000-000000000000'],
        ]);

        $this->actingAs($other)->getJson('/account/api/security')
            ->assertOk()
            ->assertJsonPath('data.passkeys', []);

        $this->actingAs($other)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->deleteJson('/user/passkeys/'.$passkey->id)
            ->assertForbidden();

        $this->assertDatabaseHas('passkeys', ['id' => $passkey->id, 'user_id' => $owner->id]);
    }
}

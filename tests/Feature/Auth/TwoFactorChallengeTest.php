<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Tests\TestCase;

/**
 * FortifyServiceProvider previously registered a login view, register view,
 * and forgot-password view, but never Fortify::twoFactorChallengeView() -
 * so any user with two-factor authentication enabled hit a real 500
 * (BindingResolutionException: Target [TwoFactorChallengeViewResponse] is
 * not instantiable) the moment they logged in, since Fortify had no view to
 * render for the challenge screen it otherwise correctly redirected to.
 */
class TwoFactorChallengeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is required for this test.');
        }
    }

    public function test_two_factor_challenge_page_renders_for_a_user_with_2fa_enabled(): void
    {
        $provider = app(TwoFactorAuthenticationProvider::class);
        $secret = $provider->generateSecretKey();

        $user = User::factory()->create([
            'two_factor_secret' => encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ]);

        // Simulate the exact session state Fortify's own
        // RedirectIfTwoFactorAuthenticatable action sets after a correct
        // password but before the 2FA code is verified.
        $this->withSession(['login.id' => $user->id]);

        $response = $this->get('/two-factor-challenge');

        $response->assertOk();
        $response->assertSee('Two-factor verification');
        $response->assertSee('Authentication code', false);
    }
}

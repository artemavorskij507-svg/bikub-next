<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_link_renders_the_reset_form(): void
    {
        $response = $this->get('/reset-password/test-reset-token?email=approver%40example.com');

        $response->assertOk();
        $response->assertSee('Reset your password');
        $response->assertSee('action="'.route('password.update').'"', false);
        $response->assertSee('name="token"', false);
        $response->assertSee('value="test-reset-token"', false);
        $response->assertSee('value="approver@example.com"', false);
    }

    public function test_valid_broker_token_resets_the_password_end_to_end(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewStrongPassword!2026',
            'password_confirmation' => 'NewStrongPassword!2026',
        ]);

        $response->assertRedirect('/login');
        $this->assertTrue(Hash::check('NewStrongPassword!2026', $user->fresh()->password));
        $this->assertGuest();
    }
}

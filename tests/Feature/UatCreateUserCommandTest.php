<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UatCreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_and_invalid_or_duplicate_email_never_create_users(): void
    {
        $existing = User::factory()->create(['email' => 'existing@example.invalid']);
        foreach (['', '%', 'a_b@example.invalid', 'bad'] as $email) {
            $this->artisan('uat:create-user', ['--email' => $email, '--execute' => true])
                ->assertFailed();
        }
        $this->artisan('uat:create-user', ['--email' => 'dry@example.invalid'])
            ->assertSuccessful();
        $this->artisan('uat:create-user', ['--email' => $existing->email, '--execute' => true])
            ->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_execute_creates_only_verified_unprivileged_fixture(): void
    {
        User::factory()->create(['email' => 'first@example.invalid']);
        User::factory()->create(['email' => 'protected@example.invalid']);
        $this->artisan('uat:create-user', ['--email' => 'safe@example.invalid', '--execute' => true])
            ->assertSuccessful();
        $user = User::where('email', 'safe@example.invalid')->firstOrFail();
        $this->assertTrue($user->is_test_fixture);
        $this->assertNotSame(2, $user->id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->hasAnyRole(['super_admin','admin','owner','dispatcher','finance','support']));
    }
}

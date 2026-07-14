<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CustomerProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_json_is_customer_safe_and_name_can_be_updated(): void
    {
        $user = User::factory()->create(['name' => 'Original']);

        $this->actingAs($user)->getJson('/account/api/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Original')
            ->assertJsonMissing(['password', 'remember_token']);

        $this->actingAs($user)->patchJson('/account/api/profile', ['name' => 'Changed'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Changed');

        $this->assertSame('Changed', $user->fresh()->name);
    }

    public function test_profile_rejects_invalid_name_and_guests(): void
    {
        $this->withExceptionHandling();
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patchJson('/account/api/profile', [
                'name' => '',
            ]);

        $this->assertSame(422, $response->getStatusCode());
        $payload = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('message', $payload);
        $this->assertIsArray($payload['errors'] ?? null);
        $this->assertIsArray($payload['errors']['name'] ?? null);
        $this->assertNotEmpty($payload['errors']['name']);
        $this->assertArrayNotHasKey('password', $payload);
        $this->assertArrayNotHasKey('remember_token', $payload);

        Auth::logout();
        $guest = $this->patchJson('/account/api/profile', ['name' => 'Guest Name']);
        $this->assertSame(401, $guest->getStatusCode());
        $this->assertStringContainsString('application/json', (string) $guest->headers->get('Content-Type'));
        $this->assertNull($guest->headers->get('Location'));
        $guestPayload = json_decode($guest->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('message', $guestPayload);
    }

    public function test_profile_blade_validation_redirect_is_preserved(): void
    {
        $this->withExceptionHandling();
        $user = User::factory()->create();

        $originalName = $user->name;
        $response = $this->actingAs($user)->from('/account/profile')->patch('/account/profile', ['name' => '']);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://localhost/account/profile', $response->headers->get('Location'));
        $errors = $this->app['session']->get('errors');
        $this->assertIsArray($errors);
        $this->assertStringContainsString('name', json_encode($errors, JSON_THROW_ON_ERROR));
        $this->assertSame($originalName, $user->fresh()->name);
    }
}

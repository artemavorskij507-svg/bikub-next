<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ThemePaletteCustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_customer_without_operational_role_can_use_account_palette(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/theme-palette/config?surface=account')
            ->assertOk()
            ->assertJsonPath('enabled', true)
            ->assertJsonPath('allowed', true)
            ->assertJsonPath('surface', 'account');
    }

    public function test_customer_palette_choice_persists_to_account_and_can_be_reset(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/theme-palette/save', ['surface' => 'account', 'hex' => '#22D3EE'])
            ->assertOk()
            ->assertJsonPath('hex', '#22d3ee');

        $this->assertDatabaseHas('user_theme_preferences', ['user_id' => $user->id, 'hex' => '#22d3ee']);

        $this->getJson('/theme-palette/config?surface=account')
            ->assertOk()
            ->assertJsonPath('effectiveHex', '#22d3ee');

        $this->postJson('/theme-palette/reset', ['surface' => 'account'])
            ->assertOk();

        $this->assertDatabaseMissing('user_theme_preferences', ['user_id' => $user->id]);
    }

    public function test_customer_shell_renders_visible_palette_mount(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertSee('class="customer-os-palette"', false)
            ->assertDontSee('class="customer-os-palette" aria-label="Theme palette" hidden', false);
    }
}

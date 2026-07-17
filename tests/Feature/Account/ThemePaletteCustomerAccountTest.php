<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ThemePaletteCustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_theme_palette_api_returns_a_json_unauthenticated_error(): void
    {
        $this->getJson('/theme-palette/config?surface=account')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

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

    public function test_profile_palette_loader_is_a_singleton_across_strict_mode_effect_replays(): void
    {
        $profile = file_get_contents(resource_path('js/customer-os/pages/ProfilePage.tsx'));

        $this->assertStringNotContainsString('return () => script.remove()', $profile);
    }

    public function test_customer_shell_defers_palette_config_to_the_profile_loader(): void
    {
        $shell = file_get_contents(resource_path('views/account/app.blade.php'));
        $profile = file_get_contents(resource_path('js/customer-os/pages/ProfilePage.tsx'));
        $palette = file_get_contents(public_path('js/theme-palette.js'));

        $this->assertStringNotContainsString('theme-palette.js', $shell);
        $this->assertStringContainsString('loadThemePalette', $profile);
        $this->assertStringContainsString('theme-palette.js', $profile);
        $this->assertStringContainsString("script.dataset.bkbPaletteLoader = 'account'", $profile);
        $this->assertStringContainsString("content-type') || ''", $palette);
        $this->assertStringContainsString('response.status', $palette);
    }
}

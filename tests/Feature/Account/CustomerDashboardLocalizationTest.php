<?php

namespace Tests\Feature\Account;

use Tests\TestCase;

class CustomerDashboardLocalizationTest extends TestCase
{
    public function test_dashboard_uses_dedicated_localization_without_mixed_hardcoded_copy(): void
    {
        $view = file_get_contents(resource_path('views/account/dashboard.blade.php'));
        $this->assertStringContainsString("account_dashboard_ui.", $view);
        $this->assertStringNotContainsString('No fake', $view);
        $this->assertStringNotContainsString('Здравствуйте', $view);
        $this->assertStringContainsString('bkb-order-hero', $view);
        $this->assertStringContainsString('order-hero-bg.webp', $view);
        $this->assertStringContainsString('order-hero-ring.webp', $view);
        $this->assertStringContainsString('bkb-order-hero--empty', $view);
        $this->assertStringContainsString('order-hero-groceries.webp', $view);
        $this->assertStringContainsString("str_contains((string) \$activeOrder->service_scenario_key, 'grocer')", $view);
        $this->assertStringNotContainsString('ETA', $view);
        foreach (['ru', 'nb', 'en', 'uk'] as $locale) {
            $lines = require lang_path($locale.'/account_dashboard_ui.php');
            $this->assertSame(array_keys(require lang_path('en/account_dashboard_ui.php')), array_keys($lines));
            $this->assertArrayHasKey('submitted', $lines['statuses']);
        }
    }
}

<?php

namespace Tests\Feature\Account;

use Tests\TestCase;

class CustomerProfileInformationArchitectureTest extends TestCase
{
    public function test_profile_is_a_full_account_hub_and_navigation_is_simplified(): void
    {
        $profile = file_get_contents(resource_path('views/account/profile/index.blade.php'));
        $shell = file_get_contents(resource_path('views/layouts/account-shell.blade.php'));

        $this->assertStringContainsString('bkb-profile-layout', $profile);
        $this->assertStringContainsString('bkb-profile-contact-grid', $profile);
        $this->assertStringContainsString("route('account.settings.index')", $profile);
        $this->assertStringContainsString("route('account.security.index')", $profile);
        $this->assertStringContainsString("route('account.notifications.index')", $profile);
        $this->assertSame(1, substr_count($profile, 'name="name"'));
        $this->assertStringNotContainsString('max-width:560px', $profile);

        $this->assertStringContainsString('bkb-sidebar-primary-action', $shell);
        $this->assertStringContainsString('bkb-mnav-primary', $shell);
        $this->assertStringNotContainsString('/services/delivery-bulky/request', $shell);
        $this->assertStringNotContainsString('bkb-mnav-more', $shell);
        $this->assertSame(1, substr_count($shell, "navigator.serviceWorker.register("));

        foreach (['ru', 'nb', 'en', 'uk'] as $locale) {
            $shellCopy = require lang_path($locale.'/account_shell.php');
            $utilityCopy = require lang_path($locale.'/account_utility.php');
            foreach (['account', 'billing_documents', 'new_order_short'] as $key) {
                $this->assertNotEmpty($shellCopy['nav'][$key] ?? null, $locale.' shell '.$key);
            }
            $this->assertNotEmpty($shellCopy['sections']['orders'] ?? null, $locale.' shell sections.orders');
            foreach (['manage_account', 'display_name', 'account_requests', 'email_verified'] as $key) {
                $this->assertNotEmpty($utilityCopy[$key] ?? null, $locale.' utility '.$key);
            }
        }
    }
}

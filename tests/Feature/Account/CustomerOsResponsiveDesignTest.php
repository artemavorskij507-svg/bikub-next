<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use Tests\TestCase;

final class CustomerOsResponsiveDesignTest extends TestCase
{
    public function test_customer_os_has_premium_responsive_and_accessible_foundations(): void
    {
        $css = file_get_contents(resource_path('css/customer-os.css'));

        foreach (['--cos-space-1', '--cos-text', '--cos-lime', '--cos-orange', '--cos-radius-lg', '--cos-shadow-2', '--cos-motion'] as $token) {
            $this->assertStringContainsString($token, $css);
        }
        foreach (['@media (max-width: 1100px)', '@media (max-width: 860px)', '@media (max-width: 700px)', '@media (max-width: 390px)', 'prefers-reduced-motion', 'focus-visible', 'env(safe-area-inset-bottom)', '.cos-unread-dot', '.cos-hero-meta'] as $contract) {
            $this->assertStringContainsString($contract, $css);
        }
        $this->assertStringNotContainsString('overflow-x:hidden', str_replace(' ', '', $css));
    }

    public function test_shared_product_components_cover_the_customer_design_system(): void
    {
        $source = file_get_contents(resource_path('js/customer-os/components/shared/ProductUI.tsx'));
        foreach (['CustomerPage', 'SectionHeader', 'HeroCard', 'ContentCard', 'CompactListRow', 'MetadataRow', 'StatusBadge', 'PaymentBadge', 'ActionButton', 'SegmentedControl', 'SearchField', 'ServiceCard', 'IdentityCard', 'CapabilityCard', 'SecurityFeatureCard', 'SessionCard'] as $component) {
            $this->assertStringContainsString("function {$component}", $source);
        }
        $mobile = file_get_contents(resource_path('js/customer-os/components/navigation/MobileNavigation.tsx'));
        $desktop = file_get_contents(resource_path('js/customer-os/components/navigation/DesktopSidebar.tsx'));
        $this->assertStringContainsString('aria-current', $mobile);
        $this->assertStringContainsString('aria-current', $desktop);
    }

    public function test_operational_pages_use_compact_truthful_product_patterns(): void
    {
        $orders = file_get_contents(resource_path('js/customer-os/pages/OrdersPage.tsx'));
        $detail = file_get_contents(resource_path('js/customer-os/pages/OrderDetailPage.tsx'));
        $notifications = file_get_contents(resource_path('js/customer-os/pages/NotificationsPage.tsx'));
        $settings = file_get_contents(resource_path('js/customer-os/pages/SettingsPage.tsx'));

        $this->assertStringContainsString('SegmentedControl', $orders);
        $this->assertStringContainsString('GlowField', $orders);
        $this->assertStringContainsString('type="search"', $orders);
        $this->assertStringContainsString("tracking.data?.available", $detail);
        $this->assertStringContainsString('data.proof ?', $detail);
        $this->assertStringContainsString('CompactListRow', $notifications);
        $this->assertStringContainsString('customer:notifications', $notifications);
        $this->assertStringContainsString('data.preferences', $settings);
        $this->assertStringContainsString('Notification.requestPermission()', $settings);
    }

    public function test_customer_product_wave_rejects_admin_chrome_and_raw_backend_states(): void
    {
        $css = file_get_contents(resource_path('css/customer-os.css'));
        $profile = file_get_contents(resource_path('js/customer-os/pages/ProfilePage.tsx'));
        $support = file_get_contents(resource_path('js/customer-os/pages/SupportThreadPage.tsx'));
        $rewards = file_get_contents(resource_path('js/customer-os/pages/RewardsPage.tsx'));
        $rewardsDashboard = file_get_contents(resource_path('js/customer-os/components/rewards/RewardsDashboard.tsx'));

        foreach (['.cos-step-list', '.cos-composer-actions', 'width: 224px', 'min-height: 120px'] as $contract) {
            $this->assertStringContainsString($contract, $css);
        }
        $this->assertStringContainsString('resendAfter', $profile);
        $this->assertStringContainsString('caught instanceof ApiError', $profile);
        $this->assertStringContainsString('cos-composer-actions', $support);
        $this->assertStringContainsString('data.capabilities', $rewardsDashboard);
        $this->assertStringContainsString('data.summary', $rewardsDashboard);
        $this->assertStringNotContainsString('>{data.state}<', $rewards.$rewardsDashboard);
    }

    public function test_ru_nb_en_uk_catalogs_have_exact_key_parity(): void
    {
        $catalogs = [];
        foreach (['ru', 'nb', 'en', 'uk'] as $locale) {
            $source = file_get_contents(resource_path("js/customer-os/i18n/{$locale}.ts"));
            preg_match_all('/"([^"]+)":/', $source, $matches);
            $keys = $matches[1];
            sort($keys);
            $catalogs[$locale] = $keys;
            $this->assertNotContains('settings.communication', array_diff(['settings.communication'], $keys));
        }
        $this->assertSame($catalogs['en'], $catalogs['ru']);
        $this->assertSame($catalogs['en'], $catalogs['nb']);
        $this->assertSame($catalogs['en'], $catalogs['uk']);
    }
}

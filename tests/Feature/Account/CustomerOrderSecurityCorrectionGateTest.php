<?php

namespace Tests\Feature\Account;

use Tests\TestCase;

final class CustomerOrderSecurityCorrectionGateTest extends TestCase
{
    public function test_order_detail_has_complete_compact_information_architecture(): void
    {
        $source = file_get_contents(resource_path('js/customer-os/pages/OrderDetailPage.tsx'));
        foreach (['order.summary', 'order.lifecycle', 'order.details', 'order.items', 'order.tracking', 'order.quotePayment', 'order.proofConfirmation', 'order.documents', 'order.support'] as $key) {
            $this->assertStringContainsString("t('{$key}')", $source, $key);
        }
        $this->assertStringContainsString("t('order.proofEmptyBody')", $source);
        $this->assertStringNotContainsString("body={t('order.trackingUnavailable')}", $source);
        $this->assertStringNotContainsString('icon="▤"', $source);
        $this->assertStringNotContainsString('icon="?"', $source);
    }

    public function test_security_center_has_six_stateful_sections_and_svg_icons(): void
    {
        $source = file_get_contents(resource_path('js/customer-os/pages/SecurityPage.tsx'));
        foreach (['security.verificationTitle', 'security.passwordTitle', 'security.twoFactorTitle', 'security.passkeysTitle', 'security.sessionsTitle', 'security.historyTitle'] as $key) {
            $this->assertStringContainsString("t('{$key}')", $source, $key);
        }
        $this->assertStringContainsString('cos-security-feedback', $source);
        $this->assertStringContainsString('<Icon name=', $source);
        $icons = file_get_contents(resource_path('js/customer-os/components/shared/Icon.tsx'));
        $this->assertStringContainsString('<svg', $icons);
        $this->assertStringContainsString('viewBox="0 0 24 24"', $icons);
    }

    public function test_correction_copy_is_localized_in_every_customer_catalog(): void
    {
        $keys = ['order.summary', 'order.proofEmptyBody', 'security.verificationTitle', 'security.passkeysHelp', 'security.historyHelp'];
        foreach (['ru', 'nb', 'en', 'uk'] as $locale) {
            $source = file_get_contents(resource_path("js/customer-os/i18n/{$locale}.ts"));
            foreach ($keys as $key) {
                $this->assertStringContainsString('"'.$key.'":', $source, "{$locale}:{$key}");
            }
        }
    }
}

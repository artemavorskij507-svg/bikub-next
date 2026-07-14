<?php

namespace Tests\Feature\Account;

use Tests\TestCase;

final class CustomerSupportSurfaceTest extends TestCase
{
    public function test_customer_support_surfaces_use_account_shell_and_localized_copy(): void
    {
        foreach (['index', 'create', 'show'] as $surface) {
            $view = file_get_contents(resource_path("views/support/{$surface}.blade.php"));
            self::assertStringContainsString('layouts.account-shell', $view);
            self::assertStringContainsString("__('account_ui.support.", $view);
        }

        $create = file_get_contents(resource_path('views/support/create.blade.php'));
        self::assertStringContainsString('name="order_id"', $create);
        self::assertStringContainsString('$orders', $create);
    }

    public function test_support_surfaces_refresh_conversations_and_offer_explicit_sound_controls(): void
    {
        $thread = file_get_contents(resource_path('js/customer-os/pages/SupportThreadPage.tsx'));
        self::assertStringContainsString('SUPPORT_POLL_MS', $thread);
        self::assertStringContainsString('document.visibilityState', $thread);
        self::assertStringContainsString('playReceive', $thread);
        self::assertStringContainsString('playSend', $thread);

        $admin = file_get_contents(resource_path('views/filament/pages/support-center.blade.php'));
        self::assertStringContainsString('wire:poll.5s', $admin);
        self::assertStringContainsString('support-sound-toggle', $admin);
        self::assertStringNotContainsString('location.reload()', $admin);

        $page = file_get_contents(app_path('Filament/Pages/SupportCenter.php'));
        self::assertStringContainsString("dispatch('support-message-sent')", $page);
    }

    public function test_support_controller_only_offers_owned_orders_and_keeps_privacy_guards(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/AccountSupportController.php'));

        self::assertStringContainsString("->where('customer_id', \$request->user()->id)", $controller);
        self::assertStringContainsString("->where('visibility', 'customer_visible')", $controller);
        self::assertStringContainsString("'orders' => \$orders", $controller);
        self::assertStringContainsString("422", $controller);
        self::assertStringContainsString("404", $controller);
        self::assertStringContainsString("wantsJson()", $controller);
        self::assertStringContainsString("response()->json", $controller);
        self::assertStringContainsString("'canReply'", $controller);
        self::assertStringContainsString("'href' => route('account.app'", $controller);
    }
}

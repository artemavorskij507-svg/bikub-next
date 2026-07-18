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
        // Realtime (Reverb) is now the authoritative delivery path; polling is a
        // guarded, secondary fallback only. The legacy 3-second primary poll and
        // the per-ticket "Enable sound" control were intentionally removed.
        $thread = file_get_contents(resource_path('js/customer-os/pages/SupportThreadPage.tsx'));
        self::assertStringContainsString('SupportReplyCreated.v1', $thread);
        self::assertStringContainsString('FALLBACK_POLL_MS', $thread);
        self::assertStringContainsString('useNotificationSound', $thread);
        self::assertStringContainsString('cos-live-', $thread);
        self::assertStringNotContainsString('SUPPORT_POLL_MS', $thread);
        self::assertStringNotContainsString('supportSound', $thread);

        // Shared, global notification layer exists and is wired to the support event.
        $providerPath = resource_path('js/customer-os/app/NotificationProvider.tsx');
        $toastPath = resource_path('js/customer-os/components/feedback/ToastHost.tsx');
        $soundPath = resource_path('js/customer-os/utilities/notificationSound.ts');
        self::assertFileExists($providerPath);
        self::assertFileExists($toastPath);
        self::assertFileExists($soundPath);

        $provider = file_get_contents($providerPath);
        self::assertStringContainsString("const SUPPORT_REPLY_EVENT = '.SupportReplyCreated.v1';", $provider);
        self::assertStringContainsString('const soundRef = useRef(sound);', $provider);
        self::assertStringContainsString('soundRef.current = sound;', $provider);
        self::assertStringContainsString('soundRef.current.play();', $provider);
        self::assertStringContainsString('    [refetchUnread],', $provider);
        self::assertStringContainsString('}, [viewer.id, pushToast]);', $provider);
        self::assertStringContainsString('echo.leave(`user.${viewer.id}`);', $provider);
        self::assertStringContainsString('customer:notifications', $provider);

        $toast = file_get_contents($toastPath);
        self::assertStringContainsString('cos-toast', $toast);
        self::assertStringContainsString('dismissToast(toast.id);', $toast);

        $toastCss = file_get_contents(resource_path('css/customer-os.css'));
        self::assertStringContainsString('@media(min-width:901px){.cos-toast-host{position:fixed;top:1.25rem;right:1.25rem;z-index:200;', $toastCss);
        self::assertStringContainsString('@media(max-width:900px){.cos-toast-host{position:fixed;top:0;left:0;right:0;z-index:200;', $toastCss);

        $sound = file_get_contents($soundPath);
        self::assertStringContainsString('useNotificationSound', $sound);
        self::assertStringContainsString('AudioContext', $sound);

        // Settings exposes the global sound preference and a test-sound control.
        $settings = file_get_contents(resource_path('js/customer-os/pages/SettingsPage.tsx'));
        self::assertStringContainsString('settings.capability.sound', $settings);
        self::assertStringContainsString('settings.soundTest', $settings);
        self::assertStringNotContainsString('sound.disable()', $settings);
        self::assertStringNotContainsString('sound.enable()', $settings);

        // Admin support center keeps its own 5-second polling and never force-reloads.
        $admin = file_get_contents(resource_path('views/filament/pages/support-center.blade.php'));
        self::assertStringContainsString('wire:poll.5s', $admin);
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

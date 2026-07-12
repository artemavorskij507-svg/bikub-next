<?php

namespace Tests\Feature\Account;

use Tests\TestCase;

final class CustomerAccountShellContractTest extends TestCase
{
    public function test_it_exposes_an_accessible_customer_navigation_contract(): void
    {
        $view = file_get_contents(resource_path('views/layouts/account-shell.blade.php'));

        self::assertStringContainsString('bkb-skip-link', $view);
        self::assertStringContainsString('id="account-main"', $view);
        self::assertStringContainsString("__('account_shell.sidebar_nav')", $view);
        self::assertStringContainsString("route('account.notifications.index')", $view);
    }
}

<?php

namespace Tests\Feature\Account;

use Tests\TestCase;

class CustomerOrdersPrivacyTest extends TestCase
{
    public function test_foreign_order_endpoints_use_privacy_preserving_not_found_response(): void
    {
        $source = file_get_contents(app_path('Http/Controllers/AccountOrderController.php'));

        $this->assertSame(2, substr_count(
            $source,
            'abort_unless($ownership->canViewOrder($request->user(), $order), 404);'
        ));
        $this->assertStringNotContainsString(
            'abort_unless($ownership->canViewOrder($request->user(), $order), 403);',
            $source
        );
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use Tests\TestCase;

final class CustomerOrderTruthContractTest extends TestCase
{
    public function test_customer_order_api_uses_one_safe_projection_over_order_truth(): void
    {
        $projection = file_get_contents(app_path('Support/Orders/CustomerOrderTruth.php'));
        $controller = file_get_contents(app_path('Http/Controllers/CustomerOsController.php'));

        $this->assertStringContainsString('OrderTruth::for($order)', $projection);
        $this->assertStringContainsString("'version' =>", $projection);
        $this->assertStringContainsString("'timeline' =>", $projection);
        $this->assertStringContainsString("'financials' =>", $projection);
        $this->assertStringContainsString("'proof' =>", $projection);
        $this->assertStringContainsString("'documents' =>", $projection);
        $this->assertStringContainsString("'supportTickets' =>", $projection);
        $this->assertStringNotContainsString('assigned_user_id', $projection);
        $this->assertStringContainsString('CustomerOrderTruth::for($order, $request->user()->id)->toArray()', $controller);
    }

    public function test_order_workspace_has_owned_realtime_polling_offline_and_proof_mutation_contracts(): void
    {
        $page = file_get_contents(resource_path('js/customer-os/pages/OrderDetailPage.tsx'));
        $dashboard = file_get_contents(resource_path('js/customer-os/pages/DashboardPage.tsx'));
        $ordersApi = file_get_contents(resource_path('js/customer-os/api/orders.ts'));
        $realtime = file_get_contents(resource_path('js/customer-os/hooks/useOwnedOrderUpdates.ts'));
        $serviceWorker = file_get_contents(public_path('customer-sw.js'));

        $this->assertStringContainsString('useOwnedOrderUpdates', $page);
        $this->assertStringContainsString('useOwnedOrderUpdates(orderId', $page);
        $this->assertStringContainsString('useOwnedOrderUpdates(orderIds', $dashboard);
        $this->assertStringContainsString('acceptProof', $page);
        $this->assertStringContainsString('disputeProof', $page);
        $this->assertStringContainsString('navigator.onLine', $page);
        $this->assertStringContainsString('OrderStatusChanged.v1', $realtime);
        $this->assertStringContainsString('POLL_INTERVAL_MS', $realtime);
        $this->assertStringContainsString('lastVersion', $realtime);
        $this->assertStringContainsString("'/account/api/orders/'", $ordersApi);
        $this->assertStringContainsString('network-only', $serviceWorker);
        $this->assertStringNotContainsString('caches.open', $serviceWorker);
    }
}

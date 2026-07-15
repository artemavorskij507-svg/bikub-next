<?php

namespace App\Filament\Pages;

use App\Models\Order;

/**
 * Legacy standalone tracking page. Superseded by the Order Operations
 * Workspace's own "Route & Tracking" tab (real GPS ping history, pickup/
 * dropoff addresses, staleness state) - kept only so old bookmarks/links to
 * /admin/order-tracking/{order} still land somewhere useful instead of a
 * second, now-drifted tracking read model living alongside the real one.
 */
class OrderTracking extends AdminOsModulePage
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Dispatch';

    protected static ?string $slug = 'order-tracking/{order}';

    public function getModuleKey(): string
    {
        return 'dispatch';
    }

    public function mount(Order $order): void
    {
        $this->redirect(OrderOperationsWorkspace::getUrl(['order' => $order, 'tab' => 'tracking']));
    }
}

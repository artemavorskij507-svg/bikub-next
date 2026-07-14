<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Support\Orders\OrderTruth;
use Illuminate\Contracts\Support\Htmlable;

class OrderBoard extends AdminOsModulePage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-view-columns';
    protected static ?string $navigationLabel = 'Order Board';
    protected static string|\UnitEnum|null $navigationGroup = 'Dispatch';
    protected static ?int $navigationSort = 22;
    protected static ?string $slug = 'order-board';
    protected string $view = 'filament.pages.order-board';
    public function getModuleKey(): string { return 'dispatch'; }
    public function getHeading(): string|Htmlable { return ''; }
    public function getViewData(): array
    {
        $orders = Order::with(['scenario', 'customer', 'dispatchAssignments.assignedUser', 'supportTickets', 'workerLocationPings', 'priceQuotes'])->latest('updated_at')->get();

        $columns = collect(OrderTruth::boardColumns())
            ->mapWithKeys(fn (string $column) => [
                $column => $orders->filter(fn (Order $order) => OrderTruth::for($order)->matchesBoardColumn($column)),
            ])
            ->all();

        return ['columns' => $columns, 'total' => $orders->count()];
    }
}

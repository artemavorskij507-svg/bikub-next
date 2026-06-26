<?php

namespace App\Http\Controllers\Public;

use App\Models\Order;
use Illuminate\View\View;

class OrderStatusController
{
    public function show(string $orderNumber): View
    {
        $order = Order::with(['scenario', 'items', 'paymentRecords', 'dispatchAssignments', 'dispatchEvents', 'completionProofs'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return view('public.orders.status', compact('order'));
    }
}

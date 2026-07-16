<?php

namespace App\Notifications\Workers;

use App\Models\Order;

class NewDispatchAssignment extends WorkerDatabaseNotification
{
    public function __construct(public Order $order) {}

    protected function eventType(): string
    {
        return 'new_assignment';
    }

    protected function orderNumber(): string
    {
        return $this->order->order_number;
    }

    protected function actionUrl(): string
    {
        return '/worker/orders/'.$this->order->id;
    }

    protected function extra(): array
    {
        return ['order_id' => $this->order->id];
    }
}

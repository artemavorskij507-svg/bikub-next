<?php

namespace App\Notifications\Orders;

final class OrderLifecycleNotification extends OrderDatabaseNotification
{
    public function __construct(\App\Models\Order $order, private readonly string $event)
    {
        parent::__construct($order);
    }

    protected function eventType(): string
    {
        return $this->event;
    }
}

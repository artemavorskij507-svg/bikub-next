<?php

namespace App\Notifications\Orders;

class OrderSubmitted extends OrderDatabaseNotification
{
    protected function eventType(): string { return 'order_submitted'; }
    protected function title(): string { return 'Order submitted'; }
}

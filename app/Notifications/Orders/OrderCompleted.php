<?php

namespace App\Notifications\Orders;

class OrderCompleted extends OrderDatabaseNotification
{
    protected function eventType(): string { return 'order_completed'; }
    protected function title(): string { return 'Your order is complete'; }
}

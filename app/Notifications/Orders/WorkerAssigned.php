<?php

namespace App\Notifications\Orders;

class WorkerAssigned extends OrderDatabaseNotification
{
    protected function eventType(): string { return 'worker_assigned'; }
    protected function title(): string { return 'A worker was assigned to your order'; }
}

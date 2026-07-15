<?php

namespace App\Notifications\Orders;

use App\Models\Order;

class QuoteInformationRequested extends OrderDatabaseNotification
{
    public function __construct(Order $order, private readonly string $question)
    {
        parent::__construct($order);
    }

    protected function eventType(): string { return 'quote_information_requested'; }

    protected function extra(): array
    {
        return [
            'question' => $this->question,
        ];
    }
}

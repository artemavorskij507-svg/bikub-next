<?php

namespace App\Notifications\Orders;

class QuoteReady extends OrderDatabaseNotification
{
    protected function eventType(): string { return 'quote_ready'; }
    protected function title(): string { return 'Your quote is ready'; }

    protected function extra(): array
    {
        $quote = $this->order->latestPriceQuote();

        return [
            'quote_number' => $quote?->quote_number,
            'quote_status' => $quote?->status,
            'quote_total' => $quote?->total,
            'quote_currency' => $quote?->currency,
        ];
    }
}

<?php

namespace App\Notifications\Workers;

use App\Models\SupportTicket;

class SupportReplyReceived extends WorkerDatabaseNotification
{
    public function __construct(public SupportTicket $ticket) {}

    protected function eventType(): string
    {
        return 'support_reply';
    }

    protected function orderNumber(): string
    {
        return $this->ticket->order?->order_number ?? $this->ticket->ticket_number;
    }

    protected function actionUrl(): string
    {
        return '/worker/support/'.$this->ticket->id;
    }

    protected function extra(): array
    {
        return ['ticket_id' => $this->ticket->id, 'ticket_number' => $this->ticket->ticket_number];
    }
}

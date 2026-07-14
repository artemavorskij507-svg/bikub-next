<?php

namespace App\Notifications\Orders;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Base for order-lifecycle notifications. Mirrors the existing
 * App\Notifications\Support\SupportDatabaseNotification conventions:
 * database channel only (no new infrastructure), Queueable, and a flat
 * toArray() payload consumed by the in-app notification centre.
 */
abstract class OrderDatabaseNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    abstract protected function eventType(): string;

    abstract protected function title(): string;

    /**
     * @return array<string, mixed>
     */
    protected function extra(): array
    {
        return [];
    }

    public function toArray(object $notifiable): array
    {
        return array_merge([
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'status' => $this->order->status->value,
            'payment_status' => $this->order->payment_status->value,
            'action_url' => '/account/orders/'.$this->order->id,
            'event_type' => $this->eventType(),
            'title' => $this->title(),
            'created_at' => now()->toIso8601String(),
        ], $this->extra());
    }
}

<?php

namespace App\Events\Orders;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Versioned, minimal realtime notification that an order changed operational
 * status. Sourced from the same choke points that already append to the
 * `order_events` audit table — this is transport, not a new event store.
 *
 * The payload is deliberately small and contains no sensitive data beyond what
 * a subscriber authorized on the private `order.{id}` channel may already see.
 */
class OrderStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /** Broadcasts must use the already supervised production queue. */
    public string $queue = 'notifications';

    public const VERSION = 'OrderStatusChanged.v1';

    public function __construct(
        public readonly int $orderId,
        public readonly string $from,
        public readonly string $to,
        public readonly string $occurredAt,
    ) {}

    public static function fromOrder(Order $order, string $from, string $to): self
    {
        return new self(
            orderId: $order->id,
            from: $from,
            to: $to,
            occurredAt: now()->toIso8601String(),
        );
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('order.'.$this->orderId)];
    }

    public function broadcastAs(): string
    {
        return self::VERSION;
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'event' => self::VERSION,
            'order_id' => $this->orderId,
            'from' => $this->from,
            'to' => $this->to,
            'occurred_at' => $this->occurredAt,
        ];
    }
}

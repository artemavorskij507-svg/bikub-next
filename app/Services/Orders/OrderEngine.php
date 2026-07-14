<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\Orders\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\ServiceScenario;
use App\Notifications\Orders\OrderSubmitted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderEngine
{
    public function __construct(private readonly OrderNumberGenerator $numbers) {}

    public function createDraftFromScenario(ServiceScenario $scenario, array $payload): Order
    {
        if (! $scenario->isActive()) {
            throw ValidationException::withMessages(['scenario' => 'This service is not accepting requests.']);
        }

        return DB::transaction(function () use ($scenario, $payload): Order {
            $order = Order::create([
                ...$payload,
                'order_number' => $this->numbers->generate(),
                'service_scenario_id' => $scenario->id,
                'service_scenario_key' => $scenario->scenario_key,
                'status' => OrderStatus::Draft,
                'payment_status' => PaymentStatus::NotRequired,
                'currency' => $scenario->currency ?: 'NOK',
            ]);
            $this->recordEvent($order, 'order.created');
            return $order;
        });
    }

    public function submit(Order $order): Order
    {
        $submitted = $this->transition($order, OrderStatus::Submitted, 'order.submitted', ['submitted_at' => now()]);
        $submitted->customer?->notify(new OrderSubmitted($submitted));

        return $submitted;
    }
    public function cancel(Order $order, ?string $reason): Order
    {
        return DB::transaction(function () use ($order, $reason): Order {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === OrderStatus::Completed) {
                throw ValidationException::withMessages(['status' => 'order_already_completed']);
            }
            if ($lockedOrder->status === OrderStatus::Cancelled) {
                return $lockedOrder->refresh();
            }
            if (! $lockedOrder->canTransitionTo(OrderStatus::Cancelled)) {
                throw ValidationException::withMessages(['status' => 'order_not_cancellable']);
            }

            $from = $lockedOrder->status->value;
            $lockedOrder->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
            app(\App\Services\Rewards\RewardReferralBenefitService::class)->releaseForOrder($lockedOrder);
            app(\App\Services\Rewards\RewardPointRedemptionService::class)->releaseOrReverseForOrder($lockedOrder);
            $this->recordEvent($lockedOrder, 'order.cancelled', [], $from, OrderStatus::Cancelled->value, $reason);

            return $lockedOrder->refresh();
        });
    }

    public function transitionTo(Order $order, OrderStatus $next, string $event, array $attributes = [], ?string $note = null): Order
    {
        return $this->transition($order, $next, $event, $attributes, $note);
    }

    public function recordEvent(Order $order, string $eventType, array $payload = [], ?string $from = null, ?string $to = null, ?string $note = null): OrderEvent
    {
        $event = $order->events()->create(['event_type' => $eventType, 'from_status' => $from, 'to_status' => $to, 'payload' => $payload ?: null, 'note' => $note, 'actor_type' => auth()->check() ? get_class(auth()->user()) : null, 'actor_id' => auth()->id()]);

        // Single realtime choke point: any recorded operational-status change
        // (submit/accept/start/cancel all route here via transition()/cancel())
        // fans out a small, versioned broadcast. Non-status audit rows (from/to
        // null, or unchanged) do not broadcast.
        if ($from !== null && $to !== null && $from !== $to) {
            event(OrderStatusChanged::fromOrder($order, $from, $to));
        }

        return $event;
    }

    private function transition(Order $order, OrderStatus $next, string $event, array $attributes = [], ?string $note = null): Order
    {
        if (! $order->canTransitionTo($next)) throw ValidationException::withMessages(['status' => "Order cannot transition from {$order->status->value} to {$next->value}."]);
        return DB::transaction(function () use ($order, $next, $event, $attributes, $note): Order {
            $from = $order->status->value;
            $order->update([...$attributes, 'status' => $next]);
            $this->recordEvent($order, $event, [], $from, $next->value, $note);
            return $order->refresh();
        });
    }
}

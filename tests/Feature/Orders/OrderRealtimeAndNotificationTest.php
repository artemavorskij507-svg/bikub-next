<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\Orders\OrderStatusChanged;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Notifications\Orders\OrderLifecycleNotification;
use App\Services\Orders\OrderEngine;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderRealtimeAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function draftOrder(?User $customer = null): Order
    {
        $scenario = ServiceScenario::create([
            'scenario_key' => 'delivery.parcel.rt',
            'slug' => 'delivery-parcel-rt',
            'title' => 'Realtime Test',
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);

        return Order::create([
            'order_number' => 'ORD-RT-'.uniqid(),
            'customer_id' => $customer?->id,
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => 'delivery.parcel',
            'customer_name' => 'RT Guest',
            'customer_email' => 'rt@example.test',
            'status' => OrderStatus::Draft,
            'payment_status' => PaymentStatus::Pending,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ])->refresh();
    }

    public function test_status_transition_fires_versioned_broadcast_event(): void
    {
        Event::fake([OrderStatusChanged::class]);
        $order = $this->draftOrder();

        app(OrderEngine::class)->submit($order);

        Event::assertDispatched(OrderStatusChanged::class, function (OrderStatusChanged $event) use ($order) {
            $payload = $event->broadcastWith();

            return $event->orderId === $order->id
                && $event->from === 'draft'
                && $event->to === 'submitted'
                && $event->broadcastAs() === 'OrderStatusChanged.v1'
                && $payload['event'] === 'OrderStatusChanged.v1'
                && $payload['from'] === 'draft'
                && $payload['to'] === 'submitted'
                && $event->broadcastOn()[0] instanceof PrivateChannel
                && $event->broadcastOn()[0]->name === 'private-order.'.$order->id;
        });
    }

    public function test_non_status_audit_rows_do_not_broadcast(): void
    {
        Event::fake([OrderStatusChanged::class]);
        $order = $this->draftOrder();

        // A plain audit event with no from/to must not broadcast a status change.
        app(OrderEngine::class)->recordEvent($order, 'order.note_added');

        Event::assertNotDispatched(OrderStatusChanged::class);
    }

    public function test_order_submitted_notification_sent_to_customer(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $order = $this->draftOrder($customer);

        app(OrderEngine::class)->submit($order);

        Notification::assertSentTo($customer, OrderLifecycleNotification::class, function (OrderLifecycleNotification $n) use ($order) {
            $data = $n->toArray($order->customer);

            return $data['order_id'] === $order->id
                && $data['eventType'] === 'order_submitted'
                && $data['status'] === 'submitted';
        });
    }

    public function test_guest_order_without_customer_sends_no_notification(): void
    {
        Notification::fake();
        $order = $this->draftOrder(null);

        app(OrderEngine::class)->submit($order);

        Notification::assertNothingSent();
    }
}

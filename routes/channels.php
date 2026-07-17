<?php

use App\Models\{Order, User};
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Private per-order channel. Authorization reuses the existing order
| relationships and the OrderPolicy — no new authorization logic is invented:
|   - the owning customer (orders.customer_id),
|   - a worker with an active dispatch assignment on the order,
|   - any admin/operator the OrderPolicy already grants order visibility.
|
| Subscribers only ever receive the small, versioned payloads defined on the
| broadcast events (e.g. OrderStatusChanged.v1). No GPS/location data is
| broadcast here.
|
*/

Broadcast::channel('order.{orderId}', function (User $user, int $orderId) {
    $order = Order::find($orderId);

    if (! $order) {
        return false;
    }

    if ($order->customer_id !== null && (int) $order->customer_id === (int) $user->id) {
        return true;
    }

    $isAssignedWorker = $order->dispatchAssignments()
        ->active()
        ->where('assigned_user_id', $user->id)
        ->exists();

    if ($isAssignedWorker) {
        return true;
    }

    return $user->can('view', $order);
});

/*
|--------------------------------------------------------------------------
| Private per-customer channel.
|--------------------------------------------------------------------------
|
| Used by the Customer OS realtime layer (support reply notifications, etc.).
| A user may only subscribe to their own private channel. This prevents one
| customer from receiving another customer's support replies or notifications.
|
*/

Broadcast::channel('private-user.{userId}', function (User $user, int $userId) {
    return (int) $user->id === $userId;
});

<?php

namespace App\Notifications;

/**
 * Optional contract for notification classes that can describe themselves to
 * the notification delivery log (Stage I): a human event key, the order this
 * notification belongs to (if any), an action URL, and enough payload to
 * preview/resend later. Classes that don't implement this fall back to
 * generic class-name-only logging in LogNotificationDelivery.
 */
interface ProvidesDeliveryLogContext
{
    /**
     * @return array{event_key: string, order_id: ?int, action_url: ?string, payload: array}
     */
    public function deliveryLogContext(): array;
}

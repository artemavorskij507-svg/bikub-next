<?php

namespace App\Listeners;

use App\Models\NotificationDeliveryLog;
use App\Notifications\ProvidesDeliveryLogContext;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Notifications\Events\NotificationSent;

/**
 * Populates the notification delivery log (Stage I) from Laravel's own
 * notification lifecycle events - this does not duplicate or replace any
 * existing notification class, it only observes what they already do.
 * $notification->id is a UUID Laravel assigns once per send() call and keeps
 * stable across queue retries, so it is used to correlate the "sending" and
 * "sent" events (and repeated retries) for the same channel back to one row.
 */
class LogNotificationDelivery
{
    public function sending(NotificationSending $event): void
    {
        $uuid = $event->notification->id ?? null;
        if (! $uuid) {
            return;
        }

        $existing = NotificationDeliveryLog::where('notification_uuid', $uuid)
            ->where('channel', $event->channel)
            ->first();

        if ($existing) {
            $existing->update(['status' => 'queued', 'retry_count' => $existing->retry_count + 1]);

            return;
        }

        $context = $this->context($event->notification);
        $recipient = $event->notifiable;

        NotificationDeliveryLog::create([
            'notification_uuid' => $uuid,
            'channel' => $event->channel,
            'notification_class' => get_class($event->notification),
            'event_key' => $context['event_key'],
            'recipient_type' => is_object($recipient) ? get_class($recipient) : null,
            'recipient_id' => is_object($recipient) && isset($recipient->id) ? $recipient->id : null,
            'order_id' => $context['order_id'],
            'action_url' => $context['action_url'],
            'status' => 'queued',
            'idempotency_key' => $event->notification->idempotencyKey ?? null,
            'payload' => $context['payload'],
        ]);
    }

    public function sent(NotificationSent $event): void
    {
        $uuid = $event->notification->id ?? null;
        if (! $uuid) {
            return;
        }

        NotificationDeliveryLog::where('notification_uuid', $uuid)
            ->where('channel', $event->channel)
            ->update(['status' => $event->channel === 'database' ? 'delivered' : 'sent']);
    }

    /**
     * @return array{event_key: ?string, order_id: ?int, action_url: ?string, payload: array}
     */
    private function context(object $notification): array
    {
        if ($notification instanceof ProvidesDeliveryLogContext) {
            $data = $notification->deliveryLogContext();

            return [
                'event_key' => $data['event_key'] ?? null,
                'order_id' => $data['order_id'] ?? null,
                'action_url' => $data['action_url'] ?? null,
                'payload' => $data['payload'] ?? [],
            ];
        }

        return ['event_key' => class_basename($notification), 'order_id' => null, 'action_url' => null, 'payload' => []];
    }
}

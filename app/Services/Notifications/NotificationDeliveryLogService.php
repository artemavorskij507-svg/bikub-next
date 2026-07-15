<?php

namespace App\Services\Notifications;

use App\Models\NotificationDeliveryLog;
use App\Models\User;
use App\Notifications\CustomerTransactionalNotification;
use App\Services\Messaging\CustomerTransactionalMessaging;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NotificationDeliveryLogService
{
    private const RESEND_COOLDOWN_MINUTES = 5;

    public function markReviewed(NotificationDeliveryLog $log, User $actor): NotificationDeliveryLog
    {
        $log->update(['reviewed_at' => now(), 'reviewed_by_id' => $actor->id]);

        activity()->causedBy($actor)->performedOn($log)
            ->event('notification_delivery_log.reviewed')
            ->log('Notification delivery log entry marked reviewed');

        return $log->refresh();
    }

    /**
     * Only CustomerTransactionalNotification entries can be safely
     * reconstructed and resent today - their full event/context/essential/
     * smsEligible payload is stored at send time. Other notification classes
     * (order/support database notifications, web push) are read-only here;
     * resending them would require guessing constructor state this service
     * does not have, so it fails closed with a clear reason instead of
     * fabricating a resend.
     */
    public function resend(NotificationDeliveryLog $log, User $actor): void
    {
        if ($log->notification_class !== CustomerTransactionalNotification::class) {
            throw ValidationException::withMessages(['resend' => 'Resend is not supported for this notification type.']);
        }

        $lastAttempt = $log->last_resent_at ?? $log->created_at;
        if ($lastAttempt && $lastAttempt->gt(now()->subMinutes(self::RESEND_COOLDOWN_MINUTES))) {
            throw ValidationException::withMessages(['resend' => 'This notification was already (re)sent recently. Please wait before resending again.']);
        }

        if ($log->recipient_type !== User::class || ! $log->recipient_id) {
            throw ValidationException::withMessages(['resend' => 'No recipient user is recorded for this notification.']);
        }

        $recipient = User::find($log->recipient_id);
        if (! $recipient) {
            throw ValidationException::withMessages(['resend' => 'The original recipient account no longer exists.']);
        }

        $payload = $log->payload ?? [];
        $event = $payload['event'] ?? $log->event_key;
        if (! $event) {
            throw ValidationException::withMessages(['resend' => 'No original event is recorded for this notification.']);
        }

        app(CustomerTransactionalMessaging::class)->dispatch(
            $recipient,
            $event,
            $payload['context'] ?? [],
            (bool) ($payload['essential'] ?? false),
            (bool) ($payload['sms_eligible'] ?? false),
            'admin-resend:'.$log->id.':'.Str::uuid(),
        );

        $log->update(['last_resent_at' => now(), 'resent_count' => $log->resent_count + 1]);

        activity()->causedBy($actor)->performedOn($log)
            ->withProperties(['recipient_id' => $recipient->id, 'event' => $event])
            ->event('notification_delivery_log.resent')
            ->log('Notification manually resent by admin');
    }
}

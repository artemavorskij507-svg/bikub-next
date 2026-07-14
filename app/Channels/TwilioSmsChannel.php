<?php

namespace App\Channels;

use App\Services\Messaging\SmsService;
use Illuminate\Notifications\Notification;

final class TwilioSmsChannel
{
    public function __construct(private readonly SmsService $sms) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $to = $notifiable->routeNotificationFor('sms') ?: $notifiable->phone;
        if (! filled($to)) {
            return;
        }
        $this->sms->send($to, $notification->toTwilioSms($notifiable), [
            'event' => $notification->event,
            'idempotency_key' => $notification->idempotencyKey,
        ]);
    }
}

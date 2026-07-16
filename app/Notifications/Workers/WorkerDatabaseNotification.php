<?php

namespace App\Notifications\Workers;

use App\Notifications\ProvidesDeliveryLogContext;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Worker-facing database notifications (Stage M). Deliberately mirrors the
 * existing App\Notifications\Orders\OrderDatabaseNotification /
 * App\Notifications\Support\SupportDatabaseNotification convention (same
 * shape of toArray(), same multi-locale COPY pattern) rather than inventing a
 * different one - this is a third recipient axis (worker) of the same
 * notification system, not a new one.
 */
abstract class WorkerDatabaseNotification extends Notification implements ProvidesDeliveryLogContext
{
    use Queueable;

    private const COPY = [
        'en' => [
            'new_assignment' => ['New job assigned', 'You have been assigned order :order.'],
            'support_reply' => ['Support replied', 'Support replied on your ticket about order :order.'],
        ],
        'nb' => [
            'new_assignment' => ['Ny jobb tildelt', 'Du har blitt tildelt bestilling :order.'],
            'support_reply' => ['Kundestøtte svarte', 'Kundestøtte svarte på saken din om bestilling :order.'],
        ],
        'ru' => [
            'new_assignment' => ['Новое задание назначено', 'Вам назначен заказ :order.'],
            'support_reply' => ['Ответ поддержки', 'Поддержка ответила по вашему обращению по заказу :order.'],
        ],
        'uk' => [
            'new_assignment' => ['Нове завдання призначено', 'Вам призначено замовлення :order.'],
            'support_reply' => ['Відповідь підтримки', 'Підтримка відповіла на ваше звернення щодо замовлення :order.'],
        ],
    ];

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    abstract protected function eventType(): string;

    abstract protected function orderNumber(): string;

    abstract protected function actionUrl(): string;

    protected function extra(): array
    {
        return [];
    }

    public function toArray(object $notifiable): array
    {
        $eventType = $this->eventType();
        $locale = strtolower((string) ($notifiable->preferred_locale ?? 'en'));
        $locale = array_key_exists($locale, self::COPY) ? $locale : 'en';
        [$title, $body] = self::COPY[$locale][$eventType] ?? self::COPY['en'][$eventType] ?? ['Update', 'Order :order has an update.'];
        $replace = [':order' => $this->orderNumber()];

        return array_merge([
            'eventType' => $eventType,
            'event_type' => $eventType,
            'category' => 'worker',
            'title' => strtr($title, $replace),
            'body' => strtr($body, $replace),
            'href' => $this->actionUrl(),
            'action_url' => $this->actionUrl(),
            'createdAt' => now()->toIso8601String(),
            'created_at' => now()->toIso8601String(),
            'readAt' => null,
        ], $this->extra());
    }

    public function deliveryLogContext(): array
    {
        return [
            'event_key' => $this->eventType(),
            'order_id' => null,
            'action_url' => $this->actionUrl(),
            'payload' => ['order_number' => $this->orderNumber(), 'event_type' => $this->eventType()],
        ];
    }
}

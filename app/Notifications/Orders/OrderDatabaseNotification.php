<?php

namespace App\Notifications\Orders;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

abstract class OrderDatabaseNotification extends Notification implements \App\Notifications\ProvidesDeliveryLogContext
{
    use Queueable;

    private const COPY = [
        'en' => [
            'order_submitted' => ['Order submitted', 'We received order :order and will keep you updated.'],
            'order_accepted' => ['Order accepted', 'Order :order has been accepted.'],
            'worker_assigned' => ['Worker assigned', 'A worker has been assigned to order :order.'],
            'order_in_progress' => ['Order in progress', 'Work has started on order :order.'],
            'quote_ready' => ['Quote ready', 'A quote is ready for order :order.'],
            'quote_information_requested' => ['We need more information', 'We need a bit more information to finish pricing order :order.'],
            'order_completed' => ['Order completed', 'Order :order has been completed.'],
            'order_cancelled' => ['Order cancelled', 'Order :order has been cancelled.'],
        ],
        'nb' => [
            'order_submitted' => ['Bestilling sendt inn', 'Vi har mottatt bestilling :order og holder deg oppdatert.'],
            'order_accepted' => ['Bestilling godtatt', 'Bestilling :order er godtatt.'],
            'worker_assigned' => ['Medarbeider tildelt', 'En medarbeider er tildelt bestilling :order.'],
            'order_in_progress' => ['Bestilling pågår', 'Arbeidet med bestilling :order har startet.'],
            'quote_ready' => ['Tilbudet er klart', 'Et tilbud er klart for bestilling :order.'],
            'quote_information_requested' => ['Vi trenger mer informasjon', 'Vi trenger litt mer informasjon for å fullføre prisen på bestilling :order.'],
            'order_completed' => ['Bestilling fullført', 'Bestilling :order er fullført.'],
            'order_cancelled' => ['Bestilling kansellert', 'Bestilling :order er kansellert.'],
        ],
        'ru' => [
            'order_submitted' => ['Заказ отправлен', 'Мы получили заказ :order и будем сообщать об изменениях.'],
            'order_accepted' => ['Заказ принят', 'Заказ :order принят.'],
            'worker_assigned' => ['Исполнитель назначен', 'На заказ :order назначен исполнитель.'],
            'order_in_progress' => ['Заказ выполняется', 'Работа по заказу :order началась.'],
            'quote_ready' => ['Предложение готово', 'Для заказа :order готово ценовое предложение.'],
            'quote_information_requested' => ['Нужна дополнительная информация', 'Нам нужна дополнительная информация, чтобы завершить расчёт цены для заказа :order.'],
            'order_completed' => ['Заказ выполнен', 'Заказ :order выполнен.'],
            'order_cancelled' => ['Заказ отменён', 'Заказ :order отменён.'],
        ],
        'uk' => [
            'order_submitted' => ['Замовлення надіслано', 'Ми отримали замовлення :order і повідомлятимемо про зміни.'],
            'order_accepted' => ['Замовлення прийнято', 'Замовлення :order прийнято.'],
            'worker_assigned' => ['Виконавця призначено', 'На замовлення :order призначено виконавця.'],
            'order_in_progress' => ['Замовлення виконується', 'Роботу над замовленням :order розпочато.'],
            'quote_ready' => ['Пропозиція готова', 'Для замовлення :order готова цінова пропозиція.'],
            'quote_information_requested' => ['Потрібна додаткова інформація', 'Нам потрібна додаткова інформація, щоб завершити розрахунок ціни для замовлення :order.'],
            'order_completed' => ['Замовлення виконано', 'Замовлення :order виконано.'],
            'order_cancelled' => ['Замовлення скасовано', 'Замовлення :order скасовано.'],
        ],
    ];

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array { return ['database']; }

    abstract protected function eventType(): string;

    protected function extra(): array { return []; }

    public function toArray(object $notifiable): array
    {
        $eventType = $this->eventType();
        $locale = strtolower((string) ($notifiable->preferred_locale ?? $this->order->locale ?? 'en'));
        $locale = array_key_exists($locale, self::COPY) ? $locale : 'en';
        [$title, $body] = self::COPY[$locale][$eventType] ?? self::COPY['en'][$eventType] ?? ['Order update', 'Order :order has been updated.'];
        $replace = [':order' => (string) $this->order->order_number];
        $href = '/account/orders/'.$this->order->id;

        return array_merge([
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'status' => $this->order->status->value,
            'payment_status' => $this->order->payment_status->value,
            'eventType' => $eventType,
            'category' => 'order',
            'title' => strtr($title, $replace),
            'body' => strtr($body, $replace),
            'href' => $href,
            'createdAt' => now()->toIso8601String(),
            'readAt' => null,
            // Stored payload compatibility for existing consumers.
            'event_type' => $eventType,
            'action_url' => $href,
            'created_at' => now()->toIso8601String(),
        ], $this->extra());
    }

    public function deliveryLogContext(): array
    {
        return [
            'event_key' => $this->eventType(),
            'order_id' => $this->order->id,
            'action_url' => '/account/orders/'.$this->order->id,
            'payload' => ['order_id' => $this->order->id, 'order_number' => $this->order->order_number, 'event_type' => $this->eventType()],
        ];
    }
}

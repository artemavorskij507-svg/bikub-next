<?php

namespace App\Notifications;

use App\Channels\TwilioSmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CustomerTransactionalNotification extends Notification implements ShouldQueue, ProvidesDeliveryLogContext
{
    use Queueable;

    public int $tries = 4;
    public array $backoff = [30, 120, 600];

    public function __construct(
        public readonly string $event,
        public readonly array $context = [],
        public readonly bool $essential = false,
        public readonly bool $smsEligible = false,
        public readonly ?string $idempotencyKey = null,
    ) {
        $this->afterCommit();
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        $preferences = $notifiable->communication_preferences ?? [];
        // Admin-controlled global kill-switches (Stage I) apply regardless of
        // $essential - an operational incident (e.g. a broken SMS provider)
        // must be able to stop even "essential" sends, not just marketing.
        // rescue() must wrap the property READ, not just app() resolution -
        // Spatie settings validate lazily on first property access.
        $emailEnabled = rescue(fn () => app(\App\Settings\OperationsSettings::class)->email_notifications_enabled, true, report: false) ?? true;
        $smsEnabled = rescue(fn () => app(\App\Settings\OperationsSettings::class)->sms_notifications_enabled, true, report: false) ?? true;
        $channels = [];
        if ($emailEnabled && ($this->essential || ($preferences['email'] ?? true))) {
            $channels[] = 'mail';
        }
        if ($smsEnabled && $this->smsEligible && filled($notifiable->phone) && ! is_null($notifiable->phone_verified_at)
            && ($this->essential || ($preferences['sms'] ?? false))) {
            $channels[] = TwilioSmsChannel::class;
        }
        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$subject, $body] = $this->copy($notifiable);
        $locale = $this->localeFor($notifiable);
        $url = isset($this->context['url']) ? url($this->context['url']) : null;
        $data = [
            'locale' => $locale,
            'eyebrow' => match ($locale) { 'ru' => 'Уведомление аккаунта', 'uk' => 'Сповіщення облікового запису', 'en' => 'Account notification', default => 'Kontovarsel' },
            'title' => $subject,
            'greeting' => $this->greeting($notifiable),
            'body' => $body,
            'url' => $url,
            'actionLabel' => $this->actionLabel($notifiable),
            'footer' => $this->footer($notifiable),
            'fallback' => match ($locale) { 'ru' => 'Если кнопка не работает, скопируйте эту ссылку в браузер:', 'uk' => 'Якщо кнопка не працює, скопіюйте це посилання у браузер:', 'en' => 'If the button does not work, copy this link into your browser:', default => 'Hvis knappen ikke virker, kopier denne lenken til nettleseren:' },
            'headerImage' => asset('images/email/bikube-arctic-header.jpg').'?v=20260715-2',
        ];

        return (new MailMessage)
            ->subject($subject)
            ->view('mail.customer-notification', $data)
            ->text('mail.customer-notification-text', $data);
    }

    public function toTwilioSms(object $notifiable): string
    {
        [, $body] = $this->copy($notifiable);
        return 'BiKuBe: '.$body;
    }

    public function failed(\Throwable $exception): void
    {
        \Illuminate\Support\Facades\Log::error('transactional_notification_failed', [
            'event' => $this->event,
            'idempotency_key' => $this->idempotencyKey,
            'exception' => $exception::class,
        ]);

        // Whichever channel(s) never reached NotificationSent for this
        // notification instance are the ones that ultimately failed after
        // all retries were exhausted - mark them, don't touch already-'sent'
        // channels from the same multi-channel dispatch.
        if ($uuid = $this->id ?? null) {
            \App\Models\NotificationDeliveryLog::where('notification_uuid', $uuid)
                ->where('status', 'queued')
                ->update([
                    'status' => 'failed',
                    'retry_count' => $this->tries,
                    'provider_error' => $exception->getMessage(),
                ]);
        }
    }

    public function deliveryLogContext(): array
    {
        return [
            'event_key' => $this->event,
            'order_id' => isset($this->context['order_number'])
                ? \App\Models\Order::where('order_number', $this->context['order_number'])->value('id')
                : null,
            'action_url' => $this->context['url'] ?? null,
            'payload' => [
                'event' => $this->event,
                'context' => $this->context,
                'essential' => $this->essential,
                'sms_eligible' => $this->smsEligible,
            ],
        ];
    }

    private function copy(object $notifiable): array
    {
        $locale = in_array($notifiable->preferred_locale ?? null, ['ru', 'nb', 'en', 'uk'], true) ? $notifiable->preferred_locale : 'nb';
        $order = $this->context['order_number'] ?? '';
        $map = [
            'en' => [
                'email_verified' => ['Email verified', 'Your email address has been verified.'],
                'password_changed' => ['Password changed', 'Your BiKuBe password was changed. If this was not you, contact support immediately.'],
                'two_factor_enabled' => ['Two-factor authentication enabled', 'Two-factor authentication was enabled on your account.'],
                'two_factor_disabled' => ['Two-factor authentication disabled', 'Two-factor authentication was disabled on your account. If this was not you, contact support immediately.'],
                'passkey_added' => ['Passkey added', 'A passkey was added to your account.'],
                'passkey_removed' => ['Passkey removed', 'A passkey was removed from your account.'],
                'phone_verified' => ['Phone verified', 'Your phone number has been verified.'],
                'phone_changed' => ['Phone number changed', 'Your verified phone number was changed. If this was not you, contact support immediately.'],
                'order_created' => ['Order received', "We received order {$order}."],
                'order_accepted' => ['Order accepted', "Order {$order} has been accepted."],
                'order_in_progress' => ['Order in progress', "Work has started on order {$order}."],
                'order_completed' => ['Order completed', "Order {$order} has been completed."],
                'order_cancelled' => ['Order cancelled', "Order {$order} has been cancelled."],
                'quote_ready' => ['Quote ready', "A quote is ready for order {$order}."],
                'document_issued' => ['Document issued', 'A new billing document has been issued.'],
                'support_reply' => ['New support reply', 'BiKuBe support replied to your ticket.'],
            ],
            'nb' => [
                'email_verified' => ['E-post bekreftet', 'E-postadressen din er bekreftet.'], 'password_changed' => ['Passord endret', 'BiKuBe-passordet ditt ble endret. Kontakt kundestøtte straks hvis det ikke var deg.'],
                'two_factor_enabled' => ['Tofaktorautentisering aktivert', 'Tofaktorautentisering ble aktivert på kontoen din.'], 'two_factor_disabled' => ['Tofaktorautentisering deaktivert', 'Tofaktorautentisering ble deaktivert. Kontakt kundestøtte straks hvis det ikke var deg.'],
                'passkey_added' => ['Passnøkkel lagt til', 'En passnøkkel ble lagt til kontoen din.'], 'passkey_removed' => ['Passnøkkel fjernet', 'En passnøkkel ble fjernet fra kontoen din.'],
                'phone_verified' => ['Telefon bekreftet', 'Telefonnummeret ditt er bekreftet.'], 'phone_changed' => ['Telefonnummer endret', 'Det bekreftede telefonnummeret ditt ble endret. Kontakt kundestøtte straks hvis det ikke var deg.'],
                'order_created' => ['Bestilling mottatt', "Vi har mottatt bestilling {$order}."], 'order_accepted' => ['Bestilling akseptert', "Bestilling {$order} er akseptert."], 'order_in_progress' => ['Bestilling pågår', "Arbeidet med bestilling {$order} har startet."], 'order_completed' => ['Bestilling fullført', "Bestilling {$order} er fullført."], 'order_cancelled' => ['Bestilling kansellert', "Bestilling {$order} er kansellert."],
                'quote_ready' => ['Tilbud klart', "Et tilbud er klart for bestilling {$order}."], 'document_issued' => ['Dokument utstedt', 'Et nytt fakturadokument er utstedt.'], 'support_reply' => ['Nytt svar fra kundestøtte', 'BiKuBe kundestøtte har svart på saken din.'],
            ],
            'ru' => [
                'email_verified' => ['Электронная почта подтверждена', 'Ваш адрес электронной почты подтверждён.'], 'password_changed' => ['Пароль изменён', 'Пароль BiKuBe был изменён. Если это были не вы, немедленно обратитесь в поддержку.'],
                'two_factor_enabled' => ['Двухфакторная аутентификация включена', 'Для вашей учётной записи включена двухфакторная аутентификация.'], 'two_factor_disabled' => ['Двухфакторная аутентификация отключена', 'Двухфакторная аутентификация отключена. Если это были не вы, немедленно обратитесь в поддержку.'],
                'passkey_added' => ['Ключ доступа добавлен', 'К вашей учётной записи добавлен ключ доступа.'], 'passkey_removed' => ['Ключ доступа удалён', 'Ключ доступа удалён из вашей учётной записи.'],
                'phone_verified' => ['Телефон подтверждён', 'Ваш номер телефона подтверждён.'], 'phone_changed' => ['Номер телефона изменён', 'Подтверждённый номер телефона изменён. Если это были не вы, немедленно обратитесь в поддержку.'],
                'order_created' => ['Заказ получен', "Мы получили заказ {$order}."], 'order_accepted' => ['Заказ принят', "Заказ {$order} принят."], 'order_in_progress' => ['Заказ выполняется', "Работа по заказу {$order} началась."], 'order_completed' => ['Заказ выполнен', "Заказ {$order} выполнен."], 'order_cancelled' => ['Заказ отменён', "Заказ {$order} отменён."],
                'quote_ready' => ['Предложение готово', "Предложение по заказу {$order} готово."], 'document_issued' => ['Документ выпущен', 'Выпущен новый платёжный документ.'], 'support_reply' => ['Новый ответ поддержки', 'Поддержка BiKuBe ответила по вашему обращению.'],
            ],
            'uk' => [
                'email_verified' => ['Електронну пошту підтверджено', 'Вашу адресу електронної пошти підтверджено.'], 'password_changed' => ['Пароль змінено', 'Пароль BiKuBe змінено. Якщо це були не ви, негайно зверніться до підтримки.'],
                'two_factor_enabled' => ['Двофакторну автентифікацію ввімкнено', 'Для вашого облікового запису ввімкнено двофакторну автентифікацію.'], 'two_factor_disabled' => ['Двофакторну автентифікацію вимкнено', 'Двофакторну автентифікацію вимкнено. Якщо це були не ви, негайно зверніться до підтримки.'],
                'passkey_added' => ['Ключ доступу додано', 'До вашого облікового запису додано ключ доступу.'], 'passkey_removed' => ['Ключ доступу видалено', 'Ключ доступу видалено з вашого облікового запису.'],
                'phone_verified' => ['Телефон підтверджено', 'Ваш номер телефону підтверджено.'], 'phone_changed' => ['Номер телефону змінено', 'Підтверджений номер телефону змінено. Якщо це були не ви, негайно зверніться до підтримки.'],
                'order_created' => ['Замовлення отримано', "Ми отримали замовлення {$order}."], 'order_accepted' => ['Замовлення прийнято', "Замовлення {$order} прийнято."], 'order_in_progress' => ['Замовлення виконується', "Роботу над замовленням {$order} розпочато."], 'order_completed' => ['Замовлення виконано', "Замовлення {$order} виконано."], 'order_cancelled' => ['Замовлення скасовано', "Замовлення {$order} скасовано."],
                'quote_ready' => ['Пропозиція готова', "Пропозиція для замовлення {$order} готова."], 'document_issued' => ['Документ видано', 'Видано новий платіжний документ.'], 'support_reply' => ['Нова відповідь підтримки', 'Підтримка BiKuBe відповіла на ваше звернення.'],
            ],
        ];
        return $map[$locale][$this->event] ?? $map['en'][$this->event] ?? ['BiKuBe update', 'Your BiKuBe account was updated.'];
    }

    private function localeFor(object $notifiable): string { return in_array($notifiable->preferred_locale ?? null, ['ru', 'nb', 'en', 'uk'], true) ? $notifiable->preferred_locale : 'nb'; }
    private function greeting(object $notifiable): string { return match ($this->localeFor($notifiable)) { 'ru' => 'Здравствуйте!', 'uk' => 'Вітаємо!', 'en' => 'Hello!', default => 'Hei!' }; }
    private function footer(object $notifiable): string { return match ($notifiable->preferred_locale ?? 'nb') { 'ru' => 'Это строго транзакционное сообщение, не реклама.', 'uk' => 'Це суто транзакційне повідомлення, не реклама.', 'en' => 'This is a strictly transactional message, not marketing.', default => 'Dette er en ren transaksjonsmelding, ikke markedsføring.' }; }
    private function actionLabel(object $notifiable): string { return match ($notifiable->preferred_locale ?? 'nb') { 'ru' => 'Открыть BiKuBe', 'uk' => 'Відкрити BiKuBe', 'en' => 'Open BiKuBe', default => 'Åpne BiKuBe' }; }
}

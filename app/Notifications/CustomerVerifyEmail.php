<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

final class CustomerVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;
    public array $backoff = [30, 120, 600];

    public function __construct()
    {
        $this->afterCommit();
        $this->onQueue('notifications');
    }

    public function toMail($notifiable): MailMessage
    {
        $locale = in_array($notifiable->preferred_locale ?? null, ['ru', 'nb', 'en', 'uk'], true)
            ? $notifiable->preferred_locale
            : 'nb';
        $copy = [
            'nb' => ['Bekreft e-postadressen din', 'Hei!', 'Bekreft e-postadressen for å sikre BiKuBe-kontoen din og få tilgang til alle kontofunksjonene.', 'Bekreft e-post', 'Sikker kontoverifisering', 'Denne lenken er personlig og tidsbegrenset. Del den ikke med andre.', 'Hvis knappen ikke virker, kopier denne lenken til nettleseren:'],
            'en' => ['Verify your email address', 'Hello!', 'Verify your email address to secure your BiKuBe account and access all account features.', 'Verify email', 'Secure account verification', 'This link is personal and time-limited. Do not share it with anyone.', 'If the button does not work, copy this link into your browser:'],
            'ru' => ['Подтвердите адрес электронной почты', 'Здравствуйте!', 'Подтвердите адрес электронной почты, чтобы защитить аккаунт BiKuBe и получить доступ ко всем функциям.', 'Подтвердить почту', 'Безопасное подтверждение аккаунта', 'Эта ссылка персональная и ограничена по времени. Не передавайте её другим.', 'Если кнопка не работает, скопируйте эту ссылку в браузер:'],
            'uk' => ['Підтвердьте адресу електронної пошти', 'Вітаємо!', 'Підтвердьте адресу електронної пошти, щоб захистити обліковий запис BiKuBe й отримати доступ до всіх функцій.', 'Підтвердити пошту', 'Безпечне підтвердження облікового запису', 'Це персональне посилання з обмеженим строком дії. Не передавайте його іншим.', 'Якщо кнопка не працює, скопіюйте це посилання у браузер:'],
        ][$locale];
        [$title, $greeting, $body, $action, $eyebrow, $footer, $fallback] = $copy;
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'customer.verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())],
        );
        $data = compact('locale', 'title', 'greeting', 'body', 'url', 'footer', 'fallback');
        $data['eyebrow'] = $eyebrow;
        $data['actionLabel'] = $action;
        $data['headerImage'] = asset('images/email/bikube-arctic-header.jpg').'?v=20260715-2';

        return (new MailMessage)
            ->subject($title)
            ->view('mail.customer-notification', $data)
            ->text('mail.customer-notification-text', $data);
    }
}

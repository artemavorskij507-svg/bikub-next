<?php

namespace App\Notifications\Support;

use App\Models\{SupportMessage, SupportTicket, User};
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * In-app (database) notification shown to the customer when support replies.
 *
 * Deliberately database-only: toast, badge, notifications page and Web Push
 * are driven from this single source of truth. No email/SMS is sent here
 * (support replies are not email-eligible by product rule).
 */
class SupportReplyToCustomerNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly SupportTicket $ticket,
        public readonly SupportMessage $message,
        public readonly ?string $notificationId = null,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $preview = (string) preg_replace('/\s+/', ' ', (string) $this->message->body);
        $preview = mb_substr(trim($preview), 0, 160);
        $locale = in_array($notifiable->preferred_locale ?? null, ['ru', 'nb', 'en', 'uk'], true)
            ? $notifiable->preferred_locale
            : 'nb';

        $titles = [
            'nb' => 'Nytt svar fra kundestøtte',
            'en' => 'Support replied',
            'ru' => 'Поддержка ответила',
            'uk' => 'Підтримка відповіла',
        ];
        $bodies = [
            'nb' => 'BiKuBe kundestøtte svarte på sak '.$this->ticket->ticket_number.'.',
            'en' => 'BiKuBe support replied to ticket '.$this->ticket->ticket_number.'.',
            'ru' => 'Поддержка BiKuBe ответила по обращению '.$this->ticket->ticket_number.'.',
            'uk' => 'Підтримка BiKuBe відповіла на звернення '.$this->ticket->ticket_number.'.',
        ];

        return [
            'category' => 'support',
            'notification_type' => 'support_reply',
            'title' => $titles[$locale] ?? $titles['nb'],
            'body' => $bodies[$locale] ?? $bodies['nb'],
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->ticket_number,
            'message_id' => $this->message->id,
            'preview' => $preview,
            'sender_type' => $this->message->author_type ?? 'support',
            'subject' => $this->ticket->subject,
            'href' => '/account/support/'.$this->ticket->id,
            'destination_url' => '/account/support/'.$this->ticket->id,
            'notification_id' => $this->notificationId,
            'created_at' => $this->message->created_at?->toIso8601String() ?? now()->toIso8601String(),
        ];
    }
}

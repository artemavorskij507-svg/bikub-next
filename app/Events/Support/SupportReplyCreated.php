<?php

namespace App\Events\Support;

use App\Models\{SupportMessage, SupportTicket, User};
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Canonical domain event fired AFTER a support reply (author_type=support,
 * customer_visible) is persisted and committed to the database.
 *
 * Only safe customer-facing data is broadcast. No internal notes, admin
 * metadata, email addresses, phone numbers, or secret values are included.
 */
class SupportReplyCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /** Broadcast on the already supervised production queue. */
    public string $queue = 'notifications';

    public const VERSION = 'SupportReplyCreated.v1';

    public function __construct(
        public readonly int $customerId,
        public readonly int $ticketId,
        public readonly string $ticketNumber,
        public readonly int $messageId,
        public readonly string $preview,
        public readonly string $senderType,
        public readonly string $createdAt,
        public readonly string $destinationUrl,
        public readonly ?string $notificationId = null,
    ) {}

    public static function fromPersisted(
        SupportTicket $ticket,
        SupportMessage $message,
        User $customer,
        ?string $notificationId = null,
    ): self {
        return new self(
            customerId: $customer->id,
            ticketId: $ticket->id,
            ticketNumber: (string) $ticket->ticket_number,
            messageId: $message->id,
            preview: self::safePreview($message->body),
            senderType: $message->author_type ?? 'support',
            createdAt: $message->created_at?->toIso8601String() ?? now()->toIso8601String(),
            destinationUrl: '/account/support/'.$ticket->id,
            notificationId: $notificationId,
        );
    }

    private static function safePreview(?string $body): string
    {
        $clean = (string) preg_replace('/\s+/', ' ', (string) $body);
        $clean = mb_substr(trim($clean), 0, 160);

        return $clean;
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.'.$this->customerId)];
    }

    public function broadcastAs(): string
    {
        return self::VERSION;
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'version' => self::VERSION,
            'notification_type' => 'support_reply',
            'customer_id' => $this->customerId,
            'ticket_id' => $this->ticketId,
            'ticket_number' => $this->ticketNumber,
            'message_id' => $this->messageId,
            'preview' => $this->preview,
            'sender_type' => $this->senderType,
            'created_at' => $this->createdAt,
            'destination_url' => $this->destinationUrl,
            'notification_id' => $this->notificationId,
        ];
    }
}

<?php

namespace App\Services\Support;

use App\Events\Support\SupportReplyCreated;
use App\Models\{SupportTicket, User};
use App\Notifications\CustomerWebPushNotification;
use App\Notifications\Support\{CustomerSupportReplyAdded, SupportReplyToCustomerNotification, SupportTicketAssigned, SupportTicketResolved, UrgentSupportTicketCreated, WorkerSupportReplyAdded};
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class SupportNotificationService
{
    public function urgentCreated(SupportTicket $ticket): void
    {
        $this->notify($this->supportAdmins(), new UrgentSupportTicketCreated($ticket));
    }

    public function assigned(SupportTicket $ticket, User $assignee): void
    {
        if ($assignee->can('admin.support.view')) {
            $assignee->notify(new SupportTicketAssigned($ticket));
        }
    }

    public function customerReply(SupportTicket $ticket): void
    {
        $this->notify($this->operationalRecipients($ticket), new CustomerSupportReplyAdded($ticket));
    }

    public function workerReply(SupportTicket $ticket): void
    {
        $this->notify($this->operationalRecipients($ticket), new WorkerSupportReplyAdded($ticket));
    }

    public function adminReplyToCustomer(SupportTicket $ticket): void
    {
        if (! $ticket->customer_id) {
            return;
        }
        $customer = User::find($ticket->customer_id);
        if (! $customer) {
            return;
        }
        $message = $ticket->messages()
            ->where('visibility', 'customer_visible')
            ->where('author_type', 'support')
            ->latest('id')
            ->first();
        if (! $message) {
            return;
        }
        $key = 'support_reply:'.$message->id;
        if ($customer->notifications()->where('idempotency_key', $key)->exists()) {
            return;
        }
        $locale = in_array($customer->preferred_locale ?? null, ['ru', 'nb', 'en', 'uk'], true)
            ? $customer->preferred_locale : 'nb';
        $titles = [
            'nb' => 'BiKuBe Support replied',
            'en' => 'BiKuBe Support replied',
            'ru' => 'Podderzhka BiKuBe otvetila',
            'uk' => 'Pidtrymka BiKuBe vidpovila',
        ];
        $preview = (string) preg_replace('/\s+/', ' ', (string) $message->body);
        $preview = mb_substr(trim($preview), 0, 160);
        $payload = (new SupportReplyToCustomerNotification($ticket, $message))->toArray($customer);
        $notificationId = (string) \Illuminate\Support\Str::uuid();
        DatabaseNotification::insertOrIgnore([
            'id' => $notificationId,
            'type' => SupportReplyToCustomerNotification::class,
            'notifiable_type' => $customer::class,
            'notifiable_id' => $customer->id,
            'data' => json_encode($payload),
            'idempotency_key' => $key,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $supportReplyEvent = SupportReplyCreated::fromPersisted($ticket, $message, $customer, $notificationId);
        // Realtime must never break the support reply: a broadcast outage must not
        // prevent the in-app notification or push from being delivered.
        try {
            event($supportReplyEvent);
        } catch (\Throwable $e) {
            report($e);
        }
        try {
            NotificationFacade::send(
                $customer,
                new CustomerWebPushNotification($titles[$locale] ?? $titles['nb'], $preview, '/account/support/'.$ticket->id)
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function adminReplyToWorker(SupportTicket $ticket): void
    {
        $worker = $ticket->workerProfile?->user;
        $worker?->notify(new \App\Notifications\Workers\SupportReplyReceived($ticket));
    }

    public function resolved(SupportTicket $ticket): void
    {
        $this->notify($this->operationalRecipients($ticket, true), new SupportTicketResolved($ticket));
    }

    private function supportAdmins()
    {
        return User::permission('admin.support.view')->get();
    }

    private function operationalRecipients(SupportTicket $ticket, bool $includeCreator = false)
    {
        $ids = $this->supportAdmins()->pluck('id');
        if ($ticket->assigned_to_id) {
            $ids->push($ticket->assigned_to_id);
        }
        if ($includeCreator && $ticket->created_by_id) {
            $ids->push($ticket->created_by_id);
        }

        return User::whereIn('id', $ids->unique())
            ->get()
            ->filter(fn (User $user) => $user->can('admin.support.view'));
    }

    private function notify($users, Notification $notification): void
    {
        $users->unique('id')->each->notify($notification);
    }
}

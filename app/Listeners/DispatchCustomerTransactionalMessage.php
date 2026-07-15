<?php

namespace App\Listeners;

use App\Events\Orders\OrderStatusChanged;
use App\Models\Order;
use App\Models\SupportMessage;
use App\Notifications\Orders\OrderLifecycleNotification;
use App\Services\Messaging\CustomerTransactionalMessaging;
use Illuminate\Auth\Events\Verified;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;

final class DispatchCustomerTransactionalMessage
{
    public function __construct(private readonly CustomerTransactionalMessaging $messaging) {}

    public function verified(Verified $event): void { $this->security($event->user, 'email_verified'); }
    public function twoFactorEnabled(TwoFactorAuthenticationEnabled $event): void { $this->security($event->user, 'two_factor_enabled'); }
    public function twoFactorDisabled(TwoFactorAuthenticationDisabled $event): void { $this->security($event->user, 'two_factor_disabled', true); }
    public function passkeyAdded(PasskeyRegistered $event): void { $this->security($event->user, 'passkey_added'); }
    public function passkeyRemoved(PasskeyDeleted $event): void { $this->security($event->user, 'passkey_removed', true); }

    public function orderStatus(OrderStatusChanged $event): void
    {
        $eventType = [
            'submitted' => 'order_submitted',
            'accepted' => 'order_accepted',
            'in_progress' => 'order_in_progress',
            'completed' => 'order_completed',
            'cancelled' => 'order_cancelled',
        ][$event->to] ?? null;
        if (! $eventType) return;
        $order = Order::with('customer')->find($event->orderId);
        if (! $order?->customer) return;
        $order->customer->notify(new OrderLifecycleNotification($order, $eventType));
        $sms = in_array($event->to, ['accepted', 'in_progress', 'completed'], true);
        $this->messaging->dispatch($order->customer, str_replace('submitted', 'created', $eventType), ['order_number' => $order->order_number, 'url' => '/account/orders/'.$order->id], false, $sms, 'order-status:'.$order->id.':'.$event->to);
    }

    public function supportReply(SupportMessage $message): void
    {
        if ($message->visibility !== 'customer_visible' || in_array($message->author_type, ['customer', 'system'], true)) return;
        $ticket = $message->ticket()->with('customer')->first();
        if (! $ticket?->customer) return;
        $this->messaging->dispatch($ticket->customer, 'support_reply', ['url' => '/account/support/'.$ticket->id], false, false, 'support-message:'.$message->id);
    }

    private function security(object $user, string $event, bool $sms = false): void
    {
        $this->messaging->dispatch($user, $event, ['url' => '/account/security'], true, $sms, 'security:'.$event.':'.$user->id.':'.now()->timestamp);
    }
}

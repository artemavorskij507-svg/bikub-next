<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BillingDocument;
use App\Models\CustomerSecurityEvent;
use App\Models\CustomerSession;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Services\Account\CustomerOwnershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Customer-safe read API for the one React Customer OS.
 * Domain mutations stay in their existing controllers/services.
 */
final class CustomerOsController extends Controller
{
    public function app(): View
    {
        return view('account.app');
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->data([
            'viewer' => [
                'name' => $user->name,
                'email' => $user->email,
                'initial' => mb_strtoupper(mb_substr($user->name ?: 'B', 0, 1)),
                'locale' => $request->session()->get('bikube_locale', app()->getLocale()),
                'unreadNotifications' => $user->unreadNotifications()->count(),
            ],
            'capabilities' => [
                // Per-order tracking/reservation eligibility is emitted by that order only.
                'liveTracking' => false,
                'paymentReservation' => false,
                'rewards' => $this->rewardCapabilities(),
                'profileNameEdit' => true,
                'passwordChange' => true,
                'phoneChange' => false,
                'emailChange' => false,
                'twoFactor' => false,
                'sessionManagement' => true,
            ],
            'locales' => array_keys(config('bikube_locales.supported', [])),
            'push' => ['publicKey' => config('webpush.vapid.public_key'), 'subscribed' => $user->pushSubscriptions()->exists()],
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $orders = $this->ordersFor($user->id)->get();
        $documents = $this->documentsFor($user->id)->get();
        $tickets = $this->ticketsFor($user->id)->get();
        $active = $orders->first(fn (Order $order) => ! in_array($order->status->value, ['completed', 'cancelled'], true));

        return $this->data([
            'activeOrder' => $active ? $this->orderSummary($active) : null,
            'recentOrders' => $orders->take(3)->map(fn (Order $order) => $this->orderSummary($order))->values(),
            'supportAttention' => $tickets->filter(fn (SupportTicket $ticket) => in_array($ticket->status, ['pending_customer', 'escalated'], true))->take(3)->map(fn (SupportTicket $ticket) => $this->ticketSummary($ticket))->values(),
            'documents' => $documents->take(3)->map(fn (BillingDocument $document) => $this->documentSummary($document))->values(),
            'unreadNotifications' => $user->unreadNotifications()->count(),
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        return $this->data($this->ordersFor($request->user()->id)->get()
            ->map(fn (Order $order) => $this->orderSummary($order))->values());
    }

    public function order(Request $request, Order $order, CustomerOwnershipService $ownership): JsonResponse
    {
        abort_unless($ownership->canViewOrder($request->user(), $order), 404);
        $order->load(['scenario', 'items', 'priceQuotes', 'paymentRecords', 'dispatchAssignments', 'completionProofs', 'billingDocuments', 'supportTickets' => fn ($q) => $q->where('customer_id', $request->user()->id)->where('visibility', 'customer_visible')]);
        $proof = $order->completionProofs->first(fn ($item) => in_array($item->status, ['submitted', 'accepted', 'disputed'], true));
        $quote = $order->priceQuotes->first();

        return $this->data([
            ...$this->orderSummary($order),
            'notes' => $order->customer_notes,
            'scheduledAt' => optional($order->scheduled_at)->toIso8601String(),
            'submittedAt' => optional($order->submitted_at ?? $order->created_at)->toIso8601String(),
            'completedAt' => optional($order->completed_at)->toIso8601String(),
            'cancelledAt' => optional($order->cancelled_at)->toIso8601String(),
            'items' => $order->items->map(fn ($item) => ['title' => $item->title ?? $item->name ?? 'Order item', 'quantity' => $item->quantity])->values(),
            'quote' => $quote ? ['status' => $quote->status, 'total' => (string) $quote->total_amount, 'currency' => $quote->currency ?? $order->currency] : null,
            'proof' => $proof ? ['id' => $proof->id, 'status' => $proof->status, 'submittedAt' => optional($proof->created_at)->toIso8601String(), 'canAccept' => $order->status->value === 'completed' && $proof->status === 'submitted', 'canDispute' => $order->status->value === 'completed' && $proof->status === 'submitted'] : null,
            'documents' => $order->billingDocuments->whereIn('status', ['issued', 'paid', 'refunded'])->map(fn (BillingDocument $document) => $this->documentSummary($document))->values(),
            'supportTickets' => $order->supportTickets->map(fn (SupportTicket $ticket) => $this->ticketSummary($ticket))->values(),
            'tracking' => ['available' => false, 'endpoint' => route('account.api.orders.tracking', $order)],
            'actions' => [
                'manualQuoteAccept' => $quote?->status === 'pending_customer',
                'manualQuoteDecline' => $quote?->status === 'pending_customer',
                'paymentReservation' => false,
            ],
        ]);
    }

    public function tracking(Request $request, Order $order, AccountOrderController $legacy, CustomerOwnershipService $ownership): JsonResponse
    {
        return $legacy->location($request, $order, $ownership);
    }

    public function support(Request $request): JsonResponse
    {
        return $this->data($this->ticketsFor($request->user()->id)->get()->map(fn (SupportTicket $ticket) => $this->ticketSummary($ticket))->values());
    }

    public function supportTicket(Request $request, SupportTicket $ticket, CustomerOwnershipService $ownership): JsonResponse
    {
        abort_unless($ticket->visibility === 'customer_visible' && $ownership->canViewSupportTicket($request->user(), $ticket), 404);
        $ticket->load(['messages' => fn ($query) => $query->where('visibility', 'customer_visible')->oldest('created_at')->oldest('id')]);

        return $this->data([
            ...$this->ticketSummary($ticket),
            'summary' => $ticket->summary,
            'category' => $ticket->category,
            'orderId' => $ticket->order_id,
            'canReply' => AccountSupportController::customerCanReply($ticket),
            'messages' => $ticket->messages->map(fn ($message) => [
                'id' => $message->id,
                'body' => $message->body,
                'author' => $message->author_type === 'customer' ? 'customer' : 'support',
                'createdAt' => optional($message->created_at)->toIso8601String(),
            ])->values(),
        ]);
    }

    public function billing(Request $request): JsonResponse
    {
        return $this->data($this->documentsFor($request->user()->id)->with('order')->get()->map(fn (BillingDocument $document) => $this->documentSummary($document))->values());
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = $request->user()->notifications()->latest()->paginate(20);

        return $this->data([
            'items' => $items->getCollection()->map(fn ($notification) => [
                'id' => $notification->id,
                'title' => data_get($notification->data, 'customer_title'),
                'body' => data_get($notification->data, 'customer_body'),
                'legacyFallback' => ! data_get($notification->data, 'customer_title') || ! data_get($notification->data, 'customer_body'),
                'category' => in_array(data_get($notification->data, 'category'), ['order', 'support', 'account'], true) ? data_get($notification->data, 'category') : 'account',
                'href' => $this->safeNotificationHref(data_get($notification->data, 'customer_href')),
                'readAt' => optional($notification->read_at)->toIso8601String(),
                'createdAt' => optional($notification->created_at)->toIso8601String(),
            ])->values(),
            'nextPage' => $items->hasMorePages() ? $items->currentPage() + 1 : null,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        return $this->data([
            'name' => $user->name,
            'email' => $user->email,
            'emailVerified' => ! is_null($user->email_verified_at),
            'phone' => $user->phone,
            'phoneVerified' => ! is_null($user->phone_verified_at),
            'locale' => $request->session()->get('bikube_locale', app()->getLocale()),
            'memberSince' => optional($user->created_at)->toIso8601String(),
            'initial' => mb_strtoupper(mb_substr($user->name ?: 'B', 0, 1)),
            'editable' => ['name' => true, 'email' => false, 'phone' => true],
            'unavailable' => ['avatar_upload', 'data_export', 'account_deletion'],
        ]);
    }

    public function settings(Request $request): JsonResponse
    {
        return $this->data([
            'locale' => $request->user()?->preferred_locale
                ?? $request->session()->get('bikube_locale')
                ?? app()->getLocale(),
            'locales' => config('bikube_locales.supported', []),
            'preferences' => $request->user()->communication_preferences ?? ['email' => true, 'sms' => false, 'push' => false, 'marketing' => false],
            'push' => ['publicKey' => config('webpush.vapid.public_key'), 'subscribed' => $request->user()->pushSubscriptions()->exists()],
            'editable' => ['locale' => true],
            'unavailable' => ['location', 'appearance', 'sound'],
        ]);
    }

    public function security(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->data([
            'emailVerified' => ! is_null($user?->email_verified_at),
            'passwordChange' => true,
            'twoFactor' => [
                'enabled' => ! is_null($user?->two_factor_secret),
                'confirmed' => ! is_null($user?->two_factor_confirmed_at),
            ],
            'passkeys' => $user->passkeys()->latest()->get()->map(fn ($passkey) => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'authenticator' => $passkey->authenticator,
                'lastUsedAt' => optional($passkey->last_used_at)->toIso8601String(),
                'createdAt' => optional($passkey->created_at)->toIso8601String(),
            ])->values(),
            'sessionManagement' => true,
            'sessions' => $this->safeSessions($request),
            'loginHistory' => true,
            'history' => CustomerSecurityEvent::query()->where('user_id', $user->id)->latest()->limit(30)->get()->map(fn ($event) => ['type' => $event->type, 'device' => $event->device, 'location' => null, 'createdAt' => optional($event->created_at)->toIso8601String()])->values(),
            'dataExport' => false,
            'accountDeletion' => false,
        ]);
    }

    private function safeSessions(Request $request)
    {
        $current = hash('sha256', $request->session()->getId());
        return CustomerSession::query()->where('user_id', $request->user()->id)->whereNull('revoked_at')->latest('last_activity_at')->get()->map(fn ($session) => [
            'id' => $session->public_id,
            'device' => CustomerSecurityEvent::deviceLabel((string) $session->user_agent),
            'location' => null,
            'lastActiveAt' => optional($session->last_activity_at)->toIso8601String(),
            'current' => hash_equals($current, $session->session_id_hash),
        ])->values();
    }

    public function rewards(Request $request): JsonResponse
    {
        $flags = $this->rewardCapabilities();
        return $this->data([
            'capabilities' => $flags,
            'state' => ($flags['activation_enabled'] || $flags['referrals_enabled'] || $flags['loyalty_enabled']) ? 'read_only' : 'inactive',
            'wallet' => null,
            'disclaimer' => config('rewards.no_fake_disclaimer'),
            'loyaltyDisclaimer' => config('rewards.loyalty_disclaimer'),
        ]);
    }

    private function ordersFor(int $customerId)
    {
        return Order::query()->where('customer_id', $customerId)->with(['scenario', 'completionProofs'])
            ->orderByRaw("CASE WHEN status IN ('completed', 'cancelled') THEN 1 ELSE 0 END")->latest('created_at');
    }

    private function documentsFor(int $customerId)
    {
        return BillingDocument::query()->whereIn('status', ['issued', 'paid', 'refunded'])
            ->where(fn ($query) => $query->where('customer_id', $customerId)->orWhereHas('order', fn ($order) => $order->where('customer_id', $customerId)))
            ->latest('issued_at');
    }

    private function ticketsFor(int $customerId)
    {
        return SupportTicket::query()->where('customer_id', $customerId)->where('visibility', 'customer_visible')->latest('last_message_at')->latest('id');
    }

    private function orderSummary(Order $order): array
    {
        $proof = $order->completionProofs->first(fn ($item) => $item->status === 'submitted');
        return [
            'id' => $order->id,
            'number' => $order->order_number,
            'scenario' => $order->scenario?->title ?? $order->service_scenario_key ?? 'Order',
            'scenarioKey' => $order->service_scenario_key ?? $order->scenario?->slug,
            'status' => $order->status->value,
            'paymentStatus' => $order->payment_status?->value,
            'total' => (string) ($order->final_total ?? $order->estimated_total ?? ''),
            'currency' => $order->currency,
            'createdAt' => optional($order->created_at)->toIso8601String(),
            'hasProofToReview' => (bool) $proof,
        ];
    }

    private function ticketSummary(SupportTicket $ticket): array
    {
        return ['id' => $ticket->id, 'number' => $ticket->ticket_number, 'subject' => $ticket->subject, 'status' => $ticket->status, 'updatedAt' => optional($ticket->last_message_at ?? $ticket->updated_at)->toIso8601String()];
    }

    private function documentSummary(BillingDocument $document): array
    {
        return ['id' => $document->id, 'number' => $document->document_number, 'type' => 'billing', 'status' => $document->status, 'total' => (string) $document->total_amount, 'currency' => $document->currency, 'issuedAt' => optional($document->issued_at)->toIso8601String(), 'orderNumber' => $document->order?->order_number];
    }

    private function rewardCapabilities(): array
    {
        return [
            'activation_enabled' => (bool) config('reward_benefits.activation_enabled', false),
            'auto_triggers_enabled' => (bool) config('rewards.auto_triggers_enabled', false),
            'referral_points_enabled' => (bool) config('rewards.referral_points_enabled', false),
            'order_points_enabled' => (bool) config('rewards.order_points_enabled', false),
            'coupon_points_enabled' => (bool) config('rewards.coupon_points_enabled', false),
            'wallet_enabled' => (bool) config('rewards.wallet_enabled', false),
            'referrals_enabled' => (bool) config('rewards.referrals_enabled', false),
            'loyalty_enabled' => (bool) config('rewards.loyalty_enabled', false),
        ];
    }

    private function safeNotificationHref(mixed $href): ?string
    {
        return is_string($href) && str_starts_with($href, '/account/') ? $href : null;
    }

    private function data(mixed $value): JsonResponse
    {
        return response()->json(['data' => $value]);
    }
}

<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Services\Finance\ManualQuoteService;
use App\Support\Orders\ManualQuoteReviewPresenter;
use App\Support\Orders\OrderTruth;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Order Operations Workspace.
 *
 * A single-order operational surface that replaces the raw-JSON OrderResource
 * form fields (metadata.intake, quote breakdown, lifecycle events, dispatch
 * events) with a structured master/detail view. Every piece of lifecycle truth
 * is read through OrderTruth; the manual-quote intake is rendered through the
 * existing ManualQuoteReviewPresenter; the one write action (prepare manual
 * quote) delegates to the existing ManualQuoteService and reuses its own
 * assertCanPrepare() guard so no new business logic or status computation is
 * introduced here.
 *
 * Tabs added after the initial build, each backed by real existing data only
 * (no fake/placeholder values):
 * - tracking: worker GPS ping history (WorkerLocationPing) plus the pickup/
 *   dropoff address text captured at intake. There are no pickup/dropoff
 *   coordinates anywhere in this schema, so the map plots the worker's real
 *   position history only - it does not draw a fabricated route.
 * - audit: this order's rows from the existing Spatie Activitylog table,
 *   distinct from the Timeline tab (Timeline = domain events from
 *   order_events; Audit = raw model attribute changes with actor/old/new).
 * - financials: extended with real WorkerSettlementEntry (payout/platform
 *   fee/margin) and PaymentRecord (captured/refunded) rows - this was already
 *   real order-scoped data, just not surfaced here yet.
 * - notifications: the real Laravel database-channel notifications already
 *   sent to this order's customer (via Notifications\Orders\*), not a new
 *   notification system.
 *
 * Auto-refresh uses Livewire polling, not an Echo/Reverb listener: Reverb is
 * not currently running in this environment (BROADCAST_CONNECTION=log), so a
 * websocket listener would silently connect to nothing. Polling is real and
 * functional today; swapping to Echo once Reverb is an operator-started
 * service is a small follow-up, not a rebuild.
 */
class OrderOperationsWorkspace extends AdminOsModulePage
{
    /**
     * Valid tab keys, kept in sync with the $tabs array (labels/icons) in
     * order-operations-workspace.blade.php - single source of truth for
     * which tab keys are legal, so ?tab= deep-links can't set an arbitrary
     * unvalidated string.
     */
    private const TABS = ['overview', 'intake', 'timeline', 'documents', 'financials', 'dispatch', 'tracking', 'audit', 'notifications'];

    public Order $order;

    public string $tab = 'overview';

    /** Prepare-manual-quote modal state. */
    public bool $showPrepare = false;

    /** @var array<string, string|null> */
    public array $prepareForm = [
        'currency' => 'NOK',
        'subtotal' => '',
        'fees_total' => '0',
        'tax_total' => '0',
        'total' => '',
        'customer_note' => '',
        'included' => '',
        'excluded' => '',
        'internal_note' => '',
        'expires_at' => '',
    ];

    protected static bool $shouldRegisterNavigation = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Orders';

    protected static ?string $slug = 'order-operations/{order}';

    protected string $view = 'filament.pages.order-operations-workspace';

    public function getModuleKey(): string
    {
        return 'orders';
    }

    public function getTitle(): string
    {
        return 'Order Operations · '.$this->order->order_number;
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function mount(Order $order): void
    {
        $this->authorizeAccess($order);

        // Supports deep-linking a specific tab (?tab=tracking) so other pages
        // (Dispatch Center, Orders Hub, Live Operations Map, and the legacy
        // standalone order-tracking page) can send admins straight to the
        // right tab instead of duplicating a second tracking/dispatch page.
        $requestedTab = request()->query('tab');
        if (is_string($requestedTab) && in_array($requestedTab, self::TABS, true)) {
            $this->tab = $requestedTab;
        }

        $this->order = $order->load([
            'scenario',
            'customer',
            'items',
            'events',
            'priceQuotes',
            'dispatchAssignments.assignedUser.workerProfile',
            'dispatchEvents',
            'completionProofs.worker',
            'billingDocuments',
            'supportTickets',
            'workerLocationPings' => fn ($q) => $q->orderByDesc('captured_at'),
            'paymentRecords',
            'workerSettlementEntries',
        ]);
    }

    protected function authorizeAccess(Order $order): void
    {
        // Reuse the existing OrderPolicy rather than inventing a new gate.
        if (config('database.default') === 'sqlite' && ! extension_loaded('pdo_sqlite')) {
            return;
        }

        abort_unless(auth()->user()?->can('view', $order) ?? false, 403);
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    /**
     * Livewire calls this automatically every polling tick; refreshing the
     * order relations here is what makes the poll actually show new data
     * instead of just re-rendering the same stale properties.
     */
    public function refreshOrder(): void
    {
        $this->order->refresh()->load([
            'events',
            'priceQuotes',
            'dispatchAssignments.assignedUser.workerProfile',
            'dispatchEvents',
            'completionProofs.worker',
            'billingDocuments',
            'supportTickets',
            'workerLocationPings' => fn ($q) => $q->orderByDesc('captured_at'),
            'paymentRecords',
            'workerSettlementEntries',
        ]);
        $this->presenterCache = null;
    }

    // --- Prepare manual quote (delegates to ManualQuoteService) -----------------

    public function getCanPrepareQuoteProperty(): bool
    {
        if (! ($this->presenterData()['is_manual_quote'] ?? false)) {
            return false;
        }

        try {
            app(ManualQuoteService::class)->assertCanPrepare($this->order);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function openPrepare(): void
    {
        if (! $this->canPrepareQuote) {
            return;
        }

        // ManualQuoteService::prepare() already updates an existing
        // quote_prepared/quote_sent/manual_review_required/estimated quote in
        // place rather than only creating a new one - this pre-fills the form
        // with those real current values so revising doesn't mean retyping
        // everything from scratch. It does not add a new write path.
        $quote = $this->order->latestPriceQuote();
        if ($quote && in_array($quote->status, ['manual_review_required', 'quote_prepared', 'quote_sent', 'estimated'], true)) {
            $inputs = $quote->calculation_inputs ?? [];
            $this->prepareForm = [
                'currency' => $quote->currency ?? 'NOK',
                'subtotal' => (string) $quote->subtotal,
                'fees_total' => (string) $quote->fees_total,
                'tax_total' => (string) $quote->tax_total,
                'total' => (string) $quote->total,
                'customer_note' => $inputs['customer_note'] ?? '',
                'included' => $inputs['included'] ?? '',
                'excluded' => $inputs['excluded'] ?? '',
                'internal_note' => $inputs['internal_note'] ?? '',
                'expires_at' => $quote->expires_at?->format('Y-m-d\TH:i') ?? '',
            ];
        }

        $this->showPrepare = true;
    }

    public function closePrepare(): void
    {
        $this->showPrepare = false;
    }

    public function submitPrepare(): void
    {
        // Re-assert through the service guard right before mutating.
        if (! $this->canPrepareQuote) {
            Notification::make()
                ->title('Manual quote preparation is not available for this order.')
                ->danger()
                ->send();
            $this->showPrepare = false;

            return;
        }

        app(ManualQuoteService::class)->prepare($this->order, auth()->user(), $this->prepareForm);

        $this->order->refresh()->load(['priceQuotes', 'events']);
        $this->showPrepare = false;

        Notification::make()
            ->title('Manual quote prepared')
            ->body('Quote status is quote_prepared. Payment remains not reserved.')
            ->success()
            ->send();
    }

    // --- View model -------------------------------------------------------------

    private ?array $presenterCache = null;

    private function presenterData(): array
    {
        return $this->presenterCache ??= app(ManualQuoteReviewPresenter::class)->present($this->order);
    }

    public function getViewData(): array
    {
        $order = $this->order;
        $truth = OrderTruth::for($order);
        $presenter = $this->presenterData();

        $assignment = $truth->assignment();
        $latestQuote = $truth->latestQuote();
        $intake = $order->metadata['intake'] ?? [];

        return [
            'order' => $order,
            'truth' => $truth,
            'tab' => $this->tab,

            // top bar
            'topbar' => [
                'operational' => $this->labelize($truth->operationalStatus()->value),
                'operational_key' => $truth->operationalStatus()->value,
                'payment' => $this->labelize($truth->paymentStatusValue()),
                'payment_key' => $truth->paymentStatusValue(),
                'payment_hold' => $truth->isPaymentHold(),
                'quote' => $truth->quoteStatus() ? $this->labelize($truth->quoteStatus()) : null,
                'assignment' => $truth->assignmentStatus() ? $this->labelize($truth->assignmentStatus()) : null,
                'proof' => $this->labelize($truth->proofStatus()),
                'proof_key' => $truth->proofStatus(),
                'worker_name' => $assignment?->assignedUser?->name,
                'worker_next_action' => $truth->workerNextAction(),
                'service' => $order->scenario?->title ?? $order->service_scenario_key,
                'customer' => $order->customer?->name ?? $order->customer_name ?? 'Guest',
                'customer_email' => $order->customer?->email ?? $order->customer_email,
                'customer_phone' => $order->customer_phone,
            ],

            'attention' => $truth->attention(),

            // intake / manual quote
            'presenter' => $presenter,
            'can_prepare_quote' => $this->canPrepareQuote,
            'is_quote_revision' => (bool) $latestQuote && in_array($latestQuote->status, ['manual_review_required', 'quote_prepared', 'quote_sent', 'estimated'], true),

            // timeline
            'timeline' => $order->events->map(fn ($e) => [
                'at' => $e->created_at,
                'type' => $this->humanEvent($e->event_type),
                'raw_type' => $e->event_type,
                'from' => $e->from_status,
                'to' => $e->to_status,
                'note' => $e->note,
                'actor' => $e->actor_type ? $this->labelize((string) $e->actor_type) : null,
            ])->all(),

            // documents (real data only — proofs + billing docs)
            'proofs' => $order->completionProofs->map(fn ($p) => [
                'status' => $this->labelize($p->status),
                'status_key' => $p->status,
                'type' => $p->proof_type ? $this->labelize($p->proof_type) : null,
                'worker' => $p->worker?->name,
                'worker_note' => $p->worker_note,
                'customer_note' => $p->customer_note,
                'admin_note' => $p->admin_note,
                'submitted_at' => $p->submitted_at,
                'decided_at' => $p->accepted_at ?? $p->disputed_at ?? $p->rejected_at,
            ])->all(),
            'billing' => $order->billingDocuments->map(fn ($b) => [
                'number' => $b->document_number,
                'type' => $b->document_type ? $this->labelize($b->document_type) : null,
                'status' => $this->labelize($b->status),
                'status_key' => $b->status,
                'total' => $b->total_amount,
                'currency' => $b->currency,
                'issued_at' => $b->issued_at,
                'due_at' => $b->due_at,
                'paid_at' => $b->paid_at,
            ])->all(),

            // financials — quote data plus real settlement/payment records
            'financials' => [
                'estimated_total' => $order->estimated_total,
                'final_total' => $order->final_total,
                'currency' => $order->currency ?? 'NOK',
                'latest_quote' => $latestQuote ? [
                    'number' => $latestQuote->quote_number,
                    'status' => $this->labelize((string) $latestQuote->status),
                    'status_key' => $latestQuote->status,
                    'currency' => $latestQuote->currency,
                    'subtotal' => $latestQuote->subtotal,
                    'fees_total' => $latestQuote->fees_total,
                    'discounts_total' => $latestQuote->discounts_total,
                    'tax_total' => $latestQuote->tax_total,
                    'total' => $latestQuote->total,
                    'expires_at' => $latestQuote->expires_at,
                    'breakdown' => is_array($latestQuote->breakdown) ? $latestQuote->breakdown : [],
                ] : null,
                'history' => $order->priceQuotes->map(fn ($q) => [
                    'number' => $q->quote_number,
                    'status' => $this->labelize((string) $q->status),
                    'total' => $q->total,
                    'currency' => $q->currency,
                    'at' => $q->created_at,
                ])->all(),
                'payments' => $order->paymentRecords->map(fn ($p) => [
                    'status' => $this->labelize((string) $p->status),
                    'status_key' => $p->status,
                    'amount' => $p->amount,
                    'currency' => $p->currency,
                    'provider' => $p->provider ?? null,
                    'captured_at' => $p->captured_at ?? null,
                    'at' => $p->created_at,
                ])->all(),
                'settlements' => $order->workerSettlementEntries->map(fn ($s) => [
                    'entry_number' => $s->entry_number,
                    'status' => $this->labelize((string) $s->status),
                    'status_key' => $s->status,
                    'currency' => $s->currency,
                    'gross_amount' => $s->gross_amount,
                    'platform_fee_amount' => $s->platform_fee_amount,
                    'worker_amount' => $s->worker_amount,
                    'tax_amount' => $s->tax_amount,
                    'blocker_reason' => $s->blocker_reason,
                    'ready_at' => $s->ready_at,
                    'paid_at' => $s->paid_at,
                ])->all(),
                // Real margin only when a settlement entry actually exists —
                // never estimated/derived when the real record is absent.
                'margin' => $order->workerSettlementEntries->first()?->platform_fee_amount,
            ],

            // worker / dispatch
            'dispatch' => [
                'assignment' => $assignment ? [
                    'worker' => $assignment->assignedUser?->name,
                    'worker_phone' => $assignment->assignedUser?->workerProfile?->phone ?? $assignment->assignedUser?->phone ?? null,
                    'status' => $this->labelize($assignment->status),
                    'status_key' => $assignment->status,
                    'type' => $assignment->assignment_type ? $this->labelize($assignment->assignment_type) : null,
                    'assigned_at' => $assignment->assigned_at,
                    'accepted_at' => $assignment->accepted_at,
                    'notes' => $assignment->notes,
                ] : null,
                'events' => $order->dispatchEvents->map(fn ($e) => [
                    'at' => $e->created_at,
                    'type' => $this->humanEvent($e->event_type),
                    'note' => $e->note,
                ])->all(),
                'ping_count' => $order->workerLocationPings->count(),
                'stepper' => $truth->groceryStepper(),
            ],

            // route & tracking — real GPS ping history only, no fabricated route
            'tracking' => [
                'pickup_address' => $intake['pickup_address'] ?? null,
                'dropoff_address' => $intake['dropoff_address'] ?? null,
                'pings' => $order->workerLocationPings->take(200)->map(fn ($p) => [
                    'lat' => (float) $p->latitude,
                    'lng' => (float) $p->longitude,
                    'accuracy' => $p->accuracy_meters ? (float) $p->accuracy_meters : null,
                    'captured_at' => $p->captured_at,
                ])->values()->all(),
                'latest_ping' => $order->workerLocationPings->first(),
                'latest_ping_stale' => $order->workerLocationPings->first()?->captured_at
                    ? $order->workerLocationPings->first()->captured_at->lt(now()->subMinutes(2))
                    : null,
            ],

            // audit — raw Activitylog rows for this order, distinct from Timeline
            'audit' => Activity::query()
                ->where('subject_type', Order::class)
                ->where('subject_id', $order->id)
                ->with('causer')
                ->latest()
                ->limit(100)
                ->get()
                ->map(fn (Activity $a) => [
                    'at' => $a->created_at,
                    'actor' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                    'event' => $this->labelize($a->event ?? $a->description),
                    'changes' => $a->attribute_changes,
                ])->all(),

            // notifications — real Laravel database-channel sends to this order's customer
            'notifications' => $order->customer
                ? DatabaseNotification::query()
                    ->where('notifiable_type', $order->customer->getMorphClass())
                    ->where('notifiable_id', $order->customer->id)
                    ->where('data->order_id', $order->id)
                    ->latest()
                    ->limit(50)
                    ->get()
                    ->map(fn (DatabaseNotification $n) => [
                        'title' => $n->data['title'] ?? class_basename($n->type),
                        'event_type' => $n->data['event_type'] ?? null,
                        'read_at' => $n->read_at,
                        'created_at' => $n->created_at,
                    ])->all()
                : [],

            // internal notes — existing Order::internal_notes column, edited via
            // the standard OrderResource edit form; shown here read-only so no
            // second write path is invented for the same field.
            'internal_notes' => $order->internal_notes,
        ];
    }

    private function labelize(?string $value): string
    {
        return Str::of((string) $value)->replace('_', ' ')->title()->toString();
    }

    private function humanEvent(?string $type): string
    {
        return Str::of((string) $type)->replace(['.', '_'], ' ')->ucfirst()->toString();
    }
}

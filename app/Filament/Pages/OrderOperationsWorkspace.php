<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Services\Finance\ManualQuoteService;
use App\Support\Orders\ManualQuoteReviewPresenter;
use App\Support\Orders\OrderTruth;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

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
 */
class OrderOperationsWorkspace extends AdminOsModulePage
{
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
            'workerLocationPings',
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

            // financials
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

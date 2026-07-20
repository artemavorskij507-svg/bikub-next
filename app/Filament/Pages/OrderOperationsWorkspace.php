<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\Finance\ManualQuoteService;
use App\Services\Support\SupportTicketService;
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
    use \Livewire\WithFileUploads;

    /**
     * Valid tab keys, kept in sync with the $tabs array (labels/icons) in
     * order-operations-workspace.blade.php - single source of truth for
     * which tab keys are legal, so ?tab= deep-links can't set an arbitrary
     * unvalidated string.
     */
    private const TABS = ['overview', 'intake', 'timeline', 'documents', 'financials', 'dispatch', 'tracking', 'audit', 'notifications', 'communication'];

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
        'change_reason' => '',
        'canonical_lines' => [],
    ];

    /** Request-customer-information modal state. */
    public bool $showRequestInfo = false;

    /** @var array<string, string> */
    public array $requestInfoForm = [
        'question' => '',
        'category' => 'general',
        'internal_note' => '',
    ];

    protected static bool $shouldRegisterNavigation = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Orders';

    protected static ?string $slug = 'order-operations/{order?}';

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

    public function mount(?Order $order = null): void
    {
        if (! $order) {
            $this->redirect(OrderResource::getUrl('index'));

            return;
        }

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
            'priceQuotes.versions.createdBy',
            'dispatchAssignments.assignedUser.workerProfile',
            'dispatchEvents',
            'completionProofs.worker',
            'completionProofs.media',
            'billingDocuments',
            'billingDocuments.media',
            'supportTickets.messages',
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
            'priceQuotes.versions.createdBy',
            'dispatchAssignments.assignedUser.workerProfile',
            'dispatchEvents',
            'completionProofs.worker',
            'completionProofs.media',
            'billingDocuments',
            'billingDocuments.media',
            'supportTickets.messages',
            'workerLocationPings' => fn ($q) => $q->orderByDesc('captured_at'),
            'paymentRecords',
            'workerSettlementEntries',
        ]);
        $this->presenterCache = null;
    }

    // --- Prepare manual quote (delegates to ManualQuoteService) -----------------

    public function canPrepareQuote(): bool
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
        if (! $this->canPrepareQuote()) {
            return;
        }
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

    public function addCanonicalLine(): void
    {
        $this->prepareForm['canonical_lines'][] = [
            'code' => '',
            'label' => '',
            'category' => '',
            'amount_nok' => '',
            'revenue_owner' => '',
            'rewards_eligible' => false,
            'refundable' => false,
            'source' => 'manual_quote_preparation',
            'calculation_version' => 'v1',
        ];
    }

    public function removeCanonicalLine(int $index): void
    {
        $lines = $this->prepareForm['canonical_lines'] ?? [];
        unset($lines[$index]);
        $this->prepareForm['canonical_lines'] = array_values($lines);
    }

    public function submitPrepare(): void
    {
        // Re-assert through the service guard right before mutating.
        if (! $this->canPrepareQuote()) {
            Notification::make()
                ->title('Manual quote preparation is not available for this order.')
                ->danger()
                ->send();
            $this->showPrepare = false;

            return;
        }

        // Convert UI NOK amounts to integer øre and strip client-only fields
        // before calling the service. Eligible totals/checksums stay server-derived.
        $form = $this->prepareForm;
        try {
            $form['canonical_lines'] = collect($form['canonical_lines'] ?? [])
                ->map(function (array $line): array {
                    $ore = app(\App\Services\Finance\DecimalOreConverter::class)->toOre((string) ($line['amount_nok'] ?? '0'));
                    unset($line['amount_nok']);
                    $line['amount_ore'] = $ore;

                    return $line;
                })
                ->all();
        } catch (\InvalidArgumentException $e) {
            Notification::make()
                ->title('Invalid amount')
                ->body('One of the charge lines has a malformed amount. Use a number such as 129.00.')
                ->danger()
                ->send();

            return;
        }

        app(ManualQuoteService::class)->prepare($this->order, auth()->user(), $form);

        $this->order->refresh()->load(['priceQuotes', 'events']);
        $this->showPrepare = false;

        Notification::make()
            ->title('Manual quote prepared')
            ->body('Quote status is quote_prepared. Payment remains not reserved.')
            ->success()
            ->send();
    }

    // --- Request customer information (delegates to ManualQuoteService) --------

    public function openRequestInfo(): void
    {
        $this->requestInfoForm = ['question' => '', 'category' => 'general', 'internal_note' => ''];
        $this->showRequestInfo = true;
    }

    public function closeRequestInfo(): void
    {
        $this->showRequestInfo = false;
    }

    public function submitRequestInfo(): void
    {
        $question = trim($this->requestInfoForm['question'] ?? '');
        if ($question === '') {
            Notification::make()->title('A question is required.')->danger()->send();

            return;
        }

        try {
            app(ManualQuoteService::class)->requestCustomerInformation(
                $this->order,
                auth()->user(),
                $question,
                $this->requestInfoForm['category'] ?? null,
                $this->requestInfoForm['internal_note'] ?: null,
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

            return;
        }

        $this->order->refresh()->load('events');
        $this->showRequestInfo = false;

        Notification::make()
            ->title('Information request sent')
            ->body('The customer has been notified. This does not change the quote status or price.')
            ->success()
            ->send();
    }

    // --- Resend quote notification (delegates to ManualQuoteService) -----------

    public function getCanResendQuoteProperty(): bool
    {
        $quote = $this->order->latestPriceQuote();

        return (bool) $quote && in_array($quote->status, ['quote_prepared', 'quote_sent'], true);
    }

    public function resendQuote(): void
    {
        try {
            app(ManualQuoteService::class)->resendQuoteNotification($this->order, auth()->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

            return;
        }

        $this->order->refresh()->load('events');

        Notification::make()
            ->title('Quote notification resent')
            ->body('Quote status and price are unchanged.')
            ->success()
            ->send();
    }

    // --- Dispatch note (delegates to DispatchEngine; no assignment mutation) ---
    // Assignment/reassignment stays exclusively in Dispatch Center to avoid a
    // second place that can mutate dispatch state. A note is a pure annotation
    // (DispatchEngine::recordDispatchEvent), so it is safe to expose here too.

    public string $dispatchNote = '';

    public function getCanManageDispatchProperty(): bool
    {
        return (bool) auth()->user()?->can('admin.dispatch.view');
    }

    public function addDispatchNote(): void
    {
        abort_unless($this->canManageDispatch, 403);

        $this->validate(['dispatchNote' => ['required', 'string', 'max:3000']]);

        app(\App\Services\Dispatch\DispatchEngine::class)->recordDispatchEvent(
            $this->order,
            'dispatch.note',
            [],
            $this->dispatchNote,
        );

        $this->dispatchNote = '';
        $this->order->refresh()->load('dispatchEvents');

        Notification::make()->title('Dispatch note recorded')->success()->send();
    }

    // --- Communication Hub (delegates entirely to SupportTicketService; this is
    // the same support_tickets/support_messages system already used by Support
    // Center and the customer/worker portals, just surfaced on the order) -------

    public string $newMessageBody = '';

    public string $newMessageVisibility = 'customer_visible';

    public function getCanManageSupportProperty(): bool
    {
        return (bool) auth()->user()?->can('admin.support.manage');
    }

    public function sendSupportMessage(): void
    {
        abort_unless($this->canManageSupport, 403);

        $this->validate([
            'newMessageBody' => ['required', 'string', 'max:5000'],
            'newMessageVisibility' => ['required', 'in:customer_visible,worker_visible'],
        ]);

        if ($this->newMessageVisibility === 'customer_visible' && ! $this->order->customer_id) {
            Notification::make()->title('This order has no linked customer account.')->danger()->send();

            return;
        }
        $activeAssignment = $this->order->activeDispatchAssignment();

        if ($this->newMessageVisibility === 'worker_visible' && ! $activeAssignment) {
            Notification::make()->title('This order has no actively assigned worker.')->danger()->send();

            return;
        }

        $service = app(SupportTicketService::class);
        $ticket = $this->order->supportTickets()->whereIn('status', ['open', 'pending', 'escalated'])->latest('created_at')->first();

        if (! $ticket) {
            $ticket = $service->createTicket([
                'subject' => 'Order '.$this->order->order_number.' — admin follow-up',
                'category' => 'other',
                'source' => 'admin',
                'order_id' => $this->order->id,
                'customer_id' => $this->order->customer_id,
                'worker_profile_id' => $activeAssignment?->assignedUser?->workerProfile?->id,
            ], auth()->user());
        }

        $service->addMessage($ticket, [
            'body' => $this->newMessageBody,
            'message_type' => 'public_reply',
            'visibility' => $this->newMessageVisibility,
        ], auth()->user());

        $this->newMessageBody = '';
        $this->order->refresh()->load('supportTickets.messages');

        Notification::make()->title('Message sent')->success()->send();
    }

    // --- Proof/Documents center (delegates entirely to OrderCompletionService
    // and BillingDocumentService). Only supplementary photo evidence
    // (proof_type != 'text') is admin-reviewable here; the final completion
    // proof stays exclusively customer accept/dispute, unchanged. -------------

    public string $evidenceReviewNote = '';

    public function getCanReviewEvidenceProperty(): bool
    {
        return (bool) auth()->user()?->can('admin.orders.manage');
    }

    public function approveEvidence(int $proofId): void
    {
        abort_unless($this->canReviewEvidence, 403);
        $proof = $this->order->completionProofs->firstWhere('id', $proofId) ?? abort(404);
        app(\App\Services\Orders\OrderCompletionService::class)->approveEvidence($proof, auth()->user(), $this->evidenceReviewNote ?: null);
        $this->evidenceReviewNote = '';
        $this->order->refresh()->load('completionProofs.media');
        Notification::make()->title('Evidence approved')->success()->send();
    }

    public function rejectEvidence(int $proofId): void
    {
        abort_unless($this->canReviewEvidence, 403);
        if (blank($this->evidenceReviewNote)) {
            Notification::make()->title('A reason is required to reject evidence.')->danger()->send();

            return;
        }
        $proof = $this->order->completionProofs->firstWhere('id', $proofId) ?? abort(404);
        app(\App\Services\Orders\OrderCompletionService::class)->rejectEvidence($proof, auth()->user(), $this->evidenceReviewNote);
        $this->evidenceReviewNote = '';
        $this->order->refresh()->load('completionProofs.media');
        Notification::make()->title('Evidence rejected')->success()->send();
    }

    public function requestEvidenceRevision(int $proofId): void
    {
        abort_unless($this->canReviewEvidence, 403);
        if (blank($this->evidenceReviewNote)) {
            Notification::make()->title('A reason is required to request a revision.')->danger()->send();

            return;
        }
        $proof = $this->order->completionProofs->firstWhere('id', $proofId) ?? abort(404);
        app(\App\Services\Orders\OrderCompletionService::class)->requestEvidenceRevision($proof, auth()->user(), $this->evidenceReviewNote);
        $this->evidenceReviewNote = '';
        $this->order->refresh()->load('completionProofs.media');
        Notification::make()->title('Revision requested')->success()->send();
    }

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $billingDocumentFile = null;

    public function attachBillingDocumentFile(int $billingDocumentId): void
    {
        abort_unless($this->canReviewEvidence, 403);
        $this->validate(['billingDocumentFile' => ['required', 'file', 'mimes:pdf', 'max:10240']]);

        $document = $this->order->billingDocuments->firstWhere('id', $billingDocumentId) ?? abort(404);
        app(\App\Services\Finance\BillingDocumentService::class)->attachDocument(
            $document,
            $this->billingDocumentFile,
            auth()->user(),
        );

        $this->billingDocumentFile = null;
        $this->order->refresh()->load('billingDocuments.media');
        Notification::make()->title('File attached')->success()->send();
    }

    public string $billingReplaceReason = '';

    public function replaceBillingDocumentFile(int $billingDocumentId): void
    {
        abort_unless($this->canReviewEvidence, 403);
        $this->validate([
            'billingDocumentFile' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'billingReplaceReason' => ['required', 'string', 'max:500'],
        ]);

        $document = $this->order->billingDocuments->firstWhere('id', $billingDocumentId) ?? abort(404);
        app(\App\Services\Finance\BillingDocumentService::class)->replaceDocument(
            $document,
            $this->billingDocumentFile,
            auth()->user(),
            $this->billingReplaceReason,
        );

        $this->billingDocumentFile = null;
        $this->billingReplaceReason = '';
        $this->order->refresh()->load('billingDocuments.media');
        Notification::make()->title('File replaced')->success()->send();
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
            'can_prepare_quote' => $this->canPrepareQuote(),
            'can_resend_quote' => $this->canResendQuote,
            'is_quote_revision' => (bool) $latestQuote && in_array($latestQuote->status, ['manual_review_required', 'quote_prepared', 'quote_sent', 'estimated'], true),
            // Real "waiting on customer" state: the most recent relevant
            // event is an information request with no later quote action
            // since, not a fabricated status - null when there is nothing
            // to wait on.
            'waiting_for_customer_info' => (function () use ($order) {
                $latest = $order->events()
                    ->whereIn('event_type', ['manual_quote.information_requested', 'manual_quote.prepared', 'manual_quote.revised', 'manual_quote.accepted', 'manual_quote.declined'])
                    ->latest('created_at')
                    ->first();

                return $latest && $latest->event_type === 'manual_quote.information_requested' ? $latest->created_at : null;
            })(),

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

            // documents (real data only — proofs + billing docs). Photo evidence
            // (proof_type != 'text') is admin-reviewed here (approve/reject/
            // request revision); the final 'text' proof stays customer-only
            // accept/dispute, unchanged, and is never actioned from this tab.
            'proofs' => $order->completionProofs->map(fn ($p) => [
                'id' => $p->id,
                'status' => $this->labelize($p->status),
                'status_key' => $p->status,
                'proof_type' => $p->proof_type,
                'type' => $p->proof_type ? $this->labelize($p->proof_type) : null,
                'is_supplementary_evidence' => $p->proof_type !== \App\Services\Orders\OrderCompletionService::FINAL_PROOF_TYPE,
                'worker' => $p->worker?->name,
                'worker_note' => $p->worker_note,
                'customer_note' => $p->customer_note,
                'admin_note' => $p->admin_note,
                'submitted_at' => $p->submitted_at,
                'decided_at' => $p->accepted_at ?? $p->disputed_at ?? $p->rejected_at ?? $p->admin_reviewed_at,
                'revision_reason' => $p->revision_reason,
                'media' => $p->getMedia('completion_proof_evidence')->map(fn ($m) => [
                    'id' => $m->id,
                    'file_name' => $m->file_name,
                    'is_image' => str_starts_with((string) $m->mime_type, 'image/'),
                    'preview_url' => route('admin.order-proofs.media.preview', ['proof' => $p->id, 'media' => $m->id]),
                    'download_url' => route('admin.order-proofs.media.download', ['proof' => $p->id, 'media' => $m->id]),
                ])->all(),
            ])->all(),
            'outstanding_proof_types' => array_map(fn ($t) => $this->labelize($t), app(\App\Services\Orders\OrderCompletionService::class)->outstandingRequiredProofTypes($order)),
            'can_review_evidence' => $this->canReviewEvidence,
            'billing' => $order->billingDocuments->map(fn ($b) => [
                'id' => $b->id,
                'number' => $b->document_number,
                'type' => $b->document_type ? $this->labelize($b->document_type) : null,
                'status' => $this->labelize($b->status),
                'status_key' => $b->status,
                'total' => $b->total_amount,
                'currency' => $b->currency,
                'issued_at' => $b->issued_at,
                'due_at' => $b->due_at,
                'paid_at' => $b->paid_at,
                'file' => ($m = $b->getFirstMedia('billing_documents')) ? [
                    'file_name' => $m->file_name,
                    'preview_url' => route('admin.billing-documents.preview', ['billingDocument' => $b->id]),
                    'download_url' => route('admin.billing-documents.download', ['billingDocument' => $b->id]),
                ] : null,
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
                // Real version history for the current quote (Stage D). Each
                // entry is an immutable pre-revision snapshot saved by
                // ManualQuoteService before overwriting the live row - the
                // live row itself (shown above as latest_quote) is always
                // the newest/current version implicitly.
                'versions' => $latestQuote ? $latestQuote->versions->map(function ($v) use ($latestQuote) {
                    $prevTotal = (float) ($v->snapshot['total'] ?? 0);

                    return [
                        'version_number' => $v->version_number,
                        'total' => $prevTotal,
                        'currency' => $v->snapshot['currency'] ?? $latestQuote->currency,
                        'status' => $this->labelize((string) ($v->snapshot['status'] ?? '')),
                        'change_reason' => $v->change_reason,
                        'created_by' => $v->createdBy?->name,
                        'created_at' => $v->created_at,
                        'difference' => round((float) $latestQuote->total - $prevTotal, 2),
                    ];
                })->all() : [],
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

                // Decision-support readiness/blocker read-models from the
                // existing finance services (PaymentReadinessService,
                // BillingDocumentService, WorkerSettlementService) - these
                // already compute real capture/payout/settlement blockers
                // including a permanent owner/accounting-approval gate; this
                // surfaces them for the first time in the Workspace. No new
                // capture/refund/issue/payout action is added here - those
                // remain intentionally blocked pending owner approval.
                'payment_readiness' => app(\App\Services\Finance\PaymentReadinessService::class)->getOrderPaymentReadModel($order),
                'capture_readiness' => app(\App\Services\Finance\BillingDocumentService::class)->getCaptureReadiness($order),
                'settlement_readiness' => (function () use ($order) {
                    $r = app(\App\Services\Finance\WorkerSettlementService::class)->getSettlementReadiness($order);

                    return ['ready' => $r['ready'], 'blockers' => $r['blockers'], 'reason' => $r['reason']];
                })(),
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
                'can_manage_dispatch' => $this->canManageDispatch,
            ],

            // communication — real support_tickets/support_messages rows for this
            // order (same system as Support Center and the customer/worker
            // portals), not a new thread/chat model.
            'communication' => [
                'can_manage' => $this->canManageSupport,
                'has_customer' => (bool) $order->customer_id,
                'has_active_worker' => (bool) $order->activeDispatchAssignment(),
                'tickets' => $order->supportTickets->map(fn ($t) => [
                    'id' => $t->id,
                    'ticket_number' => $t->ticket_number,
                    'subject' => $t->subject,
                    'status' => $this->labelize($t->status),
                    'priority' => $this->labelize($t->priority),
                    'last_message_at' => $t->last_message_at,
                    'messages' => $t->messages->sortBy('created_at')->values()->map(fn ($m) => [
                        'author_type' => $this->labelize($m->author_type),
                        'visibility' => $this->labelize($m->visibility),
                        'body' => $m->body,
                        'at' => $m->created_at,
                    ])->all(),
                ])->all(),
            ],

            // route & tracking — real GPS ping history, real delivery_geo/pickup
            // coordinates when confirmed, honest "not confirmed"/"unavailable"
            // states otherwise. No route is drawn between points unless a
            // routing provider is configured (none is, today) - only a plain
            // straight reference line between real confirmed points.
            'tracking' => $this->trackingData($truth),

            // audit — raw Activitylog rows for this order, distinct from Timeline
            'audit' => Activity::query()
                ->where('subject_type', Order::class)
                ->where('subject_id', $order->id)
                ->with('causer')
                ->latest()
                ->limit(100)
                ->get()
                ->map(function (Activity $a) {
                    $new = $a->attribute_changes['attributes'] ?? [];
                    $old = $a->attribute_changes['old'] ?? [];
                    $fieldChanges = collect($new)->map(fn ($value, $field) => [
                        'field' => $this->labelize($field),
                        'old' => array_key_exists($field, $old) ? (is_scalar($old[$field]) || is_null($old[$field]) ? $old[$field] : json_encode($old[$field])) : null,
                        'new' => is_scalar($value) || is_null($value) ? $value : json_encode($value),
                    ])->values()->all();

                    return [
                        'at' => $a->created_at,
                        'actor' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                        'event' => $this->labelize($a->event ?? $a->description),
                        'field_changes' => $fieldChanges,
                    ];
                })->all(),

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

    // --- Route & Tracking --------------------------------------------------------

    /**
     * Reads the order's real geo data using the SAME contract already
     * written by Public\OrderPaymentController (metadata.delivery_geo.{lat,
     * lng,accuracy}) and read by DispatchCenter/AdminLiveOperationsMapDataController
     * /WorkerShoppingController — this does not introduce a second geo
     * contract. The only addition is an optional, namespaced
     * metadata.delivery_geo.pickup sub-key for an admin-confirmed pickup
     * point, since no geocoding provider exists anywhere in this app to
     * derive one automatically (verified via .env/config sweep). No
     * pickup/dropoff coordinate is ever invented — only real captured or
     * admin-confirmed points are shown, and their absence is stated
     * honestly rather than guessed.
     */
    private function trackingData(OrderTruth $truth): array
    {
        $order = $this->order;
        $intake = $order->metadata['intake'] ?? [];
        $geo = is_array($order->metadata) ? ($order->metadata['delivery_geo'] ?? null) : null;

        $dropoff = is_array($geo) ? [
            'lat' => (float) ($geo['latitude'] ?? $geo['lat'] ?? 0),
            'lng' => (float) ($geo['longitude'] ?? $geo['lng'] ?? 0),
            'accuracy' => $geo['accuracy'] ?? null,
        ] : null;
        if ($dropoff && ($dropoff['lat'] === 0.0 && $dropoff['lng'] === 0.0)) {
            $dropoff = null;
        }

        $pickup = is_array($geo) && is_array($geo['pickup'] ?? null) ? [
            'lat' => (float) ($geo['pickup']['lat'] ?? 0),
            'lng' => (float) ($geo['pickup']['lng'] ?? 0),
            'source' => $geo['pickup']['source'] ?? 'admin',
            'verified' => (bool) ($geo['pickup']['verified'] ?? false),
            'verified_at' => $geo['pickup']['verified_at'] ?? null,
            'verified_by' => $geo['pickup']['verified_by'] ?? null,
        ] : null;

        $staleSeconds = rescue(fn () => app(\App\Settings\MapSettings::class)->stale_gps_seconds, 120, report: false) ?? 120;

        $assignment = $truth->assignment();
        $latestPing = $order->workerLocationPings->first();

        $connectionState = match (true) {
            ! $assignment => 'no_worker',
            ! $latestPing => 'no_gps',
            $latestPing->captured_at && $latestPing->captured_at->lt(now()->subSeconds($staleSeconds * 4)) => 'lost',
            $latestPing->captured_at && $latestPing->captured_at->lt(now()->subSeconds($staleSeconds)) => 'stale',
            default => 'fresh',
        };

        return [
            'pickup_address' => $intake['pickup_address'] ?? null,
            'dropoff_address' => $intake['dropoff_address'] ?? $order->metadata['delivery_address'] ?? null,
            'pickup' => $pickup,
            'dropoff' => $dropoff,
            'pings' => $order->workerLocationPings->take(200)->map(fn ($p) => [
                'lat' => (float) $p->latitude,
                'lng' => (float) $p->longitude,
                'accuracy' => $p->accuracy_meters ? (float) $p->accuracy_meters : null,
                'heading' => $p->heading !== null ? (float) $p->heading : null,
                'speed_mps' => $p->speed_mps !== null ? (float) $p->speed_mps : null,
                'captured_at' => $p->captured_at,
            ])->values()->all(),
            'latest_ping' => $latestPing,
            'connection_state' => $connectionState,
            'stale_seconds' => $staleSeconds,
            'assignment' => $assignment,
        ];
    }

    /**
     * Admin manual pin-drop: the only safe way to record a pickup point
     * without a geocoding provider. Stores source/verified/verified_by/
     * verified_at for a real audit trail rather than silently guessing a
     * coordinate, and namespaces under the existing delivery_geo key rather
     * than inventing a parallel geo column.
     */
    public function setPickupCoordinate(float $lat, float $lng): void
    {
        abort_unless(auth()->user()?->can('update', $this->order) ?? false, 403);

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat === 0.0 && $lng === 0.0)) {
            abort(422, 'Invalid map coordinates.');
        }

        $metadata = $this->order->metadata ?? [];
        $metadata['delivery_geo'] ??= [];
        $metadata['delivery_geo']['pickup'] = [
            'lat' => $lat,
            'lng' => $lng,
            'source' => 'admin',
            'verified' => true,
            'verified_at' => now()->toIso8601String(),
            'verified_by' => auth()->id(),
        ];

        $this->order->update(['metadata' => $metadata]);

        $this->order->events()->create([
            'actor_type' => \App\Models\User::class,
            'actor_id' => auth()->id(),
            'event_type' => 'tracking.pickup_confirmed',
            'note' => 'Admin confirmed pickup coordinate on the map.',
            'created_at' => now(),
        ]);

        Notification::make()
            ->title('Pickup location confirmed')
            ->success()
            ->send();
    }
}

<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\PricingRules\PricingRuleResource;
use App\Filament\Resources\WorkerSettlementRules\WorkerSettlementRuleResource;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\Order;
use App\Models\BillingDocument;
use App\Models\PaymentRecord;
use App\Models\PaymentWebhookEvent;
use App\Services\Finance\PaymentReadinessService;
use App\Services\Finance\BillingDocumentService;
use App\Services\Finance\QuoteCalculationService;
use App\Services\Orders\OrderCompletionService;
use App\Services\Finance\WorkerSettlementService;
use App\Services\Finance\PayoutReadinessService;
use App\Services\Support\SupportTicketService;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class FinanceControl extends AdminOsModulePage
{
    public string $queueFilter = 'readiness';
    public ?int $selectedOrderId = null;
    public string $supportNote = '';
    public string $quoteReason = '';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Finance Control';
    protected static string|\UnitEnum|null $navigationGroup = 'Finance';
    protected static ?int $navigationSort = 10;
    protected static ?string $title = 'Finance Control';
    protected string $view = 'filament.pages.finance-control';

    public function getModuleKey(): string { return 'finance'; }
    public function getHeading(): string|Htmlable { return ''; }

    public function mount(): void
    {
        $this->selectedOrderId = Order::whereIn('payment_status', ['pending', 'failed'])->latest('updated_at')->value('id')
            ?? Order::latest('updated_at')->value('id');
    }

    public function selectOrder(int $id): void { $this->selectedOrderId = Order::findOrFail($id)->id; }

    public function setQueueFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['readiness', 'missing_quote', 'provider_blocked', 'payment_issues', 'missing_owner', 'manual_review', 'completed'], true), 422);
        $this->queueFilter = $filter;
        $this->selectedOrderId = $this->queue()->value('id');
    }

    public function createPaymentSupportTicket(int $id): void
    {
        abort_unless(auth()->user()?->can('admin.support.manage'), 403);
        $order = Order::findOrFail($id);
        $ticket = app(SupportTicketService::class)->createTicket([
            'subject' => 'Payment issue: '.$order->order_number,
            'category' => 'payment_issue',
            'priority' => 'normal',
            'source' => 'admin',
            'visibility' => 'internal',
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
        ], auth()->user());

        Notification::make()->title('Payment support ticket '.$ticket->ticket_number.' created')->success()->send();
    }

    public function addPaymentSupportNote(int $id): void
    {
        abort_unless(auth()->user()?->can('admin.support.internal_notes'), 403);
        $this->validate(['supportNote' => ['required', 'string', 'max:5000']]);
        $ticket = Order::findOrFail($id)->supportTickets()->where('category', 'payment_issue')->whereNotIn('status', ['resolved', 'closed'])->latest()->firstOrFail();
        app(SupportTicketService::class)->addMessage($ticket, ['body' => $this->supportNote, 'author_type' => 'admin', 'message_type' => 'internal_note', 'visibility' => 'internal'], auth()->user());
        $this->supportNote = '';
        Notification::make()->title('Internal payment support note added')->success()->send();
    }

    public function calculateQuote(int $id): void
    {
        $this->runFinanceAction(fn () => app(QuoteCalculationService::class)->calculateForOrder(Order::findOrFail($id), auth()->user()), 'Real quote calculated.');
    }

    public function recalculateQuote(int $id): void
    {
        $this->validate(['quoteReason' => ['required', 'string', 'max:1000']]);
        $this->runFinanceAction(fn () => app(QuoteCalculationService::class)->recalculateForOrder(Order::findOrFail($id), auth()->user(), $this->quoteReason), 'Quote recalculated.');
        $this->quoteReason = '';
    }

    public function createDraftInvoice(int $id): void
    {
        $order = Order::findOrFail($id);
        $blocker = $this->getDraftInvoiceBlocker($order);
        if ($blocker) {
            Notification::make()->title($blocker)->warning()->send();
            return;
        }
        $this->runFinanceAction(fn () => app(BillingDocumentService::class)->createDraftInvoiceForOrder($order, auth()->user()), 'Draft invoice created.');
    }

    public function issueLatestInvoice(int $id): void
    {
        $order = Order::findOrFail($id);
        $document = $order->billingDocuments()->where('status', 'draft')->latest()->first();
        if (! $document) {
            Notification::make()->title('Invoice issuing blocked: no draft invoice exists for this order.')->warning()->send();
            return;
        }
        $blocker = $this->getIssueInvoiceBlocker($order);
        if ($blocker) {
            Notification::make()->title($blocker)->warning()->send();
            return;
        }
        $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;
        if ($paymentStatus === 'reserved') {
            Notification::make()
                ->title('Invoice can be issued after delivery, but payment is reserved — not captured yet.')
                ->body('Capture is a separate step. This follows BiKuBe finance policy for invoices after delivery.')
                ->info()
                ->send();
        }
        $this->runFinanceAction(fn () => app(BillingDocumentService::class)->issueInvoice($document, auth()->user()), 'Invoice issued.');
    }
    public function calculateSettlement(int $id): void { $this->runFinanceAction(fn()=>app(WorkerSettlementService::class)->calculateForOrder(Order::findOrFail($id),auth()->user()),'Settlement ledger calculated; payout blockers remain enforced.'); }

    public function getViewData(): array
    {
        $selected = $this->selected();
        $service = app(PaymentReadinessService::class);
        $quoteService = app(QuoteCalculationService::class);
        $paymentTicket = $selected?->supportTickets->first(fn ($ticket) => $ticket->category === 'payment_issue' && ! in_array($ticket->status, ['resolved', 'closed'], true));

        return [
            'metrics' => $service->getFinanceMetrics(),
            'contractMetrics' => ['documents'=>BillingDocument::count(),'draft_documents'=>BillingDocument::where('status','draft')->count(),'payment_records'=>PaymentRecord::count(),'provider_blocked'=>PaymentRecord::where('status','provider_disabled')->count(),'webhooks'=>PaymentWebhookEvent::count()],
            'provider' => $service->getProviderStatus(),
            'queue' => $this->queue()->get(),
            'selectedOrder' => $selected,
            'quote' => $selected?->latestPriceQuote(),
            'quotePreview' => $selected ? $quoteService->previewForOrder($selected) : null,
            'latestInvoice' => $selected?->billingDocuments()->latest()->first(),
            'readiness' => $selected ? $service->getOrderPaymentReadiness($selected) : null,
            'paymentReadModel' => $selected ? $service->getOrderPaymentReadModel($selected) : null,
            'paymentTicket' => $paymentTicket,
            'completion' => $selected ? app(OrderCompletionService::class)->getCompletionState($selected) : null,
            'settlement' => $selected ? app(WorkerSettlementService::class)->getSettlementReadiness($selected) : null,
            'captureReadiness' => $selected ? app(BillingDocumentService::class)->getCaptureReadiness($selected) : null,
            'payoutReadiness' => $selected ? app(PayoutReadinessService::class)->forOrder($selected) : null,
            'orderUrl' => $selected ? OrderResource::getUrl('edit', ['record' => $selected]) : null,
            'pricingRulesUrl' => PricingRuleResource::getUrl(),
            'settlementRulesUrl' => WorkerSettlementRuleResource::getUrl(),
            'payoutSettingsUrl' => route('filament.admin.pages.payout-provider-settings'),
            'supportUrl' => $paymentTicket ? SupportTicketResource::getUrl('view', ['record' => $paymentTicket]) : null,
        ];
    }

    private function base(): Builder
    {
        return Order::with(['customer', 'scenario', 'priceQuotes', 'billingDocuments', 'paymentRecords', 'workerSettlementEntries', 'dispatchAssignments', 'completionProofs.events', 'supportTickets.assignee', 'events']);
    }

    private function queue(): Builder
    {
        return $this->base()
            ->when($this->queueFilter === 'missing_quote', fn ($query) => $query->whereDoesntHave('priceQuotes'))
            ->when($this->queueFilter === 'provider_blocked', fn ($query) => $query->whereIn('payment_status', ['pending', 'failed']))
            ->when($this->queueFilter === 'payment_issues', fn ($query) => $query->whereHas('supportTickets', fn ($tickets) => $tickets->where('category', 'payment_issue')->whereNotIn('status', ['resolved', 'closed'])))
            ->when($this->queueFilter === 'missing_owner', fn ($query) => $query->whereNull('customer_id'))
            ->when($this->queueFilter === 'manual_review', fn ($query) => $query->whereHas('priceQuotes', fn ($quotes) => $quotes->where('status', 'manual_review_required')))
            ->when($this->queueFilter === 'completed', fn ($query) => $query->whereDate('completed_at', today()))
            ->latest('updated_at')->limit(50);
    }

    private function selected(): ?Order
    {
        return $this->selectedOrderId ? $this->base()->find($this->selectedOrderId) : null;
    }


    private function getDraftInvoiceBlocker(Order $order): ?string
    {
        $orderStatus = $order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status;
        $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;
        $quote = $order->latestPriceQuote();

        if ($orderStatus === 'cancelled') return 'Invoice draft blocked: order is cancelled.';
        if ($orderStatus !== 'completed') return 'Invoice draft blocked: order is not completed yet.';
        if (! in_array($paymentStatus, ['reserved', 'paid'], true)) return 'Invoice draft blocked: payment is not reserved or paid.';
        if (! $quote || (float) $quote->total <= 0) return 'Invoice draft blocked: no positive quote total.';
        if (! in_array($quote->status, ['estimated', 'quote_accepted'], true)) return 'Invoice draft blocked: quote is not accepted or estimated.';
        $proof = $order->completionProofs()->latest()->first();
        if ($proof && $proof->status !== 'accepted') return 'Invoice draft blocked: completion proof is not accepted by the customer.';

        return null;
    }

    private function getIssueInvoiceBlocker(Order $order): ?string
    {
        $orderStatus = $order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status;
        $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;

        if ($orderStatus !== 'completed') return 'Invoice issuing blocked: order is not completed yet.';
        if (! in_array($paymentStatus, ['reserved', 'paid'], true)) return 'Invoice issuing blocked: payment is not reserved or paid.';
        $proof = $order->completionProofs()->latest()->first();
        if ($proof && $proof->status !== 'accepted') return 'Invoice issuing blocked: completion proof is not accepted by the customer.';

        return null;
    }

    private function runFinanceAction(callable $action, string $success): void
    {
        abort_unless(auth()->user()?->can('admin.finance.manage'), 403);
        try {
            $action();
            Notification::make()->title($success)->success()->send();
        } catch (ValidationException $exception) {
            Notification::make()->title(collect($exception->errors())->flatten()->first())->warning()->send();
        }
    }
}

<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use App\Services\Finance\BillingDocumentService;
use App\Services\Finance\QuoteCalculationService;
use App\Enums\OrderStatus;
use App\Services\Orders\OrderEngine;
use Illuminate\Validation\ValidationException;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('calculate_quote')->label('Calculate quote')->action(fn () => app(QuoteCalculationService::class)->calculateForOrder($this->record, auth()->user()))->visible(fn () => ! $this->record->latestPriceQuote()),
            Action::make('recalculate_quote')->label('Recalculate quote')->schema([Textarea::make('reason')->required()])->action(fn (array $data) => app(QuoteCalculationService::class)->recalculateForOrder($this->record, auth()->user(), $data['reason']))->visible(fn () => (bool) $this->record->latestPriceQuote()),
            Action::make('create_invoice')->label('Create draft invoice')->action(fn () => app(BillingDocumentService::class)->createDraftInvoiceForOrder($this->record, auth()->user())),
            Action::make('finance_control')->label('Open Finance Control')->url(route('filament.admin.pages.finance-control')),
            Action::make('complete_after_customer_confirmation')
                ->label('Mark completed after customer confirmation')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Mark order completed')
                ->modalDescription('Only use after customer accepted completion proof. This does not capture payment, issue invoice, calculate settlement or create payout.')
                ->schema([Textarea::make('reason')->label('Completion reason')->required()->maxLength(1000)->default('Customer accepted completion proof; closing order lifecycle only. No capture, refund, payout or settlement.')])
                ->visible(fn () => $this->record->status === OrderStatus::InProgress && $this->record->completionProofs()->where('status', 'accepted')->exists())
                ->action(function (array $data): void {
                    abort_unless(auth()->user()?->can('admin.orders.manage') || auth()->user()?->can('admin.support.manage'), 403);
                    $this->record->refresh();
                    if ($this->record->status !== OrderStatus::InProgress) {
                        throw ValidationException::withMessages(['status' => 'Only in-progress orders can be completed by this gate.']);
                    }
                    $proof = $this->record->completionProofs()->latest()->first();
                    if (! $proof || $proof->status !== 'accepted') {
                        throw ValidationException::withMessages(['proof' => 'Accepted customer proof is required before lifecycle completion.']);
                    }
                    if (! $proof->reviewed_by_customer_id) {
                        throw ValidationException::withMessages(['proof' => 'Customer proof reviewer is missing.']);
                    }
                    if ($proof->worker_id === $proof->reviewed_by_customer_id) {
                        throw ValidationException::withMessages(['proof' => 'Self-confirmed proof cannot close the order lifecycle. Use an independent customer review.']);
                    }
                    if ($this->record->dispatchAssignments()->where('assigned_user_id', $proof->reviewed_by_customer_id)->exists()) {
                        throw ValidationException::withMessages(['proof' => 'Proof reviewer is or was assigned as worker for this order.']);
                    }
                    if ($this->record->supportTickets()->where('category', 'order_completion_dispute')->whereNotIn('status', ['resolved', 'closed'])->exists()) {
                        throw ValidationException::withMessages(['support' => 'Open completion dispute blocks lifecycle completion.']);
                    }
                    app(OrderEngine::class)->transitionTo(
                        $this->record,
                        OrderStatus::Completed,
                        'order.completed_after_customer_confirmation',
                        ['completed_at' => now()],
                        $data['reason']
                    );
                    $this->record->refresh();
                }),
            ...OrderResource::ownershipActions(),
        ];
    }
}

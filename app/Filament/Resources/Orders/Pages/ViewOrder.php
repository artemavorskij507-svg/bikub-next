<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use App\Services\Finance\QuoteCalculationService;
use App\Enums\OrderStatus;
use App\Services\Orders\OrderOperationalCompletionService;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('calculate_quote')->label('Calculate quote')->action(fn () => app(QuoteCalculationService::class)->calculateForOrder($this->record, auth()->user()))->visible(fn () => ! $this->record->latestPriceQuote()),
            Action::make('recalculate_quote')->label('Recalculate quote')->schema([Textarea::make('reason')->required()])->action(fn (array $data) => app(QuoteCalculationService::class)->recalculateForOrder($this->record, auth()->user(), $data['reason']))->visible(fn () => (bool) $this->record->latestPriceQuote()),
            Action::make('invoice_blocked')->label('Invoice blocked in UAT')->disabled()->tooltip('Invoice creation requires a separate owner-approved finance slice.'),
            Action::make('finance_control')->label('Open Finance Control')->url(route('filament.admin.pages.finance-control')),
            Action::make('operational_completion')
                ->label('Mark operationally completed')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Mark operational work completed')
                ->modalDescription('A submitted completion proof is required. Customer confirmation remains a separate customer action.')
                ->schema([Textarea::make('reason')->label('Completion reason')->required()->maxLength(1000)])
                ->visible(fn () => $this->record->status === OrderStatus::InProgress
                    && $this->record->completionProofs()->where('status', 'submitted')->exists()
                    && (auth()->user()?->can('admin.orders.manage') || auth()->user()?->can('admin.support.manage')))
                ->action(function (array $data): void {
                    $actor = auth()->user();
                    abort_unless($actor && ($actor->can('admin.orders.manage') || $actor->can('admin.support.manage')), 403);
                    $this->record = app(OrderOperationalCompletionService::class)
                        ->completeAsAdmin($actor, $this->record, $data['reason']);
                }),
            ...OrderResource::ownershipActions(),
        ];
    }
}

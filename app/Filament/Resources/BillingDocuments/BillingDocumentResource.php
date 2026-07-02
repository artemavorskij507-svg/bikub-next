<?php

namespace App\Filament\Resources\BillingDocuments;

use App\Filament\Resources\BillingDocuments\Pages\ListBillingDocuments;
use App\Models\BillingDocument;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BillingDocumentResource extends Resource
{
    protected static ?string $model = BillingDocument::class;
    protected static string|\UnitEnum|null $navigationGroup = 'Finance';
    protected static ?string $navigationLabel = 'Billing Documents';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('admin.billing.view') ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->persistFiltersInSession()
            ->persistSortInSession()
            ->persistSearchInSession()
            ->persistColumnSearchesInSession()
            ->persistColumnsInSession()
            ->columns([
                TextColumn::make('document_number')->label('Document')->searchable()->weight('bold'),
                TextColumn::make('document_type')->label('Type')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('order.order_number')->label('Order')->searchable(),
                TextColumn::make('customer.name')->label('Customer')->placeholder('Customer not linked'),
                TextColumn::make('total_amount')->label('Total')->money(fn (?BillingDocument $record): string => $record?->currency ?: 'NOK'),
                TextColumn::make('safe_next_action')
                    ->label('Next safe action')
                    ->state(fn (BillingDocument $record): string => match ($record->status) {
                        'draft' => 'Observe only — invoice issue blocked in V1 UAT',
                        'issued' => 'Issued record — no capture/payout from this table',
                        'paid' => 'Paid record — payout still separate',
                        'void', 'cancelled' => 'Closed document',
                        default => 'Finance review required',
                    })
                    ->badge()
                    ->color(fn (BillingDocument $record): string => $record->status === 'draft' ? 'warning' : 'gray'),
                TextColumn::make('issued_at')->dateTime()->placeholder('Not issued'),
                TextColumn::make('created_at')->dateTime(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBillingDocuments::route('/')];
    }
}

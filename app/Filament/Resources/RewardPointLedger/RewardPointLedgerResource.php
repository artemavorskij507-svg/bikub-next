<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardPointLedger;

use App\Filament\Resources\RewardPointLedger\Pages\ListRewardPointLedgers;
use App\Models\RewardPointLedger;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * R3C3 — read-only admin view for the immutable loyalty point ledger.
 * No mutations. Every row is an append-only audit of point changes.
 */
class RewardPointLedgerResource extends Resource
{
    protected static ?string $model = RewardPointLedger::class;

    // Explicit slug: Filament auto-generates a doubled slug
    // (reward-point-ledger/reward-point-ledgers) from the class + List page name.
    protected static ?string $slug = 'reward-point-ledger';

    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    public static function canAccess(): bool
    {
        return Auth::user()?->hasAnyRole(['owner', 'admin', 'support', 'security_manager']) ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('uuid')->label('UUID')->limit(12)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')->label('User')->searchable()->sortable(),
                TextColumn::make('entry_type')->badge()->label('Type'),
                TextColumn::make('points_delta')->label('Delta')->sortable(),
                TextColumn::make('balance_after')->label('Balance after')->sortable(),
                TextColumn::make('source_type')->label('Source')->toggleable(),
                TextColumn::make('reason')->label('Reason')->limit(40)->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('entry_type')->options([
                    'earn' => 'Earn',
                    'adjust' => 'Adjust',
                    'expire' => 'Expire',
                    'debit' => 'Debit',
                ]),
            ])
            ->actions([
                ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ledger entry')->schema([
                TextEntry::make('user.name')->label('User')->default('--'),
                TextEntry::make('entry_type')->label('Type')->badge(),
                TextEntry::make('points_delta')->label('Delta')->badge(),
                TextEntry::make('balance_after')->label('Balance after')->badge(),
                TextEntry::make('source_type')->label('Source type')->default('--'),
                TextEntry::make('reason')->label('Reason')->default('--'),
                TextEntry::make('idempotency_key')->label('Idempotency key')->copyable()->default('--'),
                TextEntry::make('created_by')->label('Created by')->default('--'),
                TextEntry::make('created_at')->label('Created at')->dateTime(),
                TextEntry::make('uuid')->label('UUID')->copyable(),
                TextEntry::make('metadata')->label('Metadata')
                    ->state(fn ($record) => json_encode($record->metadata ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                    ->fontFamily('mono')
                    ->default('--'),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardPointLedgers::route('/'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardPointLedger;

use App\Filament\Resources\RewardCompletedOrderGrants\RewardCompletedOrderGrantResource;
use App\Filament\Resources\RewardPointLedger\Pages\ListRewardPointLedgers;
use App\Models\RewardPointLedger;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Read-only view over the append-only points ledger. This resource never formats points as money. */
class RewardPointLedgerResource extends Resource
{
    protected static ?string $model = RewardPointLedger::class;
    protected static ?string $slug = 'reward-point-ledger';
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    public static function entryTypeOptions(): array
    {
        return [
            'earn' => 'Earn',
            'spend' => 'Spend',
            'expire' => 'Expire',
            'adjust' => 'Adjustment',
            'reserve' => 'Reserve redemption',
            'release' => 'Release redemption',
            'reverse' => 'Reverse grant',
            'reversal' => 'Reverse benefit redemption',
        ];
    }

    public static function sourceTypeOptions(): array
    {
        return [
            'completed_order_grant' => 'Completed-order grant',
            'grant_redemption' => 'Grant redemption',
            'benefit_redemption' => 'Benefit redemption',
            'bonus' => 'Bonus / campaign',
            'referral' => 'Referral',
            'admin' => 'Administrative source',
        ];
    }

    public static function formatSignedPoints(int|string|null $points): string
    {
        $value = (int) $points;
        return ($value > 0 ? '+' : '').number_format($value).' pts';
    }

    public static function immutableBanner(): string
    {
        return 'Immutable points audit trail — entries cannot be changed or deleted.';
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->can('rewards.view') ?? false;
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function sourceUrl(RewardPointLedger $record): ?string
    {
        return match ($record->source_type) {
            'completed_order_grant' => RewardCompletedOrderGrantResource::getUrl('view', ['record' => $record->source_id]),
            default => null,
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('uuid')->label('UUID')->limit(12)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')->label('Customer')->searchable()->sortable(),
                TextColumn::make('entry_type')->badge()->label('Type')->formatStateUsing(fn (string $state): string => self::entryTypeOptions()[$state] ?? str($state)->headline()->toString()),
                TextColumn::make('points_delta')->label('Points change')->formatStateUsing(fn ($state): string => self::formatSignedPoints($state))->sortable(),
                TextColumn::make('balance_after')->label('Available after')->suffix(' pts')->sortable(),
                TextColumn::make('source_type')->label('Source type')->formatStateUsing(fn (?string $state): string => self::sourceTypeOptions()[$state] ?? (filled($state) ? str($state)->headline()->toString() : '--'))->toggleable(),
                TextColumn::make('source_id')->label('Source ID')->url(fn (RewardPointLedger $record): ?string => self::sourceUrl($record))->toggleable(),
                TextColumn::make('reason')->label('Reason')->limit(40)->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('entry_type')->options(self::entryTypeOptions()),
                SelectFilter::make('source_type')->options(self::sourceTypeOptions()),
                SelectFilter::make('user_id')->label('Customer')->relationship('user', 'name')->searchable()->preload(),
            ])
            ->actions([ViewAction::make()])
            ->bulkActions([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(self::immutableBanner())
                ->description('Loyalty points are units, not currency. No monetary value is displayed here.')
                ->icon('heroicon-o-lock-closed')
                ->schema([
                    TextEntry::make('user.name')->label('Customer')->default('--'),
                    TextEntry::make('entry_type')->label('Type')->badge()->formatStateUsing(fn (string $state): string => self::entryTypeOptions()[$state] ?? str($state)->headline()->toString()),
                    TextEntry::make('points_delta')->label('Points change')->badge()->formatStateUsing(fn ($state): string => self::formatSignedPoints($state)),
                    TextEntry::make('balance_after')->label('Available points after')->suffix(' pts')->badge(),
                    TextEntry::make('source_type')->label('Source type')->formatStateUsing(fn (?string $state): string => self::sourceTypeOptions()[$state] ?? (filled($state) ? str($state)->headline()->toString() : '--')),
                    TextEntry::make('source_id')->label('Source ID')->url(fn (RewardPointLedger $record): ?string => self::sourceUrl($record))->placeholder('--'),
                    TextEntry::make('reason')->label('Reason')->default('--'),
                    TextEntry::make('idempotency_key')->label('Idempotency key')->copyable()->default('--'),
                    TextEntry::make('createdBy.name')->label('Recorded by')->default('--'),
                    TextEntry::make('created_at')->label('Recorded at')->dateTime(),
                    TextEntry::make('uuid')->label('UUID')->copyable(),
                ])->columns(2),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRewardPointLedgers::route('/')];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

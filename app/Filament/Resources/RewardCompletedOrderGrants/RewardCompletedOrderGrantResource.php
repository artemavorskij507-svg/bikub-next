<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCompletedOrderGrants;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\RewardCompletedOrderGrants\Pages\ListRewardCompletedOrderGrants;
use App\Filament\Resources\RewardCompletedOrderGrants\Pages\ViewRewardCompletedOrderGrant;
use App\Models\RewardCompletedOrderGrant;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class RewardCompletedOrderGrantResource extends Resource
{
    protected static ?string $model = RewardCompletedOrderGrant::class;

    protected static ?string $slug = 'reward-completed-order-grants';
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';
    protected static ?string $navigationLabel = 'Earning grants / lots';
    protected static ?string $modelLabel = 'completed-order grant';
    protected static ?string $pluralModelLabel = 'completed-order grants / lots';

    private const SENSITIVE_SNAPSHOT_KEYS = [
        'password', 'token', 'api_token', 'secret', 'credential', 'authorization', 'cookie', 'csrf',
        'private_key', 'card_number', 'barcode', 'image_url', 'media_path', 'storage_path',
    ];

    public static function canAccess(): bool
    {
        return Auth::user()?->can('rewards.view') ?? false;
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('uuid')->label('Grant UUID')->limit(12)->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('order.order_number')->label('Order')->searchable()->sortable()
                    ->url(fn (RewardCompletedOrderGrant $record): string => OrderResource::getUrl('view', ['record' => $record->order_id])),
                TextColumn::make('user.name')->label('Customer')->searchable()->sortable(),
                TextColumn::make('user.email')->label('Customer email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('policyVersion.version')->label('Policy version')->badge()->sortable(),
                TextColumn::make('state')->badge()->sortable(),
                TextColumn::make('points_awarded')->label('Awarded')->suffix(' pts')->sortable(),
                TextColumn::make('points_remaining')->label('Remaining')->suffix(' pts')->sortable(),
                TextColumn::make('matures_at')->label('Matures')->dateTime()->sortable()->toggleable(),
                TextColumn::make('expires_at')->label('Expires')->dateTime()->sortable()->toggleable(),
                TextColumn::make('created_at')->label('Recorded')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('state')->options([
                    RewardCompletedOrderGrant::STATE_PENDING => 'Pending',
                    RewardCompletedOrderGrant::STATE_HELD => 'Held',
                    RewardCompletedOrderGrant::STATE_AVAILABLE => 'Available',
                    RewardCompletedOrderGrant::STATE_EXPIRED => 'Expired',
                    RewardCompletedOrderGrant::STATE_REVERSED => 'Reversed',
                ]),
                SelectFilter::make('policy_version_id')->label('Policy version')->relationship('policyVersion', 'version'),
                SelectFilter::make('user_id')->label('Customer')->relationship('user', 'name')->searchable()->preload(),
                Filter::make('order_id')->form([
                    TextInput::make('order_id')->label('Order ID')->integer(),
                ])->query(fn (Builder $query, array $data): Builder => filled($data['order_id'] ?? null)
                    ? $query->where('order_id', (int) $data['order_id'])
                    : $query),
            ])
            ->actions([ViewAction::make()])
            ->bulkActions([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Origin')->schema([
                TextEntry::make('uuid')->label('Grant UUID')->copyable(),
                TextEntry::make('earning_event_key')->label('Earning event')->copyable(),
                TextEntry::make('order.order_number')->label('Order')->url(fn (RewardCompletedOrderGrant $record): string => OrderResource::getUrl('view', ['record' => $record->order_id])),
                TextEntry::make('user.name')->label('Customer')->default('--'),
                TextEntry::make('user.email')->label('Customer email')->default('--'),
                TextEntry::make('policyVersion.version')->label('Policy version')->url('/admin/reward-control-center'),
                TextEntry::make('accepted_quote_snapshot_id')->label('Accepted quote snapshot ID'),
            ])->columns(2),
            Section::make('Lifecycle')->schema([
                TextEntry::make('state')->badge(),
                TextEntry::make('matures_at')->dateTime()->placeholder('--'),
                TextEntry::make('expires_at')->dateTime()->placeholder('--'),
                TextEntry::make('held_at')->dateTime()->placeholder('--'),
                TextEntry::make('available_at')->dateTime()->placeholder('--'),
                TextEntry::make('expired_at')->dateTime()->placeholder('--'),
                TextEntry::make('reversed_at')->dateTime()->placeholder('--'),
                TextEntry::make('reversal_reason')->placeholder('--'),
            ])->columns(2),
            Section::make('Lot counters')->schema([
                TextEntry::make('points_awarded')->label('Awarded points')->suffix(' pts'),
                TextEntry::make('points_remaining')->label('Remaining points')->suffix(' pts'),
                TextEntry::make('points_redeemed')->label('Redeemed points')->suffix(' pts'),
                TextEntry::make('points_expired')->label('Expired points')->suffix(' pts'),
                TextEntry::make('points_reversed')->label('Reversed points')->suffix(' pts'),
                TextEntry::make('lot_invariant')->label('Invariant')->state(function (RewardCompletedOrderGrant $record): string {
                    $accounted = $record->points_remaining + $record->points_redeemed + $record->points_expired + $record->points_reversed;
                    return $accounted === $record->points_awarded
                        ? 'Lot invariant satisfied'
                        : "LOT INVARIANT FAILED: {$accounted} accounted / {$record->points_awarded} awarded";
                })->badge()->color(fn (string $state): string => $state === 'Lot invariant satisfied' ? 'success' : 'danger'),
            ])->columns(3),
            Section::make('Immutable policy snapshot (sanitized)')->schema([
                TextEntry::make('policy_snapshot')->state(fn (RewardCompletedOrderGrant $record): string => self::snapshotJson($record->policy_snapshot))->fontFamily('mono'),
            ]),
            Section::make('Immutable eligibility snapshot (sanitized)')->schema([
                TextEntry::make('eligibility_snapshot')->state(fn (RewardCompletedOrderGrant $record): string => self::snapshotJson($record->eligibility_snapshot))->fontFamily('mono'),
            ]),
            Section::make('Ledger links')->schema([
                TextEntry::make('pending_ledger_id')->label('Pending ledger ID')->placeholder('--'),
                TextEntry::make('maturity_ledger_id')->label('Maturity ledger ID')->placeholder('--'),
                TextEntry::make('terminal_ledger_id')->label('Terminal ledger ID')->placeholder('--'),
            ])->columns(3),
        ]);
    }

    public static function sanitizeSnapshot(?array $snapshot): array
    {
        $clean = [];
        foreach ($snapshot ?? [] as $key => $value) {
            $normalized = strtolower((string) $key);
            if (array_any(self::SENSITIVE_SNAPSHOT_KEYS, fn (string $sensitive): bool => str_contains($normalized, $sensitive))) {
                continue;
            }
            $clean[$key] = is_array($value) ? self::sanitizeSnapshot($value) : $value;
        }

        return $clean;
    }

    private static function snapshotJson(?array $snapshot): string
    {
        return json_encode(self::sanitizeSnapshot($snapshot), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardCompletedOrderGrants::route('/'),
            'view' => ViewRewardCompletedOrderGrant::route('/{record}'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

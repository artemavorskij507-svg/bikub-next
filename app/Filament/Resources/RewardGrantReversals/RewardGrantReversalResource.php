<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardGrantReversals;

use App\Filament\Resources\RewardGrantReversals\Pages\ListRewardGrantReversals;
use App\Filament\Resources\RewardGrantReversals\Pages\ViewRewardGrantReversal;
use App\Models\RewardGrantReversal;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class RewardGrantReversalResource extends Resource
{
    protected static ?string $model = RewardGrantReversal::class;
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static ?string $navigationLabel = 'Grant Reversals';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-left';

    public static function canAccess(): bool { return (bool) auth()->user()?->can('rewards.view'); }
    public static function canViewAny(): bool { return self::canAccess(); }
    public static function canView($record): bool { return self::canAccess(); }
    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('user.name')->label('Customer')->searchable()->sortable(),
            TextColumn::make('grant.order.order_number')->label('Order')->searchable(),
            TextColumn::make('basis_type')->label('Basis')->badge()->sortable(),
            TextColumn::make('basis_id')->label('Basis ID')->searchable()->limit(18),
            TextColumn::make('scope')->badge()->sortable(),
            TextColumn::make('points_reversed')->label('Points reversed')->numeric()->sortable(),
            TextColumn::make('debt_created')->label('Points debt created')->numeric()->sortable(),
            TextColumn::make('idempotency_key')->label('Idempotency')->limit(16)->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('basis_type')->options(fn () => RewardGrantReversal::query()->distinct()->orderBy('basis_type')->pluck('basis_type','basis_type')->all()),
            SelectFilter::make('scope')->options(fn () => RewardGrantReversal::query()->distinct()->orderBy('scope')->pluck('scope','scope')->all()),
            SelectFilter::make('user_id')->label('Customer')->relationship('user','name')->searchable(),
        ])->recordActions([ViewAction::make()])->toolbarActions([])->defaultSort('created_at', 'desc');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Reversal audit')->schema([
                TextEntry::make('user.name')->label('Customer'), TextEntry::make('user.email')->label('Customer email'),
                TextEntry::make('grant.order.order_number')->label('Order'), TextEntry::make('grant.uuid')->label('Grant UUID')->copyable(),
                TextEntry::make('basis_type')->label('Basis type')->badge(), TextEntry::make('basis_id')->label('Basis ID')->copyable(),
                TextEntry::make('scope')->badge(), TextEntry::make('points_reversed')->numeric(), TextEntry::make('debt_created')->label('Points debt created')->numeric(),
                TextEntry::make('idempotency_key')->label('Idempotency key')->copyable()->columnSpanFull(), TextEntry::make('created_at')->dateTime(),
            ])->columns(3),
            Section::make('Sanitized snapshots — audit only')->description('Sensitive identifiers, credentials, contact data, payment data and internal øre metadata are redacted.')
                ->collapsed()->schema([
                    TextEntry::make('policy_snapshot')->label('Policy snapshot')->state(fn ($record) => json_encode(self::sanitizeSnapshot($record->policy_snapshot ?? []), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))->fontFamily('mono'),
                    TextEntry::make('basis_snapshot')->label('Basis snapshot')->state(fn ($record) => json_encode(self::sanitizeSnapshot($record->basis_snapshot ?? []), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))->fontFamily('mono'),
                ])->columns(1),
        ]);
    }

    public static function sanitizeSnapshot(array $snapshot): array
    {
        $forbidden = '/(?:password|secret|token|authorization|cookie|card|email|phone|address|barcode|media|image|path|_ore$)/i';
        $clean = [];
        foreach ($snapshot as $key => $value) {
            if (preg_match($forbidden, (string) $key) === 1) { continue; }
            $clean[$key] = is_array($value) ? self::sanitizeSnapshot($value) : $value;
        }
        return $clean;
    }

    public static function getPages(): array { return ['index'=>ListRewardGrantReversals::route('/'), 'view'=>ViewRewardGrantReversal::route('/{record}')]; }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

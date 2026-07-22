<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardPointRedemptions;

use App\Filament\Resources\RewardPointRedemptions\Pages\ListRewardPointRedemptions;
use App\Filament\Resources\RewardPointRedemptions\Pages\ViewRewardPointRedemption;
use App\Filament\Resources\RewardPointRedemptions\RelationManagers\AllocationsRelationManager;
use App\Models\RewardPointRedemption;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class RewardPointRedemptionResource extends Resource
{
    protected static ?string $model = RewardPointRedemption::class;
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static ?string $navigationLabel = 'Point Redemptions';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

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
            TextColumn::make('order.order_number')->label('Order')->searchable()->sortable(),
            TextColumn::make('policyVersion.version')->label('Policy')->prefix('v')->sortable(),
            TextColumn::make('status')->badge()->sortable(),
            TextColumn::make('requested_points')->label('Requested')->numeric()->sortable(),
            TextColumn::make('allocated_points')->label('Allocated')->numeric()->sortable(),
            TextColumn::make('reserved_at')->label('Reserved')->dateTime()->sortable(),
            TextColumn::make('spent_at')->label('Spent')->dateTime()->toggleable(),
            TextColumn::make('released_at')->label('Released')->dateTime()->toggleable(),
            TextColumn::make('allocation_checksum')->label('Checksum')->limit(12)->tooltip(fn ($state) => $state)->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('status')->options(['reserved'=>'Reserved','applied'=>'Applied','spent'=>'Spent','released'=>'Released','reversed'=>'Reversed']),
            SelectFilter::make('policy_version_id')->label('Policy version')->relationship('policyVersion', 'version'),
            SelectFilter::make('user_id')->label('Customer')->relationship('user', 'name')->searchable(),
        ])->recordActions([ViewAction::make()])->toolbarActions([])->defaultSort('reserved_at', 'desc');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Redemption audit')->schema([
                TextEntry::make('user.name')->label('Customer'), TextEntry::make('user.email')->label('Customer email'),
                TextEntry::make('order.order_number')->label('Order'), TextEntry::make('policyVersion.version')->label('Policy version')->prefix('v'),
                TextEntry::make('status')->badge(), TextEntry::make('requested_points')->numeric(), TextEntry::make('allocated_points')->numeric(),
                TextEntry::make('allocation_checksum')->label('Allocation checksum')->copyable()->columnSpanFull(),
                TextEntry::make('reserved_at')->dateTime(), TextEntry::make('applied_at')->dateTime(), TextEntry::make('spent_at')->dateTime(),
                TextEntry::make('released_at')->dateTime(), TextEntry::make('reversed_at')->dateTime(), TextEntry::make('created_at')->dateTime(), TextEntry::make('updated_at')->dateTime(),
            ])->columns(3),
            Section::make('Internal øre metadata — audit only')->description('Internal integer accounting metadata. Not customer-facing and not an action surface.')
                ->collapsed()->schema([
                    TextEntry::make('eligible_subtotal_ore')->label('Eligible subtotal (øre)'),
                    TextEntry::make('benefit_ore')->label('Benefit (øre)'),
                    TextEntry::make('redemption_value_ore')->label('Redemption value (øre)'),
                    TextEntry::make('points_per_nok_redemption')->label('Points per NOK'),
                ])->columns(2),
        ]);
    }

    public static function getRelations(): array { return [AllocationsRelationManager::class]; }
    public static function getPages(): array { return ['index'=>ListRewardPointRedemptions::route('/'), 'view'=>ViewRewardPointRedemption::route('/{record}')]; }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

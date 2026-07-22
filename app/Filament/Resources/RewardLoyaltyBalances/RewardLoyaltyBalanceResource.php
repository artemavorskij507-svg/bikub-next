<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardLoyaltyBalances;

use App\Filament\Resources\RewardLoyaltyBalances\Pages\ListRewardLoyaltyBalances;
use App\Models\RewardLoyaltyBalance;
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

/** Read-only aggregate counters. points_pending means reserved redemption, never pending earning. */
class RewardLoyaltyBalanceResource extends Resource
{
    protected static ?string $model = RewardLoyaltyBalance::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-star';

    public static function pointCounterLabels(): array
    {
        return [
            'points_balance' => 'Available points',
            'points_pending' => 'Reserved for redemption',
            'points_debt' => 'Points debt adjustment',
            'points_lifetime_earned' => 'Lifetime earned points',
            'points_lifetime_spent' => 'Lifetime spent points',
            'points_expired' => 'Expired points',
        ];
    }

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
        $labels = self::pointCounterLabels();

        return $table
            ->columns([
                TextColumn::make('uuid')->label('UUID')->limit(12)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')->label('Customer')->searchable()->sortable(),
                TextColumn::make('user.email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('points_balance')->label($labels['points_balance'])->suffix(' pts')->sortable(),
                TextColumn::make('points_pending')->label($labels['points_pending'])->suffix(' pts')->sortable(),
                TextColumn::make('points_debt')->label($labels['points_debt'])->suffix(' pts')->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['active' => 'Active', 'paused' => 'Paused', 'revoked' => 'Revoked']),
                SelectFilter::make('user_id')->label('Customer')->relationship('user', 'name')->searchable()->preload(),
            ])
            ->actions([ViewAction::make()])
            ->bulkActions([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $labels = self::pointCounterLabels();

        return $schema->components([
            Section::make('Loyalty point balance')
                ->description('Point counters only. Reserved redemption is not pending earning; debt is a points adjustment, not money owed.')
                ->schema([
                    TextEntry::make('user.name')->label('Customer')->default('--'),
                    TextEntry::make('user.email')->label('Email')->default('--'),
                    TextEntry::make('points_balance')->label($labels['points_balance'])->suffix(' pts')->badge(),
                    TextEntry::make('points_pending')->label($labels['points_pending'])->suffix(' pts')->badge(),
                    TextEntry::make('points_debt')->label($labels['points_debt'])->suffix(' pts')->badge(),
                    TextEntry::make('points_lifetime_earned')->label($labels['points_lifetime_earned'])->suffix(' pts'),
                    TextEntry::make('points_lifetime_spent')->label($labels['points_lifetime_spent'])->suffix(' pts'),
                    TextEntry::make('points_expired')->label($labels['points_expired'])->suffix(' pts'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('updated_at')->label('Updated at')->dateTime(),
                    TextEntry::make('uuid')->label('UUID')->copyable(),
                ])->columns(3),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRewardLoyaltyBalances::route('/')];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

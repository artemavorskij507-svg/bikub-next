<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardLoyaltyBalances;

use App\Filament\Resources\RewardLoyaltyBalances\Pages\ListRewardLoyaltyBalances;
use App\Models\RewardLoyaltyBalance;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * R3C3 — read-only admin view for loyalty point balances.
 * No credit/debit/adjust actions. Balance is pilot benefit units, NOT money.
 */
class RewardLoyaltyBalanceResource extends Resource
{
    protected static ?string $model = RewardLoyaltyBalance::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-star';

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
                TextColumn::make('user.email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('points_balance')->label('Points balance')->sortable(),
                TextColumn::make('version')->label('Version')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([])
            ->actions([
                ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardLoyaltyBalances::route('/'),
        ];
    }
}

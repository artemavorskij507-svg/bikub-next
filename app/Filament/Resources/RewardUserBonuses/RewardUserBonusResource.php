<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardUserBonuses;

use App\Filament\Resources\RewardUserBonuses\Pages\ListRewardUserBonuses;
use App\Models\RewardUserBonus;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * R3C3 — read-only admin view for user bonus grants.
 * No approve/apply/revoke actions here. No points issued.
 */
class RewardUserBonusResource extends Resource
{
    protected static ?string $model = RewardUserBonus::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';

    public static function canAccess(): bool
    {
        return Auth::user()?->hasAnyRole(['owner', 'admin', 'support', 'security_manager']) ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('uuid')->label('UUID')->limit(12)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('campaign.name')->label('Campaign')->searchable()->toggleable(),
                TextColumn::make('user.name')->label('User')->searchable()->sortable(),
                TextColumn::make('points_value')->label('Points')->sortable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('approver.name')->label('Approved by')->toggleable(),
                TextColumn::make('applied_at')->dateTime()->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'approved' => 'Approved',
                    'applied' => 'Applied',
                    'revoked' => 'Revoked',
                    'expired' => 'Expired',
                ]),
            ])
            ->actions([
                ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardUserBonuses::route('/'),
        ];
    }
}

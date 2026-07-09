<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardBonusCampaigns;

use App\Filament\Resources\RewardBonusCampaigns\Pages\ListRewardBonusCampaigns;
use App\Models\RewardBonusCampaign;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * R3C3 — read-only admin view for bonus campaigns.
 * No create/edit/delete. No grant actions. No points issued here.
 * Flags bonus_enabled/wallet_enabled stay false; this resource only lists rows.
 */
class RewardBonusCampaignResource extends Resource
{
    protected static ?string $model = RewardBonusCampaign::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-gift';

    public static function canAccess(): bool
    {
        return Auth::user()?->hasAnyRole(['owner', 'admin', 'support', 'security_manager']) ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('uuid')->label('UUID')->limit(12)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('target')->badge(),
                TextColumn::make('reward_type')->badge(),
                TextColumn::make('points_value')->label('Points')->sortable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('creator.name')->label('Created by')->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'active' => 'Active',
                    'paused' => 'Paused',
                    'archived' => 'Archived',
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
            'index' => ListRewardBonusCampaigns::route('/'),
        ];
    }
}

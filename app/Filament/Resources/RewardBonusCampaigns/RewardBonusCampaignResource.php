<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardBonusCampaigns;

use App\Filament\Resources\RewardBonusCampaigns\Pages\ListRewardBonusCampaigns;
use App\Models\RewardBonusCampaign;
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

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Campaign')->schema([
                TextEntry::make('name')->label('Name'),
                TextEntry::make('type')->badge(),
                TextEntry::make('target')->badge(),
                TextEntry::make('reward_type')->badge(),
                TextEntry::make('points_value')->label('Points')->badge(),
                TextEntry::make('status')->badge(),
                TextEntry::make('reason')->label('Reason')->default('--'),
            ]),
            Section::make('Audit')->schema([
                TextEntry::make('creator.name')->label('Created by')->default('--'),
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
            'index' => ListRewardBonusCampaigns::route('/'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardStorePartners;

use App\Filament\Resources\RewardStorePartners\Pages\ListRewardStorePartners;
use App\Filament\Resources\RewardStorePartners\Pages\ViewRewardStorePartner;
use App\Filament\Resources\RewardStorePartners\RelationManagers\UsersRelationManager;
use App\Models\RewardStorePartner;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Read-only in R2A. Partner CRUD enabled later if needed.
 * A partner is only a redemption location — no money/payout here.
 */
class RewardStorePartnerResource extends Resource
{
    protected static ?string $model = RewardStorePartner::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    public static function canAccess(): bool
    {
        if (! config('rewards.coupon_qr_enabled', false)) {
            return false;
        }

        return Auth::user()?->hasAnyRole(['owner', 'admin', 'support', 'security_manager']) ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->searchable()->toggleable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('contact_email')->toggleable(),
            ])
            ->actions([
                ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            UsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardStorePartners::route('/'),
            'view' => ViewRewardStorePartner::route('/{record}'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCouponRedemptions;

use App\Filament\Resources\RewardCouponRedemptions\Pages\ListRewardCouponRedemptions;
use App\Models\RewardCouponRedemption;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Read-only audit log of redemption attempts (accepted/rejected).
 * No payment / payout / wallet mutation here.
 */
class RewardCouponRedemptionResource extends Resource
{
    protected static ?string $model = RewardCouponRedemption::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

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
                TextColumn::make('coupon.code')->label('Coupon')->searchable(),
                TextColumn::make('storePartner.name')->label('Partner')->toggleable(),
                TextColumn::make('redeemedBy.name')->label('Redeemed by operator')->toggleable(),
                TextColumn::make('customer.name')->label('Customer credited')->toggleable(),
                TextColumn::make('attribution_source')->label('Attribution')->badge()->toggleable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('reason')->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardCouponRedemptions::route('/'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

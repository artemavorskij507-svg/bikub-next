<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCoupons;

use App\Filament\Resources\RewardCoupons\Pages\ListRewardCoupons;
use App\Filament\Resources\RewardCoupons\Pages\ViewRewardCoupon;
use App\Models\RewardCoupon;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Read-only in R2A. Issue/revoke actions are NOT enabled yet (R2B).
 * Admin can view coupons, QR payload, status, and redemption audit.
 * No money / payout / wallet / bonus actions exist.
 */
class RewardCouponResource extends Resource
{
    protected static ?string $model = RewardCoupon::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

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
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('title')->searchable()->limit(40),
                TextColumn::make('type')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('user.name')->label('User')->toggleable(),
                TextColumn::make('storePartner.name')->label('Partner')->toggleable(),
                TextColumn::make('uses_count')->label('Uses')->suffix(fn ($r) => '/'.($r->max_uses ?? 1)),
                TextColumn::make('expires_at')->dateTime()->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'active' => 'Active',
                    'redeemed' => 'Redeemed',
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
            'index' => ListRewardCoupons::route('/'),
            'view' => ViewRewardCoupon::route('/{record}'),
        ];
    }
}

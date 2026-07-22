<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCoupons;

use App\Filament\Resources\RewardCoupons\Pages\CreateRewardCoupon;
use App\Filament\Resources\RewardCoupons\Pages\EditRewardCoupon;
use App\Filament\Resources\RewardCoupons\Pages\ListRewardCoupons;
use App\Filament\Resources\RewardCoupons\Pages\ViewRewardCoupon;
use App\Models\RewardCoupon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Reward coupons. R3F-Ed formalizes user_id as Assigned customer.
 * redeemed_by remains the partner/operator actor; it is never customer attribution.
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

    public static function canCreate(): bool
    {
        return Auth::user()?->hasAnyRole(['owner', 'admin']) ?? false;
    }

    public static function canEdit($record): bool
    {
        return Auth::user()?->hasAnyRole(['owner', 'admin']) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label('Coupon code')
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->helperText('Opaque code only. Do not include customer id, email, phone, or other PII.'),
            TextInput::make('title')->required()->maxLength(255),
            Textarea::make('description')->rows(3)->columnSpanFull(),
            Select::make('status')->options([
                'draft' => 'Draft',
                'active' => 'Active',
                'redeemed' => 'Redeemed',
                'revoked' => 'Revoked',
                'expired' => 'Expired',
            ])->default('draft')->required(),
            Select::make('user_id')
                ->label('Assigned customer')
                ->relationship('assignedCustomer', 'name')
                ->searchable()
                ->preload()
                ->helperText('Customer who owns this coupon and may receive loyalty points after verified redemption.'),
            Select::make('store_partner_id')
                ->label('Store partner')
                ->relationship('storePartner', 'name')
                ->searchable()
                ->preload(),
            TextInput::make('type')->default('coupon')->maxLength(255),
            TextInput::make('max_uses')->numeric()->minValue(1)->default(1)->required(),
            TextInput::make('uses_count')->numeric()->minValue(0)->default(0)->disabled()->dehydrated(false),
            DateTimePicker::make('expires_at')->label('Expires at'),
            Textarea::make('terms')->label('Terms JSON')->rows(3)->columnSpanFull()->helperText('Optional JSON terms; no settlement promise.'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('title')->searchable()->limit(40),
                TextColumn::make('type')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('assignedCustomer.name')->label('Assigned customer')->toggleable(),
                TextColumn::make('storePartner.name')->label('Partner')->toggleable(),
                TextColumn::make('redeemedBy.name')->label('Redeemed by operator')->toggleable(isToggledHiddenByDefault: true),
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
                EditAction::make()->visible(fn () => self::canCreate()),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardCoupons::route('/'),
            'create' => CreateRewardCoupon::route('/create'),
            'view' => ViewRewardCoupon::route('/{record}'),
            'edit' => EditRewardCoupon::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

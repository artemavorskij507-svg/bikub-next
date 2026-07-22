<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardReferrals;

use App\Filament\Resources\RewardReferrals\Pages\ListRewardReferralCodes;
use App\Models\RewardReferralCode;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Read-only Filament resource for referral codes.
 *
 * Admin can VIEW codes and filter by status only. No create/edit/delete
 * actions are exposed. No reward, bonus, wallet, or payout action exists.
 */
class RewardReferralCodeResource extends Resource
{
    public static function canAccess(): bool
    {
        return config('rewards.referrals_enabled', false)
            && (auth()->user()?->hasAnyRole(['owner', 'admin', 'support', 'security_manager']) ?? false);
    }

    protected static ?string $model = RewardReferralCode::class;
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static ?string $navigationLabel = 'Referral codes';
    protected static ?string $modelLabel = 'Referral code';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable()->copyable(),
            TextColumn::make('user.email')->label('Owner')->searchable(),
            TextColumn::make('status')->badge(),
            TextColumn::make('uses_count'),
            TextColumn::make('max_uses')->placeholder('∞'),
            TextColumn::make('updated_at')->since(),
        ])->filters([
            SelectFilter::make('status')->options([
                'active' => 'Active',
                'paused' => 'Paused',
                'revoked' => 'Revoked',
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardReferralCodes::route('/'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

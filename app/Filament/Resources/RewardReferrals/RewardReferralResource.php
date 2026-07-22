<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardReferrals;

use App\Filament\Resources\RewardReferrals\Pages\ListRewardReferrals;
use App\Models\RewardReferral;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Read-only Filament resource for referrals (fraud review surface).
 *
 * Admin can VIEW referrals and fraud flags, filter by status. No payout,
 * no bonus, no wallet mutation, no auto-qualify action is exposed.
 */
class RewardReferralResource extends Resource
{
    public static function canAccess(): bool
    {
        return config('rewards.referrals_enabled', false)
            && (auth()->user()?->hasAnyRole(['owner', 'admin', 'support', 'security_manager']) ?? false);
    }

    protected static ?string $model = RewardReferral::class;
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static ?string $navigationLabel = 'Referrals';
    protected static ?string $modelLabel = 'Referral';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('referrer.email')->label('Referrer')->searchable(),
            TextColumn::make('referredUser.email')->label('Referred')->searchable()->placeholder('pending'),
            TextColumn::make('code.code')->label('Code')->searchable(),
            TextColumn::make('status')->badge(),
            TextColumn::make('qualifyingOrder.id')->label('Order')->placeholder('—'),
            TextColumn::make('qualified_at')->since()->placeholder('—'),
            TextColumn::make('fraud_flags')->label('Fraud flags')->state(fn (RewardReferral $r) => filled($r->fraud_flags) ? implode(', ', (array) $r->fraud_flags) : 'none')->badge()->color('danger'),
            TextColumn::make('rejected_reason')->limit(40)->placeholder('—'),
        ])->filters([
            SelectFilter::make('status')->options([
                'pending' => 'Pending',
                'registered' => 'Registered',
                'qualified' => 'Qualified',
                'rejected' => 'Rejected',
                'cancelled' => 'Cancelled',
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardReferrals::route('/'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}

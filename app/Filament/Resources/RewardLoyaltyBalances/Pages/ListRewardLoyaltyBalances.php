<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardLoyaltyBalances\Pages;

use App\Filament\Resources\RewardLoyaltyBalances\RewardLoyaltyBalanceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRewardLoyaltyBalances extends ListRecords
{
    protected static string $resource = RewardLoyaltyBalanceResource::class;

    protected function getHeaderActions(): array
    {
        // R3C3: read-only. No credit/debit actions.
        return [];
    }
}

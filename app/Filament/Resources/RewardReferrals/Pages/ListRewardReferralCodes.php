<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardReferrals\Pages;

use App\Filament\Resources\RewardReferrals\RewardReferralCodeResource;
use Filament\Resources\Pages\ListRecords;

class ListRewardReferralCodes extends ListRecords
{
    protected static string $resource = RewardReferralCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

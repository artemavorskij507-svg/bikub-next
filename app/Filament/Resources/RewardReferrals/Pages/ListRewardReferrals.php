<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardReferrals\Pages;

use App\Filament\Resources\RewardReferrals\RewardReferralResource;
use Filament\Resources\Pages\ListRecords;

class ListRewardReferrals extends ListRecords
{
    protected static string $resource = RewardReferralResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

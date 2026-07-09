<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardBonusCampaigns\Pages;

use App\Filament\Resources\RewardBonusCampaigns\RewardBonusCampaignResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRewardBonusCampaigns extends ListRecords
{
    protected static string $resource = RewardBonusCampaignResource::class;

    protected function getHeaderActions(): array
    {
        // R3C3: read-only. No create/grant actions.
        return [];
    }
}

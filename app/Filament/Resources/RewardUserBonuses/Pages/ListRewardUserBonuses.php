<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardUserBonuses\Pages;

use App\Filament\Resources\RewardUserBonuses\RewardUserBonusResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRewardUserBonuses extends ListRecords
{
    protected static string $resource = RewardUserBonusResource::class;

    protected function getHeaderActions(): array
    {
        // R3C3: read-only. No approve/apply actions.
        return [];
    }
}

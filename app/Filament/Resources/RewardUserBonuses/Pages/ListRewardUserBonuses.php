<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardUserBonuses\Pages;

use App\Filament\Resources\RewardUserBonuses\Actions\GrantLoyaltyPoints;
use App\Filament\Resources\RewardUserBonuses\RewardUserBonusResource;
use Filament\Resources\Pages\ListRecords;

class ListRewardUserBonuses extends ListRecords
{
    protected static string $resource = RewardUserBonusResource::class;

    protected function getHeaderActions(): array
    {
        // R3D: owner/admin only grant action. No bulk create/edit/delete.
        return [
            GrantLoyaltyPoints::make(),
        ];
    }
}

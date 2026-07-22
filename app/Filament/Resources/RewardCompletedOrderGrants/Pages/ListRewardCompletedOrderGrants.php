<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCompletedOrderGrants\Pages;

use App\Filament\Resources\RewardCompletedOrderGrants\RewardCompletedOrderGrantResource;
use Filament\Resources\Pages\ListRecords;

final class ListRewardCompletedOrderGrants extends ListRecords
{
    protected static string $resource = RewardCompletedOrderGrantResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

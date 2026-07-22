<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCompletedOrderGrants\Pages;

use App\Filament\Resources\RewardCompletedOrderGrants\RewardCompletedOrderGrantResource;
use Filament\Resources\Pages\ViewRecord;

final class ViewRewardCompletedOrderGrant extends ViewRecord
{
    protected static string $resource = RewardCompletedOrderGrantResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

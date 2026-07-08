<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCoupons\Pages;

use App\Filament\Resources\RewardCoupons\RewardCouponResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRewardCoupons extends ListRecords
{
    protected static string $resource = RewardCouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // R2A: read-only. Issue action enabled in R2B.
        ];
    }
}

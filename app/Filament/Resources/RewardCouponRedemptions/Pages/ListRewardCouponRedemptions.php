<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCouponRedemptions\Pages;

use App\Filament\Resources\RewardCouponRedemptions\RewardCouponRedemptionResource;
use Filament\Resources\Pages\ListRecords;

class ListRewardCouponRedemptions extends ListRecords
{
    protected static string $resource = RewardCouponRedemptionResource::class;
}

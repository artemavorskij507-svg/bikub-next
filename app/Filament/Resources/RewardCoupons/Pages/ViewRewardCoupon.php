<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCoupons\Pages;

use App\Filament\Resources\RewardCoupons\RewardCouponResource;
use Filament\Resources\Pages\ViewRecord;

class ViewRewardCoupon extends ViewRecord
{
    protected static string $resource = RewardCouponResource::class;

    // Read-only view. No edit/delete actions in R2A.
}

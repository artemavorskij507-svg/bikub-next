<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCoupons\Pages;

use App\Filament\Resources\RewardCoupons\RewardCouponResource;
use Filament\Resources\Pages\EditRecord;

class EditRewardCoupon extends EditRecord
{
    protected static string $resource = RewardCouponResource::class;
}

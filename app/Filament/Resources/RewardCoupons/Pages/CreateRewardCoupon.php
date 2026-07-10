<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCoupons\Pages;

use App\Filament\Resources\RewardCoupons\RewardCouponResource;
use App\Services\Rewards\RewardCouponService;
use Filament\Resources\Pages\CreateRecord;

class CreateRewardCoupon extends CreateRecord
{
    protected static string $resource = RewardCouponResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (blank($data['code'] ?? null)) {
            $data['code'] = app(RewardCouponService::class)->generateCode();
        }

        $data['issued_by'] = auth()->id();

        return $data;
    }
}

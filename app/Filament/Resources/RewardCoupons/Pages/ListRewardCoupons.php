<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardCoupons\Pages;

use App\Filament\Resources\RewardCoupons\RewardCouponResource;
use Filament\Actions;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRewardCoupons extends ListRecords
{
    protected static string $resource = RewardCouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->visible(fn () => RewardCouponResource::canCreate()),
        ];
    }
}

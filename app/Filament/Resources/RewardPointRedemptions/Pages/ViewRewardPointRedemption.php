<?php

declare(strict_types=1);
namespace App\Filament\Resources\RewardPointRedemptions\Pages;
use App\Filament\Resources\RewardPointRedemptions\RewardPointRedemptionResource;
use Filament\Resources\Pages\ViewRecord;
final class ViewRewardPointRedemption extends ViewRecord { protected static string $resource = RewardPointRedemptionResource::class; protected function getHeaderActions(): array { return []; } }

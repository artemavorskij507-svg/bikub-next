<?php

declare(strict_types=1);
namespace App\Filament\Resources\RewardPointRedemptions\Pages;
use App\Filament\Resources\RewardPointRedemptions\RewardPointRedemptionResource;
use Filament\Resources\Pages\ListRecords;
final class ListRewardPointRedemptions extends ListRecords { protected static string $resource = RewardPointRedemptionResource::class; protected function getHeaderActions(): array { return []; } }

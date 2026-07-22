<?php

declare(strict_types=1);
namespace App\Filament\Resources\RewardGrantReversals\Pages;
use App\Filament\Resources\RewardGrantReversals\RewardGrantReversalResource;
use Filament\Resources\Pages\ViewRecord;
final class ViewRewardGrantReversal extends ViewRecord { protected static string $resource = RewardGrantReversalResource::class; protected function getHeaderActions(): array { return []; } }

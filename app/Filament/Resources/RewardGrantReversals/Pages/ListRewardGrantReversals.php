<?php

declare(strict_types=1);
namespace App\Filament\Resources\RewardGrantReversals\Pages;
use App\Filament\Resources\RewardGrantReversals\RewardGrantReversalResource;
use Filament\Resources\Pages\ListRecords;
final class ListRewardGrantReversals extends ListRecords { protected static string $resource = RewardGrantReversalResource::class; protected function getHeaderActions(): array { return []; } }

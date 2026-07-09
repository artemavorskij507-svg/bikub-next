<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardPointLedger\Pages;

use App\Filament\Resources\RewardPointLedger\RewardPointLedgerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRewardPointLedgers extends ListRecords
{
    protected static string $resource = RewardPointLedgerResource::class;

    protected function getHeaderActions(): array
    {
        // R3C3: read-only. Ledger is immutable.
        return [];
    }
}

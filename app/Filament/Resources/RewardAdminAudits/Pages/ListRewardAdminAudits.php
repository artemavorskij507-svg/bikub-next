<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardAdminAudits\Pages;

use App\Filament\Resources\RewardAdminAudits\RewardAdminAuditResource;
use Filament\Resources\Pages\ListRecords;

final class ListRewardAdminAudits extends ListRecords
{
    protected static string $resource = RewardAdminAuditResource::class;
}

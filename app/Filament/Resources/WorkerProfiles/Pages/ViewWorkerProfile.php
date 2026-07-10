<?php

namespace App\Filament\Resources\WorkerProfiles\Pages;

use App\Filament\Resources\WorkerProfiles\WorkerProfileResource;
use Filament\Resources\Pages\ViewRecord;

class ViewWorkerProfile extends ViewRecord
{
    protected static string $resource = WorkerProfileResource::class;

    public function getTitle(): string { return __('bikube.worker_profiles.title'); }
}

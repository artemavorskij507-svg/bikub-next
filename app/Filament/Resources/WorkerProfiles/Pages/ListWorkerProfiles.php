<?php
namespace App\Filament\Resources\WorkerProfiles\Pages;
use App\Filament\Resources\WorkerProfiles\WorkerProfileResource;
use Filament\Resources\Pages\ListRecords;

class ListWorkerProfiles extends ListRecords
{
    protected static string $resource = WorkerProfileResource::class;

    // Profiles are never created manually — they come from the audited onboarding flow.
    protected function getHeaderActions(): array { return []; }
}

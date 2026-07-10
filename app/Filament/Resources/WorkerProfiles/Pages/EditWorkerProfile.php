<?php
namespace App\Filament\Resources\WorkerProfiles\Pages;
use App\Filament\Resources\WorkerProfiles\WorkerProfileResource;
use App\Models\WorkerStatusEvent;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditWorkerProfile extends EditRecord
{
    protected static string $resource = WorkerProfileResource::class;

    public function getTitle(): string { return __('bikube.worker_profiles.title'); }

    protected function afterSave(): void
    {
        $changed = collect($this->record->getChanges())->except(['updated_at'])->keys()->values()->all();
        if ($changed !== []) {
            WorkerStatusEvent::create(['user_id' => $this->record->user_id, 'worker_profile_id' => $this->record->id, 'actor_type' => auth()->user() ? get_class(auth()->user()) : null, 'actor_id' => auth()->id(), 'event_type' => 'worker.profile_updated_by_admin', 'from_status' => $this->record->status, 'to_status' => $this->record->status, 'payload' => ['fields' => $changed], 'note' => implode(', ', $changed), 'created_at' => now()]);
            Notification::make()->title(__('bikube.worker_profiles.n_saved'))->success()->send();
        }
    }

    protected function getHeaderActions(): array { return [
        Action::make('online')->label(fn () => __('bikube.worker_profiles.act_online'))->icon('heroicon-o-signal')->color('success')->requiresConfirmation()->modalDescription(fn () => __('bikube.worker_profiles.online_confirm'))->visible(fn () => $this->record->status === 'approved' && data_get($this->record->metadata, 'dispatch_eligibility_intended') !== false && $this->record->availability?->status !== 'online')->action(function () { app(\App\Services\Workers\WorkerAvailabilityService::class)->setOnline($this->record->user, 'Set online by admin.'); $this->record->refresh(); Notification::make()->title(__('bikube.worker_profiles.n_online'))->success()->send(); }),
        Action::make('dispatchBlocked')->label(fn () => __('bikube.worker_profiles.act_dispatch_blocked'))->icon('heroicon-o-lock-closed')->color('danger')->disabled()->visible(fn () => data_get($this->record->metadata, 'dispatch_eligibility_intended') === false),
        Action::make('offline')->label(fn () => __('bikube.worker_profiles.act_offline'))->icon('heroicon-o-no-symbol')->color('gray')->requiresConfirmation()->modalDescription(fn () => __('bikube.worker_profiles.offline_confirm'))->visible(fn () => $this->record->availability?->status === 'online')->action(function () { app(\App\Services\Workers\WorkerAvailabilityService::class)->setOffline($this->record->user, 'Set offline by admin.'); $this->record->refresh(); Notification::make()->title(__('bikube.worker_profiles.n_offline'))->success()->send(); }),
        Action::make('suspendControlledPilot')->label(fn () => __('bikube.worker_profiles.act_suspend_pilot'))->icon('heroicon-o-hand-raised')->color('danger')->modalDescription(fn () => __('bikube.worker_profiles.suspend_desc'))->schema([Textarea::make('reason')->label(fn () => __('bikube.worker_board.m_reason_required'))->required()])->visible(fn () => data_get($this->record->metadata, 'activation_type') === 'controlled_internal_pilot' && $this->record->status !== 'suspended')->action(function (array $data) { app(\App\Services\Workers\WorkerControlledPilotSuspensionService::class)->suspend($this->record, auth()->user(), $data['reason']); $this->record->refresh(); Notification::make()->title(__('bikube.worker_profiles.n_suspended'))->warning()->send(); }),
        Action::make('suspend')->label(fn () => __('bikube.worker_profiles.act_suspend'))->icon('heroicon-o-hand-raised')->color('danger')->modalDescription(fn () => __('bikube.worker_profiles.suspend_desc'))->schema([Textarea::make('reason')->label(fn () => __('bikube.worker_board.m_reason_required'))->required()])->visible(fn () => data_get($this->record->metadata, 'activation_type') !== 'controlled_internal_pilot' && $this->record->status !== 'suspended')->action(function (array $data) { app(\App\Services\Workers\WorkerOnboardingService::class)->suspendProfile($this->record, auth()->user(), $data['reason']); $this->record->refresh(); Notification::make()->title(__('bikube.worker_profiles.n_suspended'))->warning()->send(); }),
    ]; }
}

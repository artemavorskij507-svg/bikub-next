@php
    use App\Filament\Resources\WorkerApplications\WorkerApplicationResource as A;
    use App\Filament\Resources\WorkerProfiles\WorkerProfileResource as R;
    $np = __('bikube.worker_edit.not_provided');
    $caps = $record ? R::capabilityLabels($record) : [];
@endphp
<div class="wedit-card">
    <div class="wedit-title">{{ __('bikube.worker_profiles.sec_profile') }}</div>
    <div class="wedit-grid">
        <div>
            <div class="wedit-k">{{ __('bikube.worker_profiles.f_account') }}</div>
            <div class="wedit-v">{{ $record?->user?->email ?: $np }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_profiles.f_phone') }}</div>
            <div class="wedit-v">{{ $record?->phone ?: $np }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_profiles.f_area') }}</div>
            <div class="wedit-v">{{ $record?->service_area ? \Illuminate\Support\Str::ucfirst($record->service_area) : $np }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_profiles.f_vehicle') }}</div>
            <div class="wedit-v">{{ $record?->vehicle_type ? A::vehicleLabel((string) $record->vehicle_type) : $np }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_profiles.f_worker_type') }}</div>
            <div class="wedit-v">{{ $record?->worker_type ? R::workerTypeLabel($record->worker_type) : $np }}</div>
        </div>
    </div>
    <div style="margin-top:.9rem">
        <div class="wedit-k">{{ __('bikube.worker_profiles.sec_capabilities') }}</div>
        <div>
            @forelse ($caps as $cap)
                <span class="wedit-chip">{{ $cap }}</span>
            @empty
                <span class="wedit-note">{{ __('bikube.worker_profiles.no_capabilities') }}</span>
            @endforelse
        </div>
    </div>
</div>

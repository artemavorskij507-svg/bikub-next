@php
    use App\Filament\Resources\WorkerApplications\WorkerApplicationResource as R;
    use Illuminate\Support\Str;
    $meta = $record?->metadata ?? [];
    $np = __('bikube.worker_edit.not_provided');
@endphp
<div class="wedit-card">
    <div class="wedit-title">{{ __('bikube.worker_edit.sec_applicant') }}</div>
    <div class="wedit-grid">
        <div>
            <div class="wedit-k">{{ __('bikube.worker_edit.f_email') }}</div>
            <div class="wedit-v">{{ $record?->email ?: $np }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_edit.f_phone') }}</div>
            <div class="wedit-v">{{ $record?->phone ?: $np }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_edit.f_area') }}</div>
            <div class="wedit-v">{{ $record?->desired_service_area ? Str::ucfirst($record->desired_service_area) : $np }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_edit.f_transport') }}</div>
            <div class="wedit-v">{{ $record?->vehicle_type ? R::vehicleLabel($record->vehicle_type) : $np }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_edit.f_worker_type') }}</div>
            <div class="wedit-v">{{ $record?->worker_type ? Str::ucfirst(str_replace('_', ' ', $record->worker_type)) : $np }}</div>
        </div>
    </div>
    <div style="margin-top:.9rem">
        <div class="wedit-k">{{ __('bikube.worker_edit.f_services') }}</div>
        <div>
            @forelse(($record?->capabilities ?? []) as $cap)
                <span class="wedit-chip">{{ R::capabilityLabel($cap) }}</span>
            @empty
                <span class="wedit-note">{{ $np }}</span>
            @endforelse
        </div>
    </div>
    @if(filled($record?->experience_notes))
        <div style="margin-top:.9rem">
            <div class="wedit-k">{{ __('bikube.worker_edit.f_experience') }}</div>
            <div class="wedit-note">{{ $record->experience_notes }}</div>
        </div>
    @endif
    @if(filled($meta['availability_note'] ?? null))
        <div style="margin-top:.9rem">
            <div class="wedit-k">{{ __('bikube.worker_edit.f_availability') }}</div>
            <div class="wedit-note">{{ $meta['availability_note'] }}</div>
        </div>
    @endif
</div>

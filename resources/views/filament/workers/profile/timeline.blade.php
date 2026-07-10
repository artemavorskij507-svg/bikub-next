@php
    use App\Filament\Resources\WorkerProfiles\WorkerProfileResource as R;
    use Illuminate\Support\Str;
    $events = $record
        ? \App\Models\WorkerStatusEvent::query()
            ->where(fn ($q) => $q->where('worker_profile_id', $record->id)->orWhere('user_id', $record->user_id))
            ->orderByDesc('created_at')->orderByDesc('id')->limit(10)->get()
        : collect();
    $eventLabel = function (string $type): string {
        $key = 'bikube.worker_profiles.ev_' . str_replace('.', '_', $type);
        $label = __($key);
        return $label === $key ? Str::ucfirst(str_replace(['.', '_'], ' ', $type)) : $label;
    };
@endphp
<div class="wedit-card">
    <div class="wedit-title">{{ __('bikube.worker_profiles.sec_timeline') }}</div>
    @forelse ($events as $event)
        <div class="wedit-row">
            <div>
                <div class="wedit-v">{{ $eventLabel((string) $event->event_type) }}</div>
                @if (filled($event->note))
                    <div class="wedit-meta">{{ Str::limit($event->note, 140) }}</div>
                @endif
                @if ($event->to_status && $event->to_status !== $event->from_status)
                    <div class="wedit-meta">
                        @if ($event->from_status){{ R::transitionLabel($event->from_status) }} → @endif{{ R::transitionLabel($event->to_status) }}
                    </div>
                @endif
            </div>
            <span class="wedit-meta" style="white-space:nowrap;margin-top:.1rem">{{ $event->created_at?->format('d.m.Y H:i') }}</span>
        </div>
    @empty
        <div class="wedit-note">{{ __('bikube.worker_board.no_events') }}</div>
    @endforelse
</div>

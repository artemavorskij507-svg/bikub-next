@php
    use Illuminate\Support\Str;
    $r = app(\App\Services\Workers\WorkerOnboardingRecommendationService::class)->evaluate($record);
    $stateBadge = function (string $state): array {
        $key = 'bikube.worker_edit.gs_' . ($state === 'ready_for_owner_approval' ? 'ready' : (str_contains($state, 'accountant') ? 'payout_manual' : $state));
        $label = __($key);
        if ($label === $key) {
            $label = Str::ucfirst(str_replace('_', ' ', $state));
        }
        $color = match (true) {
            in_array($state, ['verified', 'recorded', 'not_required', 'ready_for_owner_approval'], true) => 'success',
            $state === 'submitted' => 'info',
            in_array($state, ['missing', 'rejected', 'expired', 'blocked'], true) => 'danger',
            default => 'warning',
        };
        return [$color, $label];
    };
    $gateLabel = function (string $name): string {
        $key = 'bikube.worker_edit.gate_' . $name;
        $label = __($key);
        return $label === $key ? Str::ucfirst(str_replace('_', ' ', $name)) : $label;
    };
@endphp
<div class="wedit-card">
    <div class="wedit-title">{{ __('bikube.worker_edit.sec_compliance') }}</div>
    @foreach($r['gates'] as $name => $gate)
        @php [$color, $label] = $stateBadge((string) ($gate['state'] ?? '')); @endphp
        <div class="wedit-row">
            <div class="wedit-v">{{ $gateLabel((string) $name) }}</div>
            <span class="wedit-badge wedit-{{ $color }}">{{ $label }}</span>
        </div>
    @endforeach
    @if($r['ready_for_owner_approval'])
        <div class="wedit-box wedit-box-success">
            <span class="wedit-box-title">{{ __('bikube.worker_board.ready_title') }}</span>
            <div style="margin-top:.25rem">{{ __('bikube.worker_board.ready_text') }}</div>
        </div>
    @elseif(!empty($r['blockers']))
        <div class="wedit-box wedit-box-danger">
            <span class="wedit-box-title">{{ __('bikube.worker_board.blockers_title') }}</span>
            <ul>
                @foreach($r['blockers'] as $blocker)
                    <li>{{ $blocker }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="wedit-scope">{{ __('bikube.worker_edit.payout_note') }}</div>
</div>

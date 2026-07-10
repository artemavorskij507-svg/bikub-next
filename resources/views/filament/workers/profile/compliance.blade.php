@php
    $data = $record ? app(\App\Services\Workers\WorkerOnboardingRecommendationService::class)->forProfile($record) : null;
    $gateLabels = [
        'identity' => __('bikube.worker_edit.gate_identity'),
        'right_to_work' => __('bikube.worker_edit.gate_right_to_work'),
        'insurance' => __('bikube.worker_edit.gate_insurance'),
        'contract' => __('bikube.worker_profiles.gate_contract'),
        'sop' => __('bikube.worker_profiles.gate_sop'),
        'payout' => __('bikube.worker_profiles.gate_payout'),
        'activation' => __('bikube.worker_profiles.gate_activation'),
    ];
    $gateValue = fn (string $v): array => match ($v) {
        'needs verify' => [__('bikube.worker_profiles.gate_needs_verify'), 'warning'],
        'manual/accountant review needed' => [__('bikube.worker_profiles.gate_manual_payout'), 'warning'],
        'blocked' => [__('bikube.worker_profiles.gate_blocked'), 'danger'],
        'legacy profile status — not V1-F owner gate' => [__('bikube.worker_profiles.gate_legacy_status'), 'gray'],
        default => [$v, 'gray'],
    };
@endphp
<div class="wedit-card">
    <div class="wedit-title">{{ __('bikube.worker_profiles.sec_compliance') }}</div>
    <div class="wedit-note" style="margin-bottom:.6rem">{{ __('bikube.worker_profiles.compliance_summary') }}</div>
    @foreach (($data['gates'] ?? []) as $gate => $value)
        @php [$label, $color] = $gateValue((string) $value); @endphp
        <div class="wedit-row">
            <div class="wedit-v">{{ $gateLabels[$gate] ?? \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', $gate)) }}</div>
            <span class="wedit-badge wedit-{{ $color }}">{{ $label }}</span>
        </div>
    @endforeach
    <div class="wedit-scope">{{ __('bikube.worker_profiles.next_action') }}: {{ __('bikube.worker_profiles.next_action_profile') }}</div>
</div>

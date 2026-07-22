<x-filament-panels::page>
    @php($money = static fn (int $ore): string => 'NOK '.number_format($ore / 100, 2, '.', ','))
    <div class="space-y-6">
        <div class="rounded-xl border border-sky-300 bg-sky-50 p-5 text-sky-950 dark:border-sky-700 dark:bg-sky-950/40 dark:text-sky-100">
            <div class="flex items-start gap-3">
                <x-filament::icon icon="heroicon-o-lock-closed" class="mt-0.5 h-6 w-6 shrink-0" />
                <div><h2 class="font-semibold">Strictly read-only safety evidence</h2><p class="mt-1 text-sm">This OS cannot approve or revoke participants, change the kill switch, repair counters, or mutate reward policy, accounting, safety state, events, or audit decisions.</p></div>
            </div>
        </div>

        @if($control['status'] === 'anomaly')
            <div class="rounded-xl border border-red-300 bg-red-50 p-5 text-red-950 dark:border-red-700 dark:bg-red-950/40 dark:text-red-100"><h2 class="font-semibold">Safety anomalies detected</h2><p class="mt-1 text-sm">{{ $control['message'] }}</p></div>
        @elseif(in_array($control['status'], ['empty', 'unavailable'], true))
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100"><h2 class="font-semibold">Healthy empty state · Fail closed</h2><p class="mt-1 text-sm">{{ $control['message'] }}</p>@if($control['missing_tables'] !== [])<p class="mt-2 font-mono text-xs">Unavailable: {{ implode(', ', $control['missing_tables']) }}</p>@endif</div>
        @else
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-5 text-emerald-950 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-100"><h2 class="font-semibold">Healthy safety control</h2><p class="mt-1 text-sm">{{ $control['message'] }}</p></div>
        @endif

        <div class="grid gap-4 lg:grid-cols-3">
            <x-filament::section heading="Resolved policy source">
                <div class="space-y-3 text-sm">
                    <div><div class="text-xs font-medium uppercase text-gray-500">Source</div><div class="mt-1 font-semibold">{{ $control['policy'] ? 'Database policy · version '.$control['policy']['version'] : ($control['source'] === 'legacy_config' ? 'No active database policy · legacy config fallback' : 'No active database policy') }}</div></div>
                    <div><div class="text-xs font-medium uppercase text-gray-500">Effective</div><div>{{ $control['policy'] ? ($control['policy']['effective_from']?->toDateTimeString() ?? '—') : '—' }}</div></div>
                    <div><div class="text-xs font-medium uppercase text-gray-500">Runtime posture</div><div class="font-semibold">{{ $control['fail_closed'] ? 'Fail closed' : 'Evidence consistent' }}</div></div>
                </div>
            </x-filament::section>
            <x-filament::section heading="Safety contract">
                <div class="space-y-3 text-sm">
                    <div class="font-semibold">{{ $control['contract']['valid'] && $control['contract']['checksum_matches'] ? 'Valid · checksum matches' : ($control['contract']['valid'] ? 'Valid contract · checksum mismatch or state absent' : 'Unavailable or invalid') }}</div>
                    <div><div class="text-xs font-medium uppercase text-gray-500">Expected</div><div class="break-all font-mono text-xs">{{ $control['contract']['expected_checksum'] ?? '—' }}</div></div>
                    <div><div class="text-xs font-medium uppercase text-gray-500">Stored</div><div class="break-all font-mono text-xs">{{ $control['contract']['stored_checksum'] ?? '—' }}</div></div>
                </div>
            </x-filament::section>
            <x-filament::section heading="Kill switch">
                @if($control['state'])
                    <div class="space-y-3 text-sm"><div class="text-2xl font-bold {{ $control['state']['engaged'] ? 'text-red-700 dark:text-red-300' : 'text-emerald-700 dark:text-emerald-300' }}">{{ $control['state']['engaged'] ? 'ENGAGED' : 'DISENGAGED' }}</div><div class="font-semibold">Generation {{ $control['state']['generation'] }}</div><div><span class="text-gray-500">Reason:</span> <span class="font-mono text-xs">{{ $control['state']['reason'] }}</span></div><div><span class="text-gray-500">Actor:</span> {{ $control['state']['actor'] }}</div><div><span class="text-gray-500">Changed:</span> {{ $control['state']['changed_at']?->toDateTimeString() ?? '—' }}</div></div>
                @else
                    <div class="text-sm text-amber-700 dark:text-amber-300">No safety state. Runtime must remain fail closed.</div>
                @endif
            </x-filament::section>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-filament::section heading="Current-period budget" description="{{ $control['period'] ? $control['period']['start'].' · '.$control['period']['timezone'] : 'No active period' }}">
                <div class="grid grid-cols-3 gap-3 text-sm"><div><div class="text-xs uppercase text-gray-500">Limit</div><div class="mt-1 font-semibold">{{ $money($control['budget']['limit_ore']) }}</div></div><div><div class="text-xs uppercase text-gray-500">Used</div><div class="mt-1 font-semibold">{{ $money($control['budget']['used_ore']) }}</div></div><div><div class="text-xs uppercase text-gray-500">Remaining</div><div class="mt-1 font-semibold">{{ $money($control['budget']['remaining_ore']) }}</div></div></div>
                <p class="mt-4 text-xs text-gray-500">{{ number_format($control['budget']['points_issued']) }} points · {{ number_format($control['budget']['grants_issued']) }} grants</p>
            </x-filament::section>
            <x-filament::section heading="Per-user cap summary">
                <div class="grid grid-cols-2 gap-3 text-sm"><div><div class="text-xs uppercase text-gray-500">Policy cap</div><div class="mt-1 text-xl font-semibold">{{ number_format($control['user_cap']['limit_points']) }}</div></div><div><div class="text-xs uppercase text-gray-500">Tracked users</div><div class="mt-1 text-xl font-semibold">{{ number_format($control['user_cap']['users']) }}</div></div><div><div class="text-xs uppercase text-gray-500">Highest issued</div><div class="font-semibold">{{ number_format($control['user_cap']['highest_issued']) }}</div></div><div><div class="text-xs uppercase text-gray-500">At / over cap</div><div class="font-semibold">{{ number_format($control['user_cap']['at_or_over']) }}</div></div></div>
            </x-filament::section>
            <x-filament::section heading="Approved pilot cohort">
                <div class="text-2xl font-semibold">{{ number_format($control['cohort']['approved']) }} / {{ number_format($control['cohort']['limit']) }}</div><p class="mt-1 text-xs text-gray-500">{{ $control['cohort']['enforced'] ? 'Cohort enforcement enabled' : 'Cohort enforcement disabled by policy' }}</p>
            </x-filament::section>
        </div>

        @if($control['anomalies'] !== [])
            <x-filament::section heading="Anomaly evidence"><ul class="space-y-2 text-sm">@foreach($control['anomalies'] as $anomaly)<li class="rounded-lg border border-red-200 bg-red-50 p-3 font-medium text-red-900 dark:border-red-800 dark:bg-red-950/30 dark:text-red-100">{{ $anomaly }}</li>@endforeach</ul></x-filament::section>
        @endif

        <x-filament::section heading="Approved participant list">
            <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b dark:border-white/10"><th class="p-2">Participant</th><th class="p-2">Approved by</th><th class="p-2">Approved at</th></tr></thead><tbody>@forelse($control['cohort']['participants'] as $participant)<tr class="border-b dark:border-white/10"><td class="p-2"><div class="font-medium">{{ $participant['name'] }}</div><div class="text-xs text-gray-500">{{ $participant['email'] ?? 'User #'.$participant['user_id'] }}</div></td><td class="p-2">{{ $participant['approved_by'] }}</td><td class="p-2">{{ $participant['approved_at']?->toDateTimeString() ?? '—' }}</td></tr>@empty<tr><td colspan="3" class="p-6 text-center text-gray-500">No approved pilot participants.</td></tr>@endforelse</tbody></table></div>
        </x-filament::section>

        <x-filament::section heading="Recent safety denials and events" description="Latest 25 append-only safety events for the active policy.">
            <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b dark:border-white/10"><th class="p-2">Time</th><th class="p-2">Event / operation</th><th class="p-2">Reason</th><th class="p-2">Subject / actor</th><th class="p-2">Evidence</th></tr></thead><tbody>@forelse($control['events'] as $event)<tr class="border-b align-top dark:border-white/10"><td class="p-2 whitespace-nowrap">{{ $event['created_at']?->toDateTimeString() ?? '—' }}</td><td class="p-2"><div class="font-mono text-xs font-semibold">{{ $event['event_type'] }}</div><div class="text-xs text-gray-500">{{ $event['operation'] }}</div></td><td class="p-2 font-mono text-xs">{{ $event['reason_code'] }}</td><td class="p-2"><div>{{ $event['user'] ?? '—' }}</div><div class="text-xs text-gray-500">Actor: {{ $event['actor'] ?? 'system' }}</div></td><td class="p-2 font-mono text-xs">{{ number_format($event['points']) }} pts · {{ $money($event['liability_ore']) }}<br>{{ json_encode($event['context'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</td></tr>@empty<tr><td colspan="5" class="p-6 text-center text-gray-500">No safety events for the active policy.</td></tr>@endforelse</tbody></table></div>
        </x-filament::section>

        <x-filament::section heading="Related RewardAdminAudit decisions" description="Latest 25 reward_safety decisions; snapshots remain in the immutable audit record.">
            <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b dark:border-white/10"><th class="p-2">Time</th><th class="p-2">Decision</th><th class="p-2">Actor</th><th class="p-2">Reason</th><th class="p-2">Correlation</th></tr></thead><tbody>@forelse($control['audits'] as $audit)<tr class="border-b dark:border-white/10"><td class="p-2 whitespace-nowrap">{{ $audit['created_at']?->toDateTimeString() ?? '—' }}</td><td class="p-2"><div class="font-mono text-xs font-semibold">{{ $audit['action'] }}</div><div class="text-xs text-gray-500">{{ $audit['entity_type'] }} #{{ $audit['entity_id'] }}</div></td><td class="p-2">{{ $audit['actor'] }}</td><td class="p-2 font-mono text-xs">{{ $audit['reason_code'] }}</td><td class="p-2 font-mono text-xs">{{ $audit['correlation_id'] }}</td></tr>@empty<tr><td colspan="5" class="p-6 text-center text-gray-500">No related safety decisions.</td></tr>@endforelse</tbody></table></div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

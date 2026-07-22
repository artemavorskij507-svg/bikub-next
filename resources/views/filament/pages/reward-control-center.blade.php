<x-filament-panels::page>
    @php($tabs = ['overview' => 'Overview', 'policies' => 'Policies', 'safety' => 'Safety', 'customers' => 'Customers', 'transactions' => 'Transactions', 'reconciliation' => 'Reconciliation', 'audit' => 'Audit'])
    @php($active = $activeTab ?? 'overview')
    <div class="space-y-6">
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100">
            <div class="flex items-start gap-3">
                <x-filament::icon icon="heroicon-o-lock-closed" class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="text-sm font-medium">Production disabled — observe-only Control Center. This module cannot create, edit, approve, activate, or retire policy, grants, redemptions, or safety state.</p>
            </div>
        </div>

        <nav class="flex flex-wrap gap-1 overflow-x-auto rounded-xl border border-gray-200 bg-white p-1 dark:border-white/10 dark:bg-white/5">
            @foreach($tabs as $key => $label)
                <a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab={{ $key }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium {{ $active === $key ? 'bg-emerald-600 text-white' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10' }}">{{ $label }}</a>
            @endforeach
        </nav>

        {{-- OVERVIEW --}}
        @if($active === 'overview')
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-filament::section heading="Policy state">
                    <div class="text-sm">Source: <span class="font-mono">{{ $resolved['source'] ?? 'unknown' }}</span></div>
                    <div class="text-sm">Resolved: {{ isset($resolved['policy']) && $resolved['policy'] ? 'Version '.$resolved['policy']->version : 'No active database policy' }}</div>
                    <div class="mt-1 text-sm font-semibold text-amber-700 dark:text-amber-300">Read-only / production disabled</div>
                </x-filament::section>
                <x-filament::section heading="Kill switch">
                    <div class="text-2xl font-bold {{ ($safety['state']['engaged'] ?? false) ? 'text-red-600 dark:text-red-300' : 'text-emerald-600 dark:text-emerald-300' }}">{{ ($safety['state']['engaged'] ?? false) ? 'ENGAGED' : 'DISENGAGED' }}</div>
                    <div class="text-xs text-gray-500">Generation {{ $safety['state']['generation'] ?? '—' }}</div>
                </x-filament::section>
                <x-filament::section heading="Budget (current period)">
                    <div class="text-sm">Used: {{ number_format($safety['budget']['used_ore'] ?? 0) }} / {{ number_format($safety['budget']['limit_ore'] ?? 0) }} øre</div>
                    <div class="text-xs text-gray-500">{{ number_format($safety['budget']['points_issued'] ?? 0) }} pts · {{ number_format($safety['budget']['grants_issued'] ?? 0) }} grants</div>
                </x-filament::section>
            </div>

            <x-filament::section heading="Key metrics">
                <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-3 lg:grid-cols-6">
                    <div><div class="text-xs uppercase text-gray-500">Grants</div><div class="text-xl font-semibold">{{ number_format($kpis['grants'] ?? 0) }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Customers</div><div class="text-xl font-semibold">{{ number_format($kpis['active_customers'] ?? 0) }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Ledger</div><div class="text-xl font-semibold">{{ number_format($kpis['ledger_entries'] ?? 0) }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Redemptions</div><div class="text-xl font-semibold">{{ number_format($kpis['redemptions'] ?? 0) }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Reversals</div><div class="text-xl font-semibold">{{ number_format($kpis['reversals'] ?? 0) }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Anomalies</div><div class="text-xl font-semibold {{ ($kpis['anomalies'] ?? 0) ? 'text-red-600' : 'text-emerald-600' }}">{{ number_format($kpis['anomalies'] ?? 0) }}</div></div>
                </div>
            </x-filament::section>

            <x-filament::section heading="Cohort">
                <div class="text-2xl font-semibold">{{ number_format($safety['cohort']['approved'] ?? 0) }} / {{ number_format($safety['cohort']['limit'] ?? 0) }}</div>
                <div class="text-xs text-gray-500">{{ ($safety['cohort']['enforced'] ?? false) ? 'Cohort enforcement enabled' : 'Cohort enforcement disabled' }}</div>
            </x-filament::section>

            <x-filament::section heading="Recent operations">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b dark:border-white/10"><th class="p-2">Time</th><th class="p-2">Type</th><th class="p-2">Customer</th><th class="p-2">Detail</th></tr></thead>
                        <tbody>
                        @forelse($recent as $row)
                            <tr class="border-b dark:border-white/10">
                                <td class="p-2 whitespace-nowrap">{{ $row->created_at?->toDateTimeString() ?? '—' }}</td>
                                <td class="p-2"><span class="rounded bg-gray-100 px-2 py-0.5 text-xs uppercase dark:bg-white/10">{{ $row->type }}</span></td>
                                <td class="p-2">{{ $row->customer }}</td>
                                <td class="p-2">{{ $row->detail }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-gray-500">No operations yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

        {{-- POLICIES --}}
        @elseif($active === 'policies')
            <x-filament::section heading="Resolved policy source">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><div class="text-xs uppercase text-gray-500">Source</div><div class="mt-1 font-mono text-sm">{{ $resolved['source'] ?? 'unknown' }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Resolved version</div><div class="mt-1 text-sm">{{ isset($resolved['policy']) && $resolved['policy'] ? 'Version '.$resolved['policy']->version : 'No active database policy' }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Release mode</div><div class="mt-1 text-sm font-semibold text-amber-700 dark:text-amber-300">Read-only / production disabled</div></div>
                </div>
            </x-filament::section>
            <x-filament::section heading="Immutable policy versions">
                <div class="space-y-4">
                    @forelse($policies as $policy)
                        <article class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div><span class="text-lg font-semibold">Version {{ $policy->version }}</span> <span class="ml-2 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium uppercase dark:bg-white/10">{{ $policy->state }}</span></div>
                                <div class="text-xs text-gray-500">Effective {{ $policy->effective_from?->toDateTimeString() ?? '—' }}</div>
                            </div>
                            <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-5">
                                @foreach([['Created',$policy->created_by,$policy->created_at],['Submitted',$policy->submitted_by,$policy->submitted_at],['Approved',$policy->approved_by,$policy->approved_at],['Activated',$policy->activated_by,$policy->activated_at],['Retired',$policy->retired_by,$policy->retired_at]] as [$label,$actorId,$timestamp])
                                    <div><div class="text-xs uppercase text-gray-500">{{ $label }}</div><div>{{ $actorId ? ($actors[$actorId] ?? 'User #'.$actorId) : '—' }}</div><div class="text-xs text-gray-500">{{ $timestamp?->toDateTimeString() ?? '—' }}</div></div>
                                @endforeach
                            </div>
                            <details class="mt-4 rounded-lg bg-gray-50 p-3 dark:bg-white/5"><summary class="cursor-pointer font-medium">Immutable rules</summary><pre class="mt-3 overflow-x-auto whitespace-pre-wrap text-xs">{{ json_encode($policy->rules ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></details>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-gray-300 p-6 text-sm text-gray-500 dark:border-white/20">No database policy exists. The resolved source above remains the read-only fallback.</div>
                    @endforelse
                </div>
            </x-filament::section>
            <x-filament::section heading="Legacy configuration provenance">
                <pre class="max-h-96 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-950 p-4 text-xs text-gray-100">{{ json_encode($legacy, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            </x-filament::section>

        {{-- SAFETY --}}
        @elseif($active === 'safety')
            @php($control = $control ?? $safety)
            @if(($control['status'] ?? '') === 'anomaly')
                <div class="rounded-xl border border-red-300 bg-red-50 p-5 text-red-950 dark:border-red-700 dark:bg-red-950/40 dark:text-red-100"><h2 class="font-semibold">Safety anomalies detected</h2><p class="mt-1 text-sm">{{ $control['message'] ?? '' }}</p></div>
            @elseif(in_array($control['status'] ?? '', ['empty','unavailable'], true))
                <div class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100"><h2 class="font-semibold">Healthy empty state · Fail closed</h2><p class="mt-1 text-sm">{{ $control['message'] ?? '' }}</p></div>
            @else
                <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-5 text-emerald-950 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-100"><h2 class="font-semibold">Healthy safety control</h2><p class="mt-1 text-sm">{{ $control['message'] ?? '' }}</p></div>
            @endif
            <div class="grid gap-4 lg:grid-cols-3">
                <x-filament::section heading="Resolved policy source">
                    <div class="space-y-3 text-sm">
                        <div><div class="text-xs uppercase text-gray-500">Source</div><div class="mt-1 font-semibold">{{ $control['source'] ?? 'unknown' }}</div></div>
                        <div><div class="text-xs uppercase text-gray-500">Runtime posture</div><div class="font-semibold">{{ ($control['fail_closed'] ?? false) ? 'Fail closed' : 'Evidence consistent' }}</div></div>
                    </div>
                </x-filament::section>
                <x-filament::section heading="Kill switch">
                    @if(! empty($control['state']))
                        <div class="text-2xl font-bold {{ ($control['state']['engaged'] ?? false) ? 'text-red-600 dark:text-red-300' : 'text-emerald-600 dark:text-emerald-300' }}">{{ ($control['state']['engaged'] ?? false) ? 'ENGAGED' : 'DISENGAGED' }}</div>
                        <div class="text-sm">Generation {{ $control['state']['generation'] ?? '—' }}</div>
                        <div class="text-xs text-gray-500">Reason: {{ $control['state']['reason'] ?? '—' }}</div>
                    @else
                        <div class="text-sm text-amber-700 dark:text-amber-300">No safety state. Runtime must remain fail closed.</div>
                    @endif
                </x-filament::section>
                <x-filament::section heading="Current-period budget">
                    <div class="grid grid-cols-3 gap-3 text-sm">
                        <div><div class="text-xs uppercase text-gray-500">Limit</div><div class="font-semibold">{{ number_format($control['budget']['limit_ore'] ?? 0) }} øre</div></div>
                        <div><div class="text-xs uppercase text-gray-500">Used</div><div class="font-semibold">{{ number_format($control['budget']['used_ore'] ?? 0) }} øre</div></div>
                        <div><div class="text-xs uppercase text-gray-500">Remaining</div><div class="font-semibold">{{ number_format($control['budget']['remaining_ore'] ?? 0) }} øre</div></div>
                    </div>
                </x-filament::section>
            </div>
            @if(! empty($control['anomalies']))
                <x-filament::section heading="Anomaly evidence"><ul class="space-y-2 text-sm">@foreach($control['anomalies'] as $anomaly)<li class="rounded-lg border border-red-200 bg-red-50 p-3 font-medium text-red-900 dark:border-red-800 dark:bg-red-950/30 dark:text-red-100">{{ $anomaly }}</li>@endforeach</ul></x-filament::section>
            @endif

        {{-- CUSTOMERS --}}
        @elseif($active === 'customers')
            <x-filament::section heading="Customers (balances, pending, lifetime earned/spent, debt)">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b dark:border-white/10"><th class="p-2">Customer</th><th class="p-2">Balance</th><th class="p-2">Pending</th><th class="p-2">Lifetime earned</th><th class="p-2">Lifetime spent</th><th class="p-2">Debt</th><th class="p-2"></th></tr></thead>
                        <tbody>
                        @forelse($balancesItems as $b)
                            <tr class="border-b dark:border-white/10">
                                <td class="p-2"><div class="font-medium">{{ $b->user?->name ?? 'User #'.$b->user_id }}</div><div class="text-xs text-gray-500">{{ $b->user?->email ?? '' }}</div></td>
                                <td class="p-2">{{ number_format($b->points_balance) }} pts</td>
                                <td class="p-2">{{ number_format($b->points_pending) }}</td>
                                <td class="p-2">{{ number_format($b->points_lifetime_earned) }}</td>
                                <td class="p-2">{{ number_format($b->points_lifetime_spent) }}</td>
                                <td class="p-2 {{ $b->points_debt > 0 ? 'text-red-600' : '' }}">{{ number_format($b->points_debt) }}</td>
                                <td class="p-2"><a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=customers&userId={{ $b->user_id }}" class="text-emerald-600 hover:underline dark:text-emerald-300">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-6 text-center text-gray-500">No customer balances yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if($balancesLastPage > 1)
                <div class="mt-3 flex gap-2 text-sm">
                    @if($balancesPage > 1)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=customers&page={{ $balancesPage - 1 }}" class="rounded-lg bg-gray-100 px-3 py-1.5 dark:bg-white/10">← Prev</a>@endif
                    <span class="px-3 py-1.5">Page {{ $balancesPage }} / {{ $balancesLastPage }}</span>
                    @if($balancesPage < $balancesLastPage)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=customers&page={{ $balancesPage + 1 }}" class="rounded-lg bg-gray-100 px-3 py-1.5 dark:bg-white/10">Next →</a>@endif
                </div>
                @endif
            </x-filament::section>

        {{-- TRANSACTIONS --}}
        @elseif($active === 'transactions')
            @php($txnTypes = ['all' => 'All', 'grant' => 'Grants', 'ledger' => 'Ledger', 'redemption' => 'Redemptions', 'reversal' => 'Reversals'])
            <div class="flex flex-wrap gap-1">
                @foreach($txnTypes as $k => $l)
                    <a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=transactions&txnType={{ $k }}" class="rounded-lg px-3 py-1.5 text-sm {{ ($txnType ?? 'all') === $k ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300' }}">{{ $l }}</a>
                @endforeach
            </div>
            <x-filament::section heading="Transactions">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b dark:border-white/10"><th class="p-2">Time</th><th class="p-2">Type</th><th class="p-2">Customer</th><th class="p-2">Detail</th><th class="p-2">State</th></tr></thead>
                        <tbody>
                        @forelse($rowsItems as $row)
                            <tr class="border-b dark:border-white/10">
                                <td class="p-2 whitespace-nowrap">{{ is_object($row->created_at) ? ($row->created_at->toDateTimeString() ?? '—') : ($row->created_at ?? '—') }}</td>
                                <td class="p-2"><span class="rounded bg-gray-100 px-2 py-0.5 text-xs uppercase dark:bg-white/10">{{ $row->type }}</span></td>
                                <td class="p-2">{{ $row->customer }}</td>
                                <td class="p-2">{{ $row->detail }}</td>
                                <td class="p-2">{{ $row->state ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-gray-500">No transactions for this filter.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if($rowsLastPage > 1)
                <div class="mt-3 flex gap-2 text-sm">
                    @if($rowsPage > 1)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=transactions&txnType={{ $txnType }}&page={{ $rowsPage - 1 }}" class="rounded-lg bg-gray-100 px-3 py-1.5 dark:bg-white/10">← Prev</a>@endif
                    <span class="px-3 py-1.5">Page {{ $rowsPage }} / {{ $rowsLastPage }}</span>
                    @if($rowsPage < $rowsLastPage)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=transactions&txnType={{ $txnType }}&page={{ $rowsPage + 1 }}" class="rounded-lg bg-gray-100 px-3 py-1.5 dark:bg-white/10">Next →</a>@endif
                </div>
                @endif
            </x-filament::section>

        {{-- RECONCILIATION --}}
        @elseif($active === 'reconciliation')
            <x-filament::section heading="Reconciliation — problems only">
                <div class="mb-3 text-sm text-gray-500">Scope: {{ $report['scope'] ?? 'global' }} · Users: {{ $report['summary']['users'] ?? 0 }} · Anomalies: <span class="{{ ($report['summary']['anomalies'] ?? 0) ? 'font-semibold text-red-600' : 'text-emerald-600' }}">{{ $report['summary']['anomalies'] ?? 0 }}</span></div>
                @if(($report['anomalies'] ?? []) === [])
                    <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-100">No reconciliation anomalies detected.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead><tr class="border-b dark:border-white/10"><th class="p-2">Code</th><th class="p-2">User</th><th class="p-2">Entity</th><th class="p-2">Expected</th><th class="p-2">Actual</th><th class="p-2">Reason</th></tr></thead>
                            <tbody>
                            @foreach($report['anomalies'] as $a)
                                <tr class="border-b dark:border-white/10">
                                    <td class="p-2 font-mono text-xs">{{ $a['code'] }}</td>
                                    <td class="p-2">{{ $a['user_id'] }}</td>
                                    <td class="p-2">{{ $a['entity_type'] }} #{{ $a['entity_id'] }}</td>
                                    <td class="p-2 font-mono text-xs">{{ is_scalar($a['expected']) ? $a['expected'] : json_encode($a['expected']) }}</td>
                                    <td class="p-2 font-mono text-xs">{{ is_scalar($a['actual']) ? $a['actual'] : json_encode($a['actual']) }}</td>
                                    <td class="p-2 text-xs text-gray-500">Mismatch between derived accounting and stored value.</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>

        {{-- AUDIT --}}
        @elseif($active === 'audit')
            <x-filament::section heading="Unified audit log">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b dark:border-white/10"><th class="p-2">Time</th><th class="p-2">Action</th><th class="p-2">Actor</th><th class="p-2">Entity</th><th class="p-2">Reason</th><th class="p-2">Correlation</th></tr></thead>
                        <tbody>
                        @forelse($audits as $audit)
                            <tr class="border-b dark:border-white/10">
                                <td class="p-2 whitespace-nowrap">{{ is_object($audit->created_at) ? ($audit->created_at->toDateTimeString() ?? '—') : ($audit->created_at ?? '—') }}</td>
                                <td class="p-2 font-mono text-xs font-semibold">{{ $audit->action }}</td>
                                <td class="p-2">{{ $audit->actor?->name ?? 'User #'.$audit->actor_id }}</td>
                                <td class="p-2 text-xs">{{ $audit->entity_type }} #{{ $audit->entity_id }}</td>
                                <td class="p-2 font-mono text-xs">{{ $audit->reason_code }}</td>
                                <td class="p-2 font-mono text-xs">{{ $audit->correlation_id }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-gray-500">No audit entries.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

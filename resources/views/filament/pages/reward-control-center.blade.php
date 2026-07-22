<x-filament-panels::page>
    @php($tabs = ['overview' => 'Overview', 'customers' => 'Customers', 'operations' => 'Activity', 'control' => 'Control & Audit'])
    @php($active = $activeTab ?? 'overview')
    @php($c = $cockpit ?? [])
    @php($isDraft = ($c['has_policy'] ?? false) && ($c['policy']['state'] ?? null) === 'draft')
    <div class="space-y-6">
        {{-- Observe-only banner --}}
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100">
            <div class="flex items-start gap-3">
                <x-filament::icon icon="heroicon-o-lock-closed" class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="text-sm font-medium">Production disabled — observe-only Owner Cockpit. This module cannot create, edit, approve, activate, or retire policy, grants, redemptions, or safety state.</p>
            </div>
        </div>

        {{-- Draft status banner --}}
        @if($isDraft)
            <div class="rounded-xl border border-red-300 bg-red-50 p-4 text-red-950 dark:border-red-700 dark:bg-red-950/40 dark:text-red-100">
                <div class="flex items-center gap-3">
                    <span class="rounded-md bg-red-600 px-2 py-1 text-xs font-bold uppercase tracking-wide text-white">Draft</span>
                    <span class="rounded-md bg-gray-700 px-2 py-1 text-xs font-bold uppercase tracking-wide text-white">Not Active</span>
                    <span class="rounded-md bg-gray-700 px-2 py-1 text-xs font-bold uppercase tracking-wide text-white">No Economic Operations</span>
                    <span class="text-sm font-semibold">Reward Program v{{ $c['policy']['version'] ?? 1 }} is configured but not active. Earning, redemption and points are fully disabled.</span>
                </div>
            </div>
        @endif

        {{-- Styled tabs --}}
        <nav lang="en" class="flex flex-wrap gap-2 rounded-xl border border-gray-200 bg-white p-2 dark:border-white/10 dark:bg-white/5" style="flex-wrap: wrap;">
            @foreach($tabs as $key => $label)
                @php($url = \Illuminate\Support\Facades\Request::url().'?activeTab='.$key)
                <a href="{{ $url }}" class="rounded-lg px-4 py-2 text-sm font-semibold {{ $active === $key ? 'bg-emerald-600 text-white shadow' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-200' }}">{{ $label }}</a>
            @endforeach
        </nav>

        {{-- ===================== OVERVIEW ===================== --}}
        @if($active === 'overview')
            <div class="grid gap-4 lg:grid-cols-3">
                <x-filament::section heading="Program status">
                    <div class="text-sm">State:
                        @if($c['has_policy'] ?? false)
                            <span class="font-semibold {{ $isDraft ? 'text-red-600 dark:text-red-300' : 'text-emerald-600 dark:text-emerald-300' }}">{{ strtoupper($c['policy']['state']) }}</span>
                            · Version {{ $c['policy']['version'] ?? '—' }}
                        @else
                            <span class="font-semibold text-gray-500">No policy</span>
                        @endif
                    </div>
                    <div class="mt-1 text-sm">Program enabled: <span class="font-semibold">{{ ($c['program_enabled'] ?? false) ? 'Yes' : 'No' }}</span></div>
                </x-filament::section>

                <x-filament::section heading="Draft / Active policy">
                    <div class="text-sm">Version: <span class="font-semibold">{{ $c['policy']['version'] ?? '—' }}</span></div>
                    <div class="text-sm">State: <span class="font-semibold">{{ strtoupper($c['policy']['state'] ?? 'none') }}</span></div>
                    <div class="text-sm">Effective: {{ $c['policy']['effective_from'] ?? '—' }}</div>
                    <div class="mt-1 text-xs text-amber-700 dark:text-amber-300">Displayed from database policy, not legacy config.</div>
                </x-filament::section>

                <x-filament::section heading="Kill switch">
                    @php($ks = $c['kill_switch'] ?? ['engaged'=>false])
                    <div class="text-2xl font-bold {{ ($ks['engaged'] ?? false) ? 'text-red-600 dark:text-red-300' : 'text-emerald-600 dark:text-emerald-300' }}">{{ ($ks['engaged'] ?? false) ? 'ENGAGED' : 'DISENGAGED' }}</div>
                    <div class="text-xs text-gray-500">Generation {{ $ks['generation'] ?? '—' }}</div>
                    @if(($ks['reason'] ?? null))
                        <div class="mt-1 text-xs text-gray-500">Reason: {{ $ks['reason'] }}</div>
                    @endif
                </x-filament::section>

                <x-filament::section heading="Earning status">
                    <div class="text-2xl font-bold {{ ($c['earning_enabled'] ?? false) ? 'text-emerald-600' : 'text-red-600 dark:text-red-300' }}">{{ ($c['earning_enabled'] ?? false) ? 'ENABLED' : 'DISABLED' }}</div>
                    <div class="text-xs text-gray-500">Per-user monthly cap: {{ number_format($c['per_user_monthly_cap_points'] ?? 0) }} pts</div>
                </x-filament::section>

                <x-filament::section heading="Redemption status">
                    <div class="text-2xl font-bold {{ ($c['redemption_enabled'] ?? false) ? 'text-emerald-600' : 'text-red-600 dark:text-red-300' }}">{{ ($c['redemption_enabled'] ?? false) ? 'ENABLED' : 'DISABLED' }}</div>
                    <div class="text-xs text-gray-500">Referrals: {{ ($c['referrals_enabled'] ?? false) ? 'enabled' : 'disabled' }}</div>
                </x-filament::section>

                <x-filament::section heading="Monthly budget">
                    <div class="text-sm">Used: <span class="font-semibold">{{ number_format($c['monthly_budget_used_ore'] ?? 0) }}</span> / {{ number_format($c['monthly_budget_ore'] ?? 0) }} øre</div>
                    <div class="text-sm">Remaining: {{ number_format($c['monthly_budget_remaining_ore'] ?? 0) }} øre</div>
                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
                        @php($pct = ($c['monthly_budget_ore'] ?? 0) > 0 ? min(100, (int) (100 * ($c['monthly_budget_used_ore'] ?? 0) / $c['monthly_budget_ore'])) : 0)
                        <div class="h-full bg-emerald-500" style="width: {{ $pct }}%"></div>
                    </div>
                </x-filament::section>

                <x-filament::section heading="Cohort">
                    <div class="text-2xl font-semibold">{{ number_format($c['cohort_approved'] ?? 0) }} / {{ number_format($c['cohort_limit'] ?? 0) }}</div>
                    <div class="text-xs text-gray-500">{{ ($c['cohort_enforced'] ?? false) ? 'Cohort enforcement enabled' : 'Cohort enforcement disabled' }}</div>
                </x-filament::section>

                <x-filament::section heading="Totals (points)">
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div><div class="text-xs uppercase text-gray-500">Available</div><div class="text-lg font-semibold">{{ number_format($totals['available'] ?? 0) }}</div></div>
                        <div><div class="text-xs uppercase text-gray-500">Pending</div><div class="text-lg font-semibold">{{ number_format($totals['pending'] ?? 0) }}</div></div>
                        <div><div class="text-xs uppercase text-gray-500">Debt</div><div class="text-lg font-semibold {{ ($totals['debt'] ?? 0) > 0 ? 'text-red-600' : '' }}">{{ number_format($totals['debt'] ?? 0) }}</div></div>
                        <div><div class="text-xs uppercase text-gray-500">Users</div><div class="text-lg font-semibold">{{ number_format($totals['users'] ?? 0) }}</div></div>
                    </div>
                </x-filament::section>

                <x-filament::section heading="Reconciliation health">
                    @php($anom = $totals['anomalies'] ?? 0)
                    <div class="text-2xl font-bold {{ $anom > 0 ? 'text-red-600 dark:text-red-300' : 'text-emerald-600 dark:text-emerald-300' }}">{{ $anom > 0 ? $anom.' anomaly(ies)' : 'HEALTHY' }}</div>
                    <div class="text-xs text-gray-500">{{ $totals['users'] ?? 0 }} user(s) scanned</div>
                </x-filament::section>
            </div>

            <x-filament::section heading="Recent important events">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b dark:border-white/10"><th class="p-2">Time</th><th class="p-2">Type</th><th class="p-2">Actor</th><th class="p-2">Detail</th></tr></thead>
                        <tbody>
                        @forelse($audits as $row)
                            <tr class="border-b dark:border-white/10">
                                <td class="p-2 whitespace-nowrap">{{ is_object($row->created_at) ? ($row->created_at->toDateTimeString() ?? '—') : ($row->created_at ?? '—') }}</td>
                                <td class="p-2"><span class="rounded bg-gray-100 px-2 py-0.5 text-xs uppercase dark:bg-white/10">{{ $row->type }}</span></td>
                                <td class="p-2">{{ $row->customer }}</td>
                                <td class="p-2">{{ $row->detail }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-gray-500">No recent events.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

        {{-- ===================== CUSTOMERS ===================== --}}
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
                                <td class="p-2"><a href="/admin/rewards-customer-detail?userId={{ $b->user_id }}" class="text-emerald-600 hover:underline dark:text-emerald-300">View</a></td>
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

        {{-- ===================== OPERATIONS ===================== --}}
        @elseif($active === 'operations')
            @php($txnTypes = ['all' => 'All', 'grant' => 'Grants', 'ledger' => 'Ledger', 'redemption' => 'Redemptions', 'reversal' => 'Reversals'])
            <div lang="en" class="flex flex-wrap gap-2" style="flex-wrap: wrap;">
                @foreach($txnTypes as $k => $l)
                    <a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=operations&txnType={{ $k }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ ($txnType ?? 'all') === $k ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300' }}">{{ $l }}</a>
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
                    @if($rowsPage > 1)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=operations&txnType={{ $txnType }}&page={{ $rowsPage - 1 }}" class="rounded-lg bg-gray-100 px-3 py-1.5 dark:bg-white/10">← Prev</a>@endif
                    <span class="px-3 py-1.5">Page {{ $rowsPage }} / {{ $rowsLastPage }}</span>
                    @if($rowsPage < $rowsLastPage)<a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=operations&txnType={{ $txnType }}&page={{ $rowsPage + 1 }}" class="rounded-lg bg-gray-100 px-3 py-1.5 dark:bg-white/10">Next →</a>@endif
                </div>
                @endif
            </x-filament::section>

        {{-- ===================== CONTROL & AUDIT ===================== --}}
        @elseif($active === 'control')
            <div class="grid gap-4 lg:grid-cols-2">
                {{-- Policies card --}}
                <x-filament::section heading="Policies">
                    <div class="space-y-3">
                        @forelse($policies as $policy)
                            <article class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div><span class="text-base font-semibold">Version {{ $policy->version }}</span> <span class="ml-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium uppercase dark:bg-white/10">{{ $policy->state }}</span></div>
                                    <div class="text-xs text-gray-500">Effective {{ $policy->effective_from?->toDateTimeString() ?? '—' }}</div>
                                </div>
                                <details class="mt-2 rounded-lg bg-gray-50 p-2 dark:bg-white/5"><summary class="cursor-pointer text-xs font-medium">Immutable rules</summary><pre class="mt-2 overflow-x-auto whitespace-pre-wrap text-xs">{{ json_encode($policy->rules ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></details>
                            </article>
                        @empty
                            <div class="rounded-xl border border-dashed border-gray-300 p-4 text-sm text-gray-500 dark:border-white/20">No database policy exists.</div>
                        @endforelse
                        <div class="rounded-lg bg-gray-50 p-2 text-xs dark:bg-white/5"><span class="font-semibold">Legacy config fallback:</span> {{ $legacy ? 'present' : 'absent' }}</div>
                    </div>
                </x-filament::section>

                {{-- Safety card --}}
                <x-filament::section heading="Safety control">
                    @php($ks = ($cockpit['kill_switch'] ?? null))
                    @php($budget = null)
                    @if(($cockpit['has_policy'] ?? false))
                        @php($budget = ['used_ore' => $cockpit['monthly_budget_used_ore'] ?? 0, 'limit_ore' => $cockpit['monthly_budget_ore'] ?? 0])
                    @endif
                    @if(($cockpit['has_policy'] ?? false) === false)
                        <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-amber-900 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100"><span class="font-semibold">No safety state</span> — no Reward Program policy exists; runtime must remain fail closed.</div>
                    @else
                        <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-100"><span class="font-semibold">Safety state persisted</span> for policy v{{ $cockpit['policy']['version'] ?? '—' }} ({{ strtoupper($cockpit['policy']['state'] ?? 'draft') }}).</div>
                    @endif
                    <div class="mt-3 space-y-2 text-sm">
                        <div><span class="text-xs uppercase text-gray-500">Source</span> <span class="font-semibold">database_policy</span></div>
                        <div><span class="text-xs uppercase text-gray-500">Posture</span> <span class="font-semibold">Fail closed (observe-only)</span></div>
                        @if($ks)
                            <div><span class="text-xs uppercase text-gray-500">Kill switch</span> <span class="font-semibold {{ ($ks['engaged'] ?? false) ? 'text-red-600 dark:text-red-300' : 'text-emerald-600 dark:text-emerald-300' }}">{{ ($ks['engaged'] ?? false) ? 'ENGAGED' : 'DISENGAGED' }}</span> (gen {{ $ks['generation'] ?? '—' }}{{ ($ks['reason'] ?? null) ? ' · '.$ks['reason'] : '' }})</div>
                        @else
                            <div><span class="text-xs uppercase text-gray-500">Kill switch</span> <span class="font-semibold text-amber-700 dark:text-amber-300">No safety state — fail closed</span></div>
                        @endif
                        @if($budget)
                            <div><span class="text-xs uppercase text-gray-500">Budget</span> {{ number_format($budget['used_ore']) }} / {{ number_format($budget['limit_ore']) }} øre</div>
                        @endif
                    </div>
                </x-filament::section>

                {{-- Reconciliation card --}}
                <x-filament::section heading="Reconciliation — problems only">
                    @php($report = $report ?? null)
                    <div class="mb-2 text-sm text-gray-500">Scope: {{ $report['scope'] ?? 'global' }} · Users: {{ $report['summary']['users'] ?? 0 }} · Anomalies: <span class="{{ ($report['summary']['anomalies'] ?? 0) ? 'font-semibold text-red-600' : 'text-emerald-600' }}">{{ $report['summary']['anomalies'] ?? 0 }}</span></div>
                    @if(($report['anomalies'] ?? []) === [])
                        <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-100">No reconciliation anomalies detected.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead><tr class="border-b dark:border-white/10"><th class="p-2">Code</th><th class="p-2">User</th><th class="p-2">Expected</th><th class="p-2">Actual</th></tr></thead>
                                <tbody>
                                @foreach($report['anomalies'] as $a)
                                    <tr class="border-b dark:border-white/10">
                                        <td class="p-2 font-mono text-xs">{{ $a['code'] }}</td>
                                        <td class="p-2">{{ $a['user_id'] }}</td>
                                        <td class="p-2 font-mono text-xs">{{ is_scalar($a['expected']) ? $a['expected'] : json_encode($a['expected']) }}</td>
                                        <td class="p-2 font-mono text-xs">{{ is_scalar($a['actual']) ? $a['actual'] : json_encode($a['actual']) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>

                {{-- Audit card --}}
                <x-filament::section heading="Unified audit log">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead><tr class="border-b dark:border-white/10"><th class="p-2">Time</th><th class="p-2">Action</th><th class="p-2">Actor</th><th class="p-2">Entity</th><th class="p-2">Reason</th></tr></thead>
                            <tbody>
                            @forelse($audits as $audit)
                                <tr class="border-b dark:border-white/10">
                                    <td class="p-2 whitespace-nowrap">{{ is_object($audit->created_at) ? ($audit->created_at->toDateTimeString() ?? '—') : ($audit->created_at ?? '—') }}</td>
                                    <td class="p-2 font-mono text-xs font-semibold">{{ $audit->action }}</td>
                                    <td class="p-2">{{ $audit->actor?->name ?? 'User #'.$audit->actor_id }}</td>
                                    <td class="p-2 text-xs">{{ $audit->entity_type }} #{{ $audit->entity_id }}</td>
                                    <td class="p-2 font-mono text-xs">{{ $audit->reason_code }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="p-6 text-center text-gray-500">No audit entries.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            </div>
        @endif
    </div>
</x-filament-panels::page>

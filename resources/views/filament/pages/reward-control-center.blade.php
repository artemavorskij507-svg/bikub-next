<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100">
            <div class="flex items-start gap-3">
                <x-filament::icon icon="heroicon-o-lock-closed" class="mt-0.5 h-6 w-6 shrink-0" />
                <div>
                    <h2 class="font-semibold">Production disabled — observe-only dashboard</h2>
                    <p class="mt-1 text-sm">Rewards earning, redemption, referrals, and policy lifecycle changes are disabled for this release. This page cannot create, edit, approve, activate, or retire policy versions.</p>
                </div>
            </div>
        </div>

        <x-filament::section heading="Resolved policy source" description="Runtime provenance only; this dashboard does not change resolution or customer behaviour.">
            <div class="grid gap-4 sm:grid-cols-3">
                <div><div class="text-xs font-medium uppercase text-gray-500">Source</div><div class="mt-1 font-mono text-sm">{{ $resolved['source'] }}</div></div>
                <div><div class="text-xs font-medium uppercase text-gray-500">Resolved version</div><div class="mt-1 text-sm">{{ $resolved['policy'] ? 'Version '.$resolved['policy']->version : 'No active database policy' }}</div></div>
                <div><div class="text-xs font-medium uppercase text-gray-500">Release mode</div><div class="mt-1 text-sm font-semibold text-amber-700 dark:text-amber-300">Read-only / production disabled</div></div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Immutable policy versions" description="Rules and lifecycle evidence are displayed exactly as stored.">
            <div class="space-y-4">
                @forelse($policies as $policy)
                    <article class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div><span class="text-lg font-semibold">Version {{ $policy->version }}</span> <span class="ml-2 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium uppercase dark:bg-white/10">{{ $policy->state }}</span></div>
                            <div class="text-xs text-gray-500">Effective {{ $policy->effective_from?->toDateTimeString() ?? '—' }}</div>
                        </div>
                        <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-5">
                            @foreach([
                                ['Created', $policy->created_by, $policy->created_at],
                                ['Submitted', $policy->submitted_by, $policy->submitted_at],
                                ['Approved', $policy->approved_by, $policy->approved_at],
                                ['Activated', $policy->activated_by, $policy->activated_at],
                                ['Retired', $policy->retired_by, $policy->retired_at],
                            ] as [$label, $actorId, $timestamp])
                                <div><div class="text-xs font-medium uppercase text-gray-500">{{ $label }}</div><div>{{ $actorId ? ($actors[$actorId] ?? 'User #'.$actorId) : '—' }}</div><div class="text-xs text-gray-500">{{ $timestamp?->toDateTimeString() ?? '—' }}</div></div>
                            @endforeach
                        </div>
                        <details class="mt-4 rounded-lg bg-gray-50 p-3 dark:bg-white/5">
                            <summary class="cursor-pointer font-medium">Immutable rules</summary>
                            <pre class="mt-3 overflow-x-auto whitespace-pre-wrap text-xs">{{ json_encode($policy->rules ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                        </details>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-gray-300 p-6 text-sm text-gray-500 dark:border-white/20">No database policy exists. The resolved source above remains the read-only fallback.</div>
                @endforelse
            </div>
        </x-filament::section>

        <x-filament::section heading="Legacy configuration provenance" description="Read-only fallback snapshot.">
            <pre class="max-h-96 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-950 p-4 text-xs text-gray-100">{{ json_encode($legacy, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </x-filament::section>
    </div>
</x-filament-panels::page>

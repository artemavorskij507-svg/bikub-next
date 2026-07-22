<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-sky-300 bg-sky-50 p-5 text-sky-950 dark:border-sky-700 dark:bg-sky-950/40 dark:text-sky-100">
            <h2 class="font-semibold">Read-only accounting diagnostics</h2>
            <p class="mt-1 text-sm">Global reconciliation reports evidence only. No repair, correction, policy, balance, ledger, grant, redemption, or reversal action is available from this page.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach([
                ['Users checked', $report['summary']['users']],
                ['Anomalies', $report['summary']['anomalies']],
                ['Available points', $report['summary']['points_balance']],
                ['Reserved points', $report['summary']['points_pending']],
                ['Points debt', $report['summary']['points_debt']],
            ] as [$label, $value])
                <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10"><div class="text-xs font-medium uppercase text-gray-500">{{ $label }}</div><div class="mt-2 text-2xl font-semibold">{{ number_format($value) }}</div></div>
            @endforeach
        </div>

        @if($report['summary']['anomalies'] === 0)
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-5 text-emerald-950 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-100">
                <h2 class="font-semibold">Healthy</h2><p class="mt-1 text-sm">0 anomalies detected in the global reward accounting summary.</p>
            </div>
        @else
            <div class="rounded-xl border border-red-300 bg-red-50 p-5 text-red-950 dark:border-red-700 dark:bg-red-950/40 dark:text-red-100">
                <h2 class="font-semibold">Anomalies detected</h2><p class="mt-1 text-sm">Review the evidence below. Corrections require a separately approved operational process.</p>
            </div>
        @endif

        <x-filament::section heading="Anomaly evidence">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b dark:border-white/10"><th class="p-2">Code</th><th class="p-2">User</th><th class="p-2">Entity</th><th class="p-2">Expected</th><th class="p-2">Actual</th></tr></thead>
                    <tbody>
                    @forelse($report['anomalies'] as $anomaly)
                        <tr class="border-b align-top dark:border-white/10">
                            <td class="p-2 font-mono text-xs font-semibold">{{ $anomaly['code'] }}</td><td class="p-2">{{ $anomaly['user_id'] }}</td><td class="p-2">{{ $anomaly['entity_type'] }} #{{ $anomaly['entity_id'] }}</td>
                            <td class="p-2 font-mono text-xs">{{ json_encode($anomaly['expected'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</td><td class="p-2 font-mono text-xs">{{ json_encode($anomaly['actual'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-6 text-center text-gray-500">No reconciliation warnings.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

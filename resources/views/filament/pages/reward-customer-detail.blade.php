<x-filament-panels::page>
    <div class="space-y-6">
        <a href="{{ \Illuminate\Support\Facades\Request::url() }}?activeTab=customers" class="text-sm text-emerald-600 hover:underline dark:text-emerald-300">← Back to Customers</a>

        <x-filament::section heading="Customer">
            <div class="text-lg font-semibold">{{ $customer->name ?? 'User #'.$customer->id }}</div>
            <div class="text-sm text-gray-500">{{ $customer->email }}</div>
        </x-filament::section>

        @if($balance)
            <x-filament::section heading="Balances">
                <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-5">
                    <div><div class="text-xs uppercase text-gray-500">Balance</div><div class="text-xl font-semibold">{{ number_format($balance->points_balance) }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Pending</div><div class="text-xl font-semibold">{{ number_format($balance->points_pending) }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Lifetime earned</div><div class="text-xl font-semibold">{{ number_format($balance->points_lifetime_earned) }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Lifetime spent</div><div class="text-xl font-semibold">{{ number_format($balance->points_lifetime_spent) }}</div></div>
                    <div><div class="text-xs uppercase text-gray-500">Debt</div><div class="text-xl font-semibold {{ $balance->points_debt > 0 ? 'text-red-600' : '' }}">{{ number_format($balance->points_debt) }}</div></div>
                </div>
            </x-filament::section>
        @endif

        <x-filament::section heading="Grants / lots">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b dark:border-white/10"><th class="p-2">Order</th><th class="p-2">Awarded</th><th class="p-2">Remaining</th><th class="p-2">State</th></tr></thead>
                    <tbody>
                    @forelse($data['grants'] as $g)
                        <tr class="border-b dark:border-white/10"><td class="p-2">{{ $g->order?->order_number ?? '#'.$g->order_id }}</td><td class="p-2">{{ number_format($g->points_awarded) }}</td><td class="p-2">{{ number_format($g->points_remaining) }}</td><td class="p-2">{{ $g->state }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="p-4 text-center text-gray-500">No grants.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="Redemptions">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b dark:border-white/10"><th class="p-2">Order</th><th class="p-2">Requested</th><th class="p-2">Status</th></tr></thead>
                    <tbody>
                    @forelse($data['redemptions'] as $r)
                        <tr class="border-b dark:border-white/10"><td class="p-2">{{ $r->order?->order_number ?? '#'.$r->order_id }}</td><td class="p-2">{{ number_format($r->requested_points) }}</td><td class="p-2">{{ $r->status }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="p-4 text-center text-gray-500">No redemptions.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="Reversals">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b dark:border-white/10"><th class="p-2">Basis</th><th class="p-2">Reversed</th><th class="p-2">Debt</th></tr></thead>
                    <tbody>
                    @forelse($data['reversals'] as $v)
                        <tr class="border-b dark:border-white/10"><td class="p-2">{{ $v->basis_type }} #{{ $v->basis_id }}</td><td class="p-2">{{ number_format($v->points_reversed) }}</td><td class="p-2">{{ number_format($v->debt_created ?? 0) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="p-4 text-center text-gray-500">No reversals.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="Ledger">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b dark:border-white/10"><th class="p-2">Time</th><th class="p-2">Type</th><th class="p-2">Delta</th><th class="p-2">Balance after</th></tr></thead>
                    <tbody>
                    @forelse($data['ledger'] as $l)
                        <tr class="border-b dark:border-white/10"><td class="p-2 whitespace-nowrap">{{ $l->created_at?->toDateTimeString() ?? '—' }}</td><td class="p-2">{{ $l->entry_type }}</td><td class="p-2">{{ $l->points_delta > 0 ? '+' : '' }}{{ $l->points_delta }}</td><td class="p-2">{{ number_format($l->balance_after) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="p-4 text-center text-gray-500">No ledger entries.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

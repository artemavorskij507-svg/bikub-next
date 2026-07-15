<x-filament-panels::page>
@php
    $fmt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('j M Y, H:i') : '—';
    $switch = fn (bool $on) => '<span style="font-size:.72rem;padding:.15rem .5rem;border-radius:.4rem;font-weight:600;color:'.($on ? '#34d399' : '#f87171').';background:'.($on ? '#34d3991f' : '#f871711f').';border:1px solid '.($on ? '#34d39940' : '#f8717140').'">'.($on ? 'Enabled' : 'Disabled').'</span>';
@endphp

<style>
.nc-panel{display:flex;flex-direction:column;gap:1rem}
.nc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem}
.nc-sec{border:1px solid var(--line,#2a2f3a);border-radius:.6rem;padding:.9rem}
.nc-sec-t{font-weight:600;font-size:.85rem;margin-bottom:.5rem;display:flex;align-items:center;gap:.4rem}
.nc-btn{font-size:.75rem;padding:.3rem .7rem;border-radius:.4rem;border:1px solid var(--line,#2a2f3a);cursor:pointer;background:transparent}
.nc-row{display:flex;align-items:center;justify-content:space-between;gap:.6rem;padding:.4rem 0;border-bottom:1px solid var(--line,#2a2f3a)}
.nc-row:last-child{border-bottom:none}
.nc-metric{font-size:1.4rem;font-weight:700}
.nc-metric-l{font-size:.68rem;color:var(--m,#94a3b8)}
</style>

<main class="nc-panel">
    <div class="nc-sec">
        <div class="nc-sec-t">@svg('heroicon-m-bell-alert')Global notification channel kill-switches</div>
        <div style="font-size:.7rem;color:var(--m,#94a3b8);margin-bottom:.6rem">
            Admin-controlled emergency switches (e.g. a broken SMS/email provider during an incident). These override per-user preferences and apply to every notification, including "essential" ones. They do not create a new notification system — they gate the existing channel selection in
            <code>CustomerTransactionalNotification</code> / <code>CustomerWebPushNotification</code>.
        </div>
        <div class="nc-grid">
            <div class="nc-row">
                <span>Email</span>
                <span style="display:flex;align-items:center;gap:.5rem">
                    {!! $switch($kill_switches['email']) !!}
                    @if($can_manage)
                        <button type="button" wire:click="toggleEmailEnabled" wire:confirm="{{ $kill_switches['email'] ? 'Disable email notifications platform-wide?' : 'Re-enable email notifications?' }}" class="nc-btn">Toggle</button>
                    @endif
                </span>
            </div>
            <div class="nc-row">
                <span>SMS</span>
                <span style="display:flex;align-items:center;gap:.5rem">
                    {!! $switch($kill_switches['sms']) !!}
                    @if($can_manage)
                        <button type="button" wire:click="toggleSmsEnabled" wire:confirm="{{ $kill_switches['sms'] ? 'Disable SMS notifications platform-wide?' : 'Re-enable SMS notifications?' }}" class="nc-btn">Toggle</button>
                    @endif
                </span>
            </div>
            <div class="nc-row">
                <span>Push</span>
                <span style="display:flex;align-items:center;gap:.5rem">
                    {!! $switch($kill_switches['push']) !!}
                    @if($can_manage)
                        <button type="button" wire:click="togglePushEnabled" wire:confirm="{{ $kill_switches['push'] ? 'Disable push notifications platform-wide?' : 'Re-enable push notifications?' }}" class="nc-btn">Toggle</button>
                    @endif
                </span>
            </div>
        </div>
        @unless($can_manage)
            <div style="font-size:.68rem;color:var(--m,#94a3b8);margin-top:.4rem">You have view-only access — toggling requires the admin.notifications.manage permission.</div>
        @endunless
    </div>

    <div class="nc-grid">
        <div class="nc-sec"><div class="nc-metric">{{ $metrics['total_recent'] }}</div><div class="nc-metric-l">Recent notifications (last 50)</div></div>
        <div class="nc-sec"><div class="nc-metric">{{ $metrics['unread_recent'] }}</div><div class="nc-metric-l">Unread (of recent)</div></div>
        <div class="nc-sec"><div class="nc-metric">{{ $metrics['failed_jobs_total'] }}</div><div class="nc-metric-l">Failed jobs (all queues)</div></div>
        <div class="nc-sec"><div class="nc-metric">{{ $metrics['failed_notification_jobs'] }}</div><div class="nc-metric-l">Failed notification jobs (recent 50)</div></div>
    </div>

    <div class="nc-sec">
        <div class="nc-sec-t">@svg('heroicon-m-inbox-stack')Recent notifications (system-wide)</div>
        @forelse($recent_notifications as $n)
            <div class="nc-row">
                <span><b>{{ $n['type'] }}</b> <span style="color:var(--m,#94a3b8)">→ {{ $n['notifiable_type'] }}</span></span>
                <span style="font-size:.7rem;color:var(--m,#94a3b8)">{{ $n['read_at'] ? 'Read '.$fmt($n['read_at']) : 'Unread' }} · {{ $fmt($n['created_at']) }}</span>
            </div>
        @empty
            <div style="font-size:.78rem;color:var(--m,#94a3b8)">No notifications have been sent yet.</div>
        @endforelse
    </div>

    <div class="nc-sec">
        <div class="nc-sec-t">@svg('heroicon-m-exclamation-triangle')Failed jobs (last 50, all queues)</div>
        <div style="font-size:.68rem;color:var(--m,#94a3b8);margin-bottom:.4rem">Real rows from Laravel's own failed_jobs table — the same data Horizon's failed-jobs view reads, surfaced here for notification-adjacent monitoring.</div>
        @forelse($failed_jobs as $j)
            <div class="nc-row">
                <span><b>{{ $j['job_name'] }}</b> <span style="color:var(--m,#94a3b8)">({{ $j['queue'] }})</span></span>
                <span style="font-size:.7rem;color:var(--m,#94a3b8)">{{ $fmt($j['failed_at']) }}</span>
            </div>
            <div style="font-size:.68rem;color:#f87171;margin-bottom:.3rem">{{ $j['exception_summary'] }}</div>
        @empty
            <div style="font-size:.78rem;color:var(--m,#94a3b8)">No failed jobs.</div>
        @endforelse
    </div>
</main>
</x-filament-panels::page>

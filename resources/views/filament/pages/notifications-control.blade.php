<x-filament-panels::page>
@php
    $fmt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('j M Y, H:i') : '—';
    $switch = fn (bool $on) => '<span style="font-size:.72rem;padding:.15rem .5rem;border-radius:.4rem;font-weight:600;color:'.($on ? '#34d399' : '#f87171').';background:'.($on ? '#34d3991f' : '#f871711f').';border:1px solid '.($on ? '#34d39940' : '#f8717140').'">'.($on ? 'Enabled' : 'Disabled').'</span>';
    $statusColor = fn (string $s) => match ($s) { 'delivered', 'sent' => '#34d399', 'failed' => '#f87171', default => '#fbbf24' };
    $statusChip = fn (string $s) => '<span style="font-size:.68rem;padding:.1rem .45rem;border-radius:.35rem;font-weight:600;color:'.$statusColor($s).';background:'.$statusColor($s).'1f;border:1px solid '.$statusColor($s).'40">'.ucfirst($s).'</span>';
@endphp

<style>
.nc-panel{display:flex;flex-direction:column;gap:1rem}
.nc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem}
.nc-sec{border:1px solid var(--line,#2a2f3a);border-radius:.6rem;padding:.9rem}
.nc-sec-t{font-weight:600;font-size:.85rem;margin-bottom:.5rem;display:flex;align-items:center;gap:.4rem}
.nc-sec-t svg{width:.9rem;height:.9rem;flex-shrink:0}
.nc-btn{font-size:.75rem;padding:.3rem .7rem;border-radius:.4rem;border:1px solid var(--line,#2a2f3a);cursor:pointer;background:transparent}
.nc-btn:disabled{opacity:.4;cursor:not-allowed}
.nc-row{display:flex;align-items:center;justify-content:space-between;gap:.6rem;padding:.4rem 0;border-bottom:1px solid var(--line,#2a2f3a)}
.nc-row:last-child{border-bottom:none}
.nc-metric{font-size:1.4rem;font-weight:700}
.nc-metric-l{font-size:.68rem;color:var(--m,#94a3b8)}
.nc-table{width:100%;border-collapse:collapse;font-size:.75rem}
.nc-table th{text-align:left;font-size:.68rem;color:var(--m,#94a3b8);padding:.3rem .4rem;border-bottom:1px solid var(--line,#2a2f3a)}
.nc-table td{padding:.4rem;border-bottom:1px solid var(--line,#2a2f3a);vertical-align:top}
.nc-table-wrap{overflow-x:auto}
.nc-modal{position:fixed;inset:0;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;z-index:50}
.nc-modal-c{background:var(--bg,#111827);border:1px solid var(--line,#2a2f3a);border-radius:.6rem;padding:1rem;max-width:520px;width:90%;max-height:80vh;overflow-y:auto}
.nc-kv{font-size:.75rem;display:flex;gap:.4rem;padding:.15rem 0}
.nc-kv b{color:var(--m,#94a3b8);font-weight:600;min-width:70px}
</style>

<main class="nc-panel">
    <div class="nc-sec">
        <div class="nc-sec-t">@svg('heroicon-m-bell-alert')Global notification channel kill-switches</div>
        <div style="font-size:.7rem;color:var(--m,#94a3b8);margin-bottom:.6rem">
            Admin-controlled emergency switches (e.g. a broken SMS/email provider during an incident). These override per-user preferences and apply to every notification, including "essential" ones. They do not create a new notification system — they gate the existing channel selection in
            <code>CustomerTransactionalNotification</code> / <code>CustomerWebPushNotification</code>. Every toggle requires a reason and is rate-limited to prevent accidental rapid flipping.
        </div>
        @if($can_manage)
            <div style="margin-bottom:.5rem">
                <textarea wire:model="toggleReason" rows="1" placeholder="Reason for this change (required before any toggle below)" style="width:100%;font-size:.75rem;padding:.35rem .5rem;border-radius:.4rem;border:1px solid var(--line,#2a2f3a);background:transparent;color:inherit"></textarea>
                @error('toggleReason') <span style="color:#f87171;font-size:.68rem">{{ $message }}</span> @enderror
            </div>
        @endif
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
        <div class="nc-sec"><div class="nc-metric">{{ $metrics['notifications_queue_pending'] }}</div><div class="nc-metric-l">Pending on "notifications" queue</div></div>
        <div class="nc-sec"><div class="nc-metric">{{ $metrics['notifications_queue_oldest_seconds'] !== null ? gmdate('i:s', min($metrics['notifications_queue_oldest_seconds'], 3599)) : '—' }}</div><div class="nc-metric-l">Oldest pending job age (mm:ss)</div></div>
        <div class="nc-sec"><div class="nc-metric">{{ $metrics['failed_jobs_total'] }}</div><div class="nc-metric-l">Failed jobs (all queues)</div></div>
        <div class="nc-sec"><div class="nc-metric">{{ $metrics['failed_notification_jobs'] }}</div><div class="nc-metric-l">Failed notification jobs (recent 50)</div></div>
    </div>

    <div class="nc-sec">
        <div class="nc-sec-t">@svg('heroicon-m-queue-list')Notification delivery log (last 100)</div>
        <div style="font-size:.68rem;color:var(--m,#94a3b8);margin-bottom:.4rem">Populated from Laravel's own NotificationSending/NotificationSent/failed() lifecycle — not a separate notification system, just an audit trail over the existing one.</div>
        <div class="nc-table-wrap">
            <table class="nc-table">
                <thead><tr><th>Event</th><th>Channel</th><th>Recipient</th><th>Order</th><th>Status</th><th>Retries</th><th>Reviewed</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($delivery_logs as $l)
                    <tr>
                        <td>
                            <b>{{ $l['event_key'] }}</b>
                            @if($l['action_url'])<div><a href="{{ $l['action_url'] }}" style="font-size:.68rem;color:var(--m,#94a3b8)" target="_blank" rel="noopener">{{ $l['action_url'] }}</a></div>@endif
                            @if($l['provider_error'])<div style="color:#f87171;font-size:.68rem">{{ \Illuminate\Support\Str::limit($l['provider_error'], 80) }}</div>@endif
                        </td>
                        <td>{{ $l['channel'] }}</td>
                        <td>{{ $l['recipient_type'] ?? '—' }} @if($l['recipient_id']) #{{ $l['recipient_id'] }} @endif</td>
                        <td>{{ $l['order_number'] ?? '—' }}</td>
                        <td>{!! $statusChip($l['status']) !!}</td>
                        <td>{{ $l['retry_count'] }}</td>
                        <td>{{ $l['reviewed_at'] ? $fmt($l['reviewed_at']).' · '.($l['reviewed_by'] ?? '—') : '—' }}</td>
                        <td style="white-space:nowrap">
                            <button type="button" wire:click="openPreview({{ $l['id'] }})" class="nc-btn">Preview</button>
                            @if($can_manage)
                                <button type="button" wire:click="resendLog({{ $l['id'] }})" wire:confirm="Resend this notification to the original recipient?" class="nc-btn" @disabled(!$l['resendable'])>Resend</button>
                                <button type="button" wire:click="markLogReviewed({{ $l['id'] }})" class="nc-btn" @disabled($l['reviewed_at'] !== null)>Mark reviewed</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="color:var(--m,#94a3b8)">No notification delivery activity recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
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

    @if($preview_log)
        <div class="nc-modal" wire:click.self="closePreview">
            <div class="nc-modal-c">
                <div style="font-weight:600;margin-bottom:.5rem">Preview — {{ $preview_log['event_key'] }}</div>
                <div class="nc-kv"><b>Channel</b> {{ $preview_log['channel'] }}</div>
                <div class="nc-kv"><b>Status</b> {!! $statusChip($preview_log['status']) !!}</div>
                @if($preview_log['provider_error'])
                    <div style="color:#f87171;font-size:.75rem;margin-top:.4rem">{{ $preview_log['provider_error'] }}</div>
                @endif
                <div style="margin-top:.6rem;font-size:.7rem;color:var(--m,#94a3b8)">Recorded payload (event context stored at send time):</div>
                <pre style="font-size:.68rem;white-space:pre-wrap;background:rgba(148,163,184,.08);padding:.5rem;border-radius:.4rem;margin-top:.3rem">{{ json_encode($preview_log['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                <button type="button" wire:click="closePreview" class="nc-btn" style="margin-top:.6rem">Close</button>
            </div>
        </div>
    @endif
</main>
</x-filament-panels::page>

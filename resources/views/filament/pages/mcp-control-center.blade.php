<x-filament-panels::page>
@php
    $fmt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('j M Y, H:i') : '—';
    $badge = fn (bool $on, string $onLabel = 'Enabled', string $offLabel = 'Disabled') => '<span style="font-size:.72rem;padding:.15rem .5rem;border-radius:.4rem;font-weight:600;color:'.($on ? '#34d399' : '#f87171').';background:'.($on ? '#34d3991f' : '#f871711f').';border:1px solid '.($on ? '#34d39940' : '#f8717140').'">'.($on ? $onLabel : $offLabel).'</span>';
    $statusColor = fn (int $s) => $s < 300 ? '#34d399' : ($s < 500 ? '#fbbf24' : '#f87171');
@endphp

<style>
.mc-panel{display:flex;flex-direction:column;gap:1rem}
.mc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem}
.mc-sec{border:1px solid var(--line,#2a2f3a);border-radius:.6rem;padding:.9rem}
.mc-sec-t{font-weight:600;font-size:.85rem;margin-bottom:.5rem;display:flex;align-items:center;gap:.4rem}
.mc-sec-t svg{width:.9rem;height:.9rem;flex-shrink:0}
.mc-btn{font-size:.75rem;padding:.3rem .7rem;border-radius:.4rem;border:1px solid var(--line,#2a2f3a);cursor:pointer;background:transparent}
.mc-row{display:flex;align-items:center;justify-content:space-between;gap:.6rem;padding:.4rem 0;border-bottom:1px solid var(--line,#2a2f3a)}
.mc-row:last-child{border-bottom:none}
.mc-metric{font-size:1.4rem;font-weight:700}
.mc-metric-l{font-size:.68rem;color:var(--m,#94a3b8)}
.mc-table{width:100%;border-collapse:collapse;font-size:.75rem}
.mc-table th{text-align:left;font-size:.68rem;color:var(--m,#94a3b8);padding:.3rem .4rem;border-bottom:1px solid var(--line,#2a2f3a)}
.mc-table td{padding:.4rem;border-bottom:1px solid var(--line,#2a2f3a);vertical-align:top}
.mc-table-wrap{overflow-x:auto}
.mc-kv{font-size:.75rem;display:flex;gap:.4rem;padding:.15rem 0}
.mc-kv b{color:var(--m,#94a3b8);font-weight:600;min-width:70px}
</style>

<main class="mc-panel">
    <div class="mc-sec">
        <div class="mc-sec-t">@svg('heroicon-m-cpu-chip')MCP read-only gateway</div>
        <div style="font-size:.7rem;color:var(--m,#94a3b8);margin-bottom:.6rem">
            This is the existing hand-rolled MCP gateway (<code>bikube-mcp-read-only-v1</code>) — a single read-only <code>order</code> resource, no tools, no mutating verbs. This page gives visibility and control over that gateway; it does not add a second protocol or gateway.
        </div>
        <div class="mc-grid">
            <div class="mc-row">
                <span>Env config (<code>MCP_GATEWAY_ENABLED</code>)</span>
                <span>{!! $badge($config_enabled) !!}</span>
            </div>
            <div class="mc-row">
                <span>Runtime switch (admin-controlled)</span>
                <span style="display:flex;align-items:center;gap:.5rem">
                    {!! $badge($settings_enabled) !!}
                    @if($can_manage)
                        <button type="button" wire:click="toggleGatewayEnabled" wire:confirm="{{ $settings_enabled ? 'Disable the MCP gateway at runtime?' : 'Re-enable the MCP gateway at runtime?' }}" class="mc-btn">Toggle</button>
                    @endif
                </span>
            </div>
            <div class="mc-row">
                <span>Effective state</span>
                <span>{!! $badge($effectively_enabled, 'Serving requests', 'Returning 404') !!}</span>
            </div>
        </div>
        <div style="font-size:.68rem;color:var(--m,#94a3b8);margin-top:.4rem">The runtime switch can only further restrict — it can never enable the gateway if the env config has it disabled.</div>
        @unless($can_manage)
            <div style="font-size:.68rem;color:var(--m,#94a3b8);margin-top:.2rem">View-only — toggling and revoking requires the admin.mcp.manage permission.</div>
        @endunless
    </div>

    <div class="mc-grid">
        <div class="mc-sec"><div class="mc-metric">{{ $active_token_count }}</div><div class="mc-metric-l">Active mcp:read tokens</div></div>
        <div class="mc-sec"><div class="mc-metric">{{ $metrics['calls_total'] }}</div><div class="mc-metric-l">Total logged calls</div></div>
        <div class="mc-sec"><div class="mc-metric">{{ $metrics['calls_24h'] }}</div><div class="mc-metric-l">Calls (last 24h)</div></div>
        <div class="mc-sec"><div class="mc-metric">{{ $metrics['calls_denied'] }}</div><div class="mc-metric-l">Denied calls (4xx/5xx)</div></div>
    </div>

    <div class="mc-sec">
        <div class="mc-sec-t">@svg('heroicon-m-book-open')Manifest (what this gateway exposes)</div>
        <div class="mc-kv"><b>Protocol</b> {{ $manifest['protocol'] }}</div>
        <div style="font-size:.7rem;margin-top:.3rem"><b>Resources:</b></div>
        @foreach($manifest['resources'] as $r)
            <div style="font-size:.72rem;color:var(--t2);padding-left:.6rem">{{ $r['name'] }} — <code>{{ $r['uri_template'] }}</code><br><span style="color:var(--m,#94a3b8)">{{ $r['description'] }}</span></div>
        @endforeach
        <div style="font-size:.7rem;margin-top:.3rem">Tools: {{ count($manifest['tools']) ? implode(', ', array_column($manifest['tools'], 'name')) : 'none (read-only phase)' }}</div>
    </div>

    <div class="mc-sec">
        <div class="mc-sec-t">@svg('heroicon-m-key')mcp:read tokens ({{ $ability }})</div>
        <div style="font-size:.68rem;color:var(--m,#94a3b8);margin-bottom:.4rem">Issuance stays CLI-only (<code>php artisan mcp:issue-read-token</code>) by design — no self-issue endpoint exists in the admin UI. Revocation is available here since it can only reduce access.</div>
        <div class="mc-table-wrap">
            <table class="mc-table">
                <thead><tr><th>Name</th><th>Owner</th><th>Created</th><th>Expires</th><th>Last used</th><th>State</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($tokens as $t)
                    <tr>
                        <td>{{ $t['name'] }}</td>
                        <td>{{ $t['owner'] }}</td>
                        <td>{{ $fmt($t['created_at']) }}</td>
                        <td>{{ $fmt($t['expires_at']) }}</td>
                        <td>{{ $fmt($t['last_used_at']) }}</td>
                        <td>{!! $badge(!$t['is_expired'], 'Active', 'Expired') !!}</td>
                        <td>
                            @if($can_manage)
                                <button type="button" wire:click="revokeToken({{ $t['id'] }})" wire:confirm="Revoke this MCP token immediately?" class="mc-btn">Revoke</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:var(--m,#94a3b8)">No mcp:read tokens have been issued.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mc-sec">
        <div class="mc-sec-t">@svg('heroicon-m-clipboard-document-list')Call audit log (last 100)</div>
        <div style="font-size:.68rem;color:var(--m,#94a3b8);margin-bottom:.4rem">Every call that reached a resolved token (successes and denials). A missing/invalid bearer token never reaches this log — there is no caller identity to record for that case.</div>
        <div class="mc-table-wrap">
            <table class="mc-table">
                <thead><tr><th>When</th><th>Token</th><th>Caller</th><th>Route</th><th>Resource</th><th>Status</th><th>IP</th></tr></thead>
                <tbody>
                @forelse($call_logs as $l)
                    <tr>
                        <td>{{ $fmt($l['created_at']) }}</td>
                        <td>{{ $l['token_name'] ?? '—' }}</td>
                        <td>{{ $l['caller'] }}</td>
                        <td>{{ $l['route_name'] }}</td>
                        <td>{{ $l['resource'] ?? '—' }}</td>
                        <td style="color:{{ $statusColor($l['status_code']) }};font-weight:600">{{ $l['status_code'] }}</td>
                        <td>{{ $l['ip_address'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:var(--m,#94a3b8)">No calls logged yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</main>
</x-filament-panels::page>

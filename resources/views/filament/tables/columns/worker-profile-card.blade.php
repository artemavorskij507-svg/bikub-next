@php
    $record = $getRecord();
    $res = \App\Filament\Resources\WorkerProfiles\WorkerProfileResource::class;
    $apps = \App\Filament\Resources\WorkerApplications\WorkerApplicationResource::class;
    $hex = fn (string $c) => match ($c) { 'info' => '#38bdf8', 'warning' => '#fbbf24', 'success' => '#34d399', 'danger' => '#f87171', default => '#94a3b8' };
    $statusHex = $hex($res::statusColor($record->status));
    $online = $record->availability?->status === 'online';
    $availHex = $online ? '#34d399' : '#94a3b8';
    $caps = implode(' · ', $res::capabilityLabels($record));
    $name = $record->display_name ?: ($record->user?->name ?: __('bikube.worker_profiles.no_display_name'));
    $lastSeen = $record->availability?->last_seen_at;
@endphp

@once
<style>
.wpc-card{position:relative;display:flex;flex-direction:column;gap:.55rem;font-size:.8125rem;line-height:1.5;--t:#0f172a;--t2:#334155;--m:#64748b;--line:rgba(2,6,23,.08)}
.dark .wpc-card{--t:#f1f5f9;--t2:#cbd5e1;--m:#94a3b8;--line:rgba(255,255,255,.08)}
.wpc-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem}
.wpc-name{flex:1 1 auto;font-weight:600;font-size:.95rem;color:var(--t);min-width:0;overflow-wrap:break-word}
.wpc-pill{display:inline-block;padding:.18rem .6rem;border-radius:999px;font-size:.6875rem;font-weight:600;white-space:normal}
.wpc-head .wpc-pill{flex:0 1 auto;max-width:64%;text-align:center}
.wpc-meta{display:flex;flex-wrap:wrap;gap:.3rem .9rem;color:var(--t2);font-size:.75rem}
.wpc-meta > span{display:inline-flex;align-items:center;gap:.35rem;min-width:0;overflow-wrap:anywhere}
.wpc-meta svg{width:.85rem;height:.85rem;opacity:.9;flex-shrink:0}
.wpc-caps{color:var(--m);font-size:.72rem}
.wpc-sep{border-top:1px solid var(--line)}
.wpc-note{color:var(--m);font-size:.7rem;font-style:italic}
.wpc-foot{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.4rem .75rem;color:var(--m);font-size:.7rem}
.wpc-foot .wpc-pill{min-width:0;max-width:100%;overflow-wrap:anywhere;box-sizing:border-box}
.fi-ta-record{position:relative;overflow:hidden;border:1px solid rgba(148,163,184,.35);border-top-color:rgba(255,255,255,.85);background:linear-gradient(160deg,rgba(255,255,255,.92),rgba(244,248,252,.86));box-shadow:0 10px 30px rgba(2,6,23,.10),0 2px 6px rgba(2,6,23,.06),inset 0 1px 0 rgba(255,255,255,.75);transition:transform .25s ease,box-shadow .25s ease}
.dark .fi-ta-record{border-color:rgba(148,163,184,.18);border-top-color:rgba(255,255,255,.22);background:linear-gradient(160deg,rgba(38,52,74,.92),rgba(13,21,37,.88));box-shadow:0 12px 34px rgba(0,0,0,.45),0 2px 8px rgba(0,0,0,.3),inset 0 1px 0 rgba(255,255,255,.08)}
.fi-ta-record:hover{transform:translateY(-3px);box-shadow:0 18px 46px rgba(2,6,23,.16),inset 0 1px 0 rgba(255,255,255,.8)}
.dark .fi-ta-record:hover{box-shadow:0 20px 50px rgba(0,0,0,.55),inset 0 1px 0 rgba(255,255,255,.12)}
.wpc-card::after{content:'';position:absolute;top:-60%;left:-75%;width:50%;height:220%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.05) 45%,rgba(255,255,255,.13) 50%,rgba(255,255,255,.05) 55%,transparent);transform:rotate(10deg);pointer-events:none;transition:left .7s ease}
.fi-ta-record:hover .wpc-card::after{left:150%}
.fi-ta-content-ctn{position:relative}
.fi-ta-content-ctn::before{content:'';position:absolute;inset:0;background:radial-gradient(30rem 18rem at 12% 8%,rgba(56,189,248,.12),transparent 65%),radial-gradient(32rem 20rem at 90% 92%,rgba(52,211,153,.10),transparent 65%);pointer-events:none}
.fi-ta-content-ctn{scrollbar-width:thin;scrollbar-color:rgba(148,163,184,.35) transparent}
.fi-ta-content-ctn::-webkit-scrollbar{width:.45rem;height:.45rem}
.fi-ta-content-ctn::-webkit-scrollbar-thumb{border-radius:999px;background:rgba(148,163,184,.35)}
.fi-ta-content-ctn::-webkit-scrollbar-track{background:transparent}
@media (prefers-reduced-motion:reduce){.fi-ta-record{transition:none}.fi-ta-record:hover{transform:none}.wpc-card::after{transition:none}}
.wpc-card::before{content:'';position:absolute;top:-1.5rem;right:-1.5rem;width:9rem;height:9rem;border-radius:9999px;background:radial-gradient(circle,var(--a,#38bdf8),transparent 70%);opacity:.13;pointer-events:none}
</style>
@endonce

<div class="wpc-card" style="--a:{{ $statusHex }}">
    <div class="wpc-head">
        <div class="wpc-name">{{ $name }}</div>
        <span class="wpc-pill" style="color:{{ $statusHex }};background:{{ $statusHex }}1f;border:1px solid {{ $statusHex }}40">{{ $res::statusLabel($record->status) }}</span>
    </div>

    <div class="wpc-meta">
        @if (filled($record->user?->email))<span><x-heroicon-m-envelope style="color:#38bdf8" />{{ $record->user->email }}</span>@endif
        @if (filled($record->phone))<span><x-heroicon-m-phone style="color:#34d399" />{{ $record->phone }}</span>@endif
        @if (filled($record->service_area))<span><x-heroicon-m-map-pin style="color:#fbbf24" />{{ $record->service_area }}</span>@endif
        @if (filled($record->vehicle_type))<span><x-heroicon-m-truck style="color:#a78bfa" />{{ $apps::vehicleLabel((string) $record->vehicle_type) }}</span>@endif
        @if (filled($record->worker_type))<span><x-heroicon-m-briefcase style="color:#f472b6" />{{ $res::workerTypeLabel($record->worker_type) }}</span>@endif
    </div>

    @if ($caps !== '')
        <div class="wpc-caps">{{ $caps }}</div>
    @else
        <div class="wpc-caps" style="font-style:italic">{{ __('bikube.worker_profiles.no_capabilities') }}</div>
    @endif

    <div class="wpc-sep"></div>

    <div class="wpc-note">{{ __('bikube.worker_profiles.compliance_summary') }}</div>

    <div class="wpc-sep"></div>

    <div class="wpc-foot">
        <span class="wpc-pill" style="color:{{ $availHex }};background:{{ $availHex }}1f;border:1px solid {{ $availHex }}40">{{ $res::availabilityLabel($record->availability?->status) }}@if ($online && $lastSeen) · {{ $lastSeen->translatedFormat('j M, H:i') }}@endif</span>
        <span>{{ $record->approved_at ? __('bikube.worker_profiles.approved_at') . ' ' . $record->approved_at->translatedFormat('j M Y') : __('bikube.worker_profiles.not_approved') }}</span>
    </div>
</div>

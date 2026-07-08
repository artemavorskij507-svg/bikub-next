@php
    $record = $getRecord();
    $res = \App\Filament\Resources\WorkerApplications\WorkerApplicationResource::class;
    $hex = fn (string $c) => match ($c) { 'info' => '#38bdf8', 'warning' => '#fbbf24', 'success' => '#34d399', 'danger' => '#f87171', default => '#94a3b8' };
    $statusHex = $hex($res::statusColor($record->status));
    $docs = $record->documents;
    $total = $docs->count();
    $approved = $docs->where('status', 'approved')->count();
    $inReview = $docs->where('status', 'submitted')->count();
    $rejected = $docs->where('status', 'rejected')->count();
    $missing = $docs->whereIn('status', ['pending', 'rejected', 'expired'])->sortBy('document_type')->pluck('document_type')->map(fn ($t) => $res::docTypeLabel((string) $t))->implode(', ');
    $terms = (bool) ($record->metadata['typed_acceptance_recorded'] ?? false);
    $next = $res::nextSafeActionForRecord($record);
    $nextHex = $hex($res::nextSafeActionColorForRecord($record));
    $caps = collect(is_array($record->capabilities) ? $record->capabilities : [])->map(fn ($v) => $res::capabilityLabel((string) $v))->implode(' · ');
@endphp

@once
<style>
.wa-card{position:relative;display:flex;flex-direction:column;gap:.55rem;font-size:.8125rem;line-height:1.5;--t:#0f172a;--t2:#334155;--m:#64748b;--line:rgba(2,6,23,.08)}
.dark .wa-card{--t:#f1f5f9;--t2:#cbd5e1;--m:#94a3b8;--line:rgba(255,255,255,.08)}
.wa-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem}
.wa-name{font-weight:600;font-size:.95rem;color:var(--t);min-width:0;overflow-wrap:anywhere}
.wa-pill{flex-shrink:0;display:inline-block;padding:.18rem .6rem;border-radius:999px;font-size:.6875rem;font-weight:600;white-space:normal}
.wa-meta{display:flex;flex-wrap:wrap;gap:.3rem .9rem;color:var(--t2);font-size:.75rem}
.wa-meta > span{display:inline-flex;align-items:center;gap:.35rem;min-width:0;overflow-wrap:anywhere}
.wa-meta svg{width:.85rem;height:.85rem;opacity:.9;flex-shrink:0}
.wa-caps{color:var(--m);font-size:.72rem}
.wa-sep{border-top:1px solid var(--line)}
.wa-docs{display:flex;flex-wrap:wrap;gap:.25rem .9rem;font-size:.75rem;color:var(--m)}
.wa-docs b{color:var(--c,var(--t));font-weight:600;font-variant-numeric:tabular-nums}
.wa-docs-none{color:var(--m);font-style:italic}
.wa-missing{font-size:.72rem;color:#b45309}
.dark .wa-missing{color:#fbbf24;opacity:.85}
.wa-terms{display:flex;align-items:center;gap:.45rem;font-size:.72rem;color:var(--m)}
.wa-dot{width:.45rem;height:.45rem;border-radius:999px;flex-shrink:0}
.wa-foot{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.4rem .75rem;color:var(--m);font-size:.7rem}
.wa-foot .wa-pill{min-width:0;max-width:100%;overflow-wrap:anywhere;box-sizing:border-box}
.fi-ta-record{position:relative;overflow:hidden;border:1px solid rgba(148,163,184,.35);border-top-color:rgba(255,255,255,.85);background:linear-gradient(160deg,rgba(255,255,255,.72),rgba(255,255,255,.45));backdrop-filter:blur(14px) saturate(150%);-webkit-backdrop-filter:blur(14px) saturate(150%);box-shadow:0 10px 30px rgba(2,6,23,.10),0 2px 6px rgba(2,6,23,.06),inset 0 1px 0 rgba(255,255,255,.75);transition:transform .25s ease,box-shadow .25s ease}
.dark .fi-ta-record{border-color:rgba(148,163,184,.18);border-top-color:rgba(255,255,255,.22);background:linear-gradient(160deg,rgba(51,65,85,.48),rgba(15,23,42,.34));box-shadow:0 12px 34px rgba(0,0,0,.45),0 2px 8px rgba(0,0,0,.3),inset 0 1px 0 rgba(255,255,255,.08)}
.fi-ta-record:hover{transform:translateY(-3px);box-shadow:0 18px 46px rgba(2,6,23,.16),inset 0 1px 0 rgba(255,255,255,.8)}
.dark .fi-ta-record:hover{box-shadow:0 20px 50px rgba(0,0,0,.55),inset 0 1px 0 rgba(255,255,255,.12)}
.wa-card::after{content:'';position:absolute;top:-60%;left:-75%;width:50%;height:220%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.05) 45%,rgba(255,255,255,.13) 50%,rgba(255,255,255,.05) 55%,transparent);transform:rotate(10deg);pointer-events:none;transition:left .7s ease}
.fi-ta-record:hover .wa-card::after{left:150%}
.fi-ta-content-ctn{position:relative}
.fi-ta-content-ctn::before{content:'';position:absolute;top:1rem;left:2%;width:30rem;height:20rem;background:radial-gradient(circle,rgba(56,189,248,.16),transparent 60%);filter:blur(46px);pointer-events:none}
.fi-ta-content-ctn::after{content:'';position:absolute;bottom:1rem;right:2%;width:32rem;height:22rem;background:radial-gradient(circle,rgba(52,211,153,.13),transparent 60%);filter:blur(52px);pointer-events:none}
@media (prefers-reduced-motion:reduce){.fi-ta-record{transition:none}.fi-ta-record:hover{transform:none}.wa-card::after{transition:none}}
.wa-card::before{content:'';position:absolute;top:-1.5rem;right:-1.5rem;width:9rem;height:9rem;border-radius:9999px;background:radial-gradient(circle,var(--a,#38bdf8),transparent 70%);opacity:.13;pointer-events:none}
</style>
@endonce

<div class="wa-card" style="--a:{{ $statusHex }}">
    <div class="wa-head">
        <div class="wa-name">{{ $record->name }}</div>
        <span class="wa-pill" style="color:{{ $statusHex }};background:{{ $statusHex }}1f;border:1px solid {{ $statusHex }}40">{{ $res::statusLabel($record->status) }}</span>
    </div>

    <div class="wa-meta">
        <span><x-heroicon-m-envelope style="color:#38bdf8" />{{ $record->email }}</span>
        @if (filled($record->phone))<span><x-heroicon-m-phone style="color:#34d399" />{{ $record->phone }}</span>@endif
        @if (filled($record->desired_service_area))<span><x-heroicon-m-map-pin style="color:#fbbf24" />{{ $record->desired_service_area }}</span>@endif
        @if (filled($record->vehicle_type))<span><x-heroicon-m-truck style="color:#a78bfa" />{{ $res::vehicleLabel((string) $record->vehicle_type) }}</span>@endif
    </div>

    @if ($caps)<div class="wa-caps">{{ $caps }}</div>@endif

    <div class="wa-sep"></div>

    <div class="wa-docs">
        @if ($total === 0)
            <span class="wa-docs-none">{{ __('bikube.worker_admin.no_checklist_yet') }}</span>
        @else
            <span><b>{{ $total }}</b> {{ __('bikube.worker_admin.docs_total_label') }}</span>
            <span style="--c:#34d399"><b>{{ $approved }}</b> {{ __('bikube.worker_admin.docs_approved_label') }}</span>
            <span style="--c:#fbbf24"><b>{{ $inReview }}</b> {{ __('bikube.worker_admin.docs_review_label') }}</span>
            @if ($rejected > 0)<span style="--c:#f87171"><b>{{ $rejected }}</b> {{ __('bikube.worker_admin.docs_rejected_label') }}</span>@endif
        @endif
    </div>

    @if ($total > 0 && $missing !== '')
        <div class="wa-missing">{{ __('bikube.worker_admin.missing_docs_prefix', ['docs' => $missing]) }}</div>
    @endif

    <div class="wa-terms">
        <span class="wa-dot" style="background:{{ $terms ? '#34d399' : '#64748b' }}"></span>
        {{ \Illuminate\Support\Str::ucfirst($terms ? __('bikube.worker_admin.terms_recorded') : __('bikube.worker_admin.terms_pending')) }}
    </div>

    <div class="wa-sep"></div>

    <div class="wa-foot">
        <span class="wa-pill" style="color:{{ $nextHex }};background:{{ $nextHex }}1f;border:1px solid {{ $nextHex }}40">{{ $next }}</span>
        <span>{{ $record->submitted_at?->translatedFormat('j M Y, H:i') }}</span>
    </div>
</div>

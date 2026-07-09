<x-filament-panels::page>
@php
    $res = \App\Filament\Resources\WorkerApplications\WorkerApplicationResource::class;
    $hex = fn (string $c) => match ($c) { 'info' => '#38bdf8', 'warning' => '#fbbf24', 'success' => '#34d399', 'danger' => '#f87171', default => '#94a3b8' };
    $docState = fn (string $s) => match ($s) {
        'approved' => ['#34d399', __('bikube.worker_board.doc_ok')],
        'submitted' => ['#fbbf24', __('bikube.worker_board.doc_submitted')],
        'rejected', 'expired' => ['#f87171', __('bikube.worker_board.doc_missing')],
        default => ['#94a3b8', __('bikube.worker_board.doc_pending')],
    };
    $initials = fn ($n) => \Illuminate\Support\Str::upper(collect(explode(' ', trim((string) $n)))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('')) ?: '?';
    $avatarHue = fn ($a) => abs(crc32((string) $a->email)) % 360;
@endphp

<style>
.wb{--panel:rgba(255,255,255,.66);--line:rgba(2,6,23,.09);--t:#0f172a;--t2:#334155;--m:#64748b;display:flex;flex-direction:column;gap:1rem}
.dark .wb{--panel:rgba(30,41,59,.42);--line:rgba(255,255,255,.08);--t:#f1f5f9;--t2:#cbd5e1;--m:#94a3b8}
.wb-glass{position:relative;overflow:hidden;border:1px solid var(--line);border-top-color:rgba(255,255,255,.22);border-radius:14px;background:var(--panel);backdrop-filter:blur(14px) saturate(150%);-webkit-backdrop-filter:blur(14px) saturate(150%);box-shadow:0 10px 30px rgba(2,6,23,.18),inset 0 1px 0 rgba(255,255,255,.07)}
.wb-stats{display:grid;grid-template-columns:repeat(5,1fr);gap:.8rem}
@media(max-width:1100px){.wb-stats{grid-template-columns:repeat(2,1fr)}}
.wb-tile{--h:#38bdf8;display:flex;gap:.8rem;align-items:center;padding:.9rem 1rem;cursor:pointer;transition:transform .2s,box-shadow .2s}
.wb-tile::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,color-mix(in srgb,var(--h) 16%,transparent),transparent 55%);pointer-events:none}
.wb-tile::after{content:'';position:absolute;top:-2rem;right:-2rem;width:8rem;height:8rem;border-radius:50%;background:radial-gradient(circle,var(--h),transparent 70%);opacity:.16;pointer-events:none}
.wb-tile:hover{transform:translateY(-2px)}
.wb-tile.on{border-color:color-mix(in srgb,var(--h) 55%,transparent);box-shadow:0 0 0 1px color-mix(in srgb,var(--h) 45%,transparent),0 10px 30px rgba(2,6,23,.18)}
.wb-tile-ic{width:2.2rem;height:2.2rem;flex-shrink:0;padding:.45rem;border-radius:.7rem;color:var(--h);background:color-mix(in srgb,var(--h) 14%,transparent);border:1px solid color-mix(in srgb,var(--h) 35%,transparent)}
.wb-tile-ic svg{width:100%;height:100%}
.wb-tile-n{font-size:1.45rem;font-weight:700;color:var(--t);line-height:1.1}
.wb-tile-l{font-size:.72rem;color:var(--m)}
.wb-tile-d{font-size:.68rem;color:var(--h);font-weight:600}
.wb-bar{display:flex;flex-wrap:wrap;gap:.7rem;align-items:center;padding:.7rem .9rem}
.wb-search{flex:1;min-width:230px;display:flex;align-items:center;gap:.5rem;border:1px solid var(--line);border-radius:.7rem;padding:.45rem .7rem;background:rgba(2,6,23,.12)}
.wb-search svg{width:1rem;height:1rem;color:var(--m);flex-shrink:0}
.wb-search input{all:unset;flex:1;font-size:.8rem;color:var(--t)}
.wb-tabs{display:flex;flex-wrap:wrap;gap:.35rem}
.wb-tab{display:inline-flex;align-items:center;gap:.4rem;border:1px solid var(--line);border-radius:999px;padding:.32rem .8rem;font-size:.74rem;color:var(--t2);cursor:pointer;background:transparent;transition:all .15s}
.wb-tab b{font-size:.68rem;padding:.05rem .45rem;border-radius:999px;background:rgba(148,163,184,.18);color:var(--t2)}
.wb-tab.on{color:#0f172a;background:#34d399;border-color:#34d399;font-weight:600}
.wb-tab.on b{background:rgba(15,23,42,.18);color:#0f172a}
.wb-body{display:grid;grid-template-columns:minmax(300px,370px) 1fr;gap:1rem;align-items:start}
@media(max-width:1100px){.wb-body{grid-template-columns:1fr}}
.wb-list{display:flex;flex-direction:column;gap:.6rem;max-height:74vh;overflow-y:auto;padding-right:.15rem}
.wb-item{--h:#38bdf8;display:flex;flex-direction:column;gap:.5rem;padding:.8rem .9rem;cursor:pointer;transition:transform .15s,border-color .15s}
.wb-item:hover{transform:translateY(-1px)}
.wb-item.on{border-color:color-mix(in srgb,var(--h) 60%,transparent);box-shadow:0 0 0 1px color-mix(in srgb,var(--h) 50%,transparent),0 10px 26px rgba(2,6,23,.2)}
.wb-item-h{display:flex;gap:.6rem;align-items:center}
.wb-ava{width:2.3rem;height:2.3rem;flex-shrink:0;border-radius:.75rem;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:#fff}
.wb-item-n{font-weight:600;font-size:.85rem;color:var(--t);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.wb-item-m{font-size:.68rem;color:var(--m);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.wb-chip{display:inline-block;padding:.14rem .55rem;border-radius:999px;font-size:.63rem;font-weight:600;white-space:nowrap}
.wb-dots{display:flex;gap:.3rem;align-items:center}
.wb-dot{width:.5rem;height:.5rem;border-radius:50%;background:rgba(148,163,184,.3);position:relative}
.wb-dot.done{background:#34d399}.wb-dot.current{background:#38bdf8;box-shadow:0 0 6px #38bdf8}.wb-dot.danger{background:#f87171}
.wb-dot.locked{background:transparent;border:1px dashed rgba(148,163,184,.5)}
.wb-item-f{display:flex;justify-content:space-between;align-items:center;font-size:.66rem;color:var(--m)}
.wb-prog{height:.32rem;border-radius:999px;background:rgba(148,163,184,.2);overflow:hidden;flex:1}
.wb-prog i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#34d399,#38bdf8)}
.wb-detail{display:flex;flex-direction:column;gap:1rem;padding:1.1rem}
.wb-dhead{display:flex;flex-wrap:wrap;gap:.9rem;align-items:center}
.wb-dhead .wb-ava{width:3rem;height:3rem;font-size:1rem}
.wb-dname{font-size:1.15rem;font-weight:700;color:var(--t)}
.wb-dmeta{display:flex;flex-wrap:wrap;gap:.3rem 1rem;font-size:.74rem;color:var(--t2)}
.wb-dmeta svg{width:.85rem;height:.85rem;vertical-align:-2px;margin-right:.25rem}
.wb-steps{display:flex;gap:0;overflow-x:auto;padding:.4rem 0}
.wb-step{flex:1;min-width:5.4rem;display:flex;flex-direction:column;align-items:center;gap:.35rem;position:relative}
.wb-step::before{content:'';position:absolute;top:.8rem;left:-50%;width:100%;height:2px;background:rgba(148,163,184,.25)}
.wb-step:first-child::before{display:none}
.wb-step.done::before{background:#34d399}
.wb-step-b{width:1.65rem;height:1.65rem;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(148,163,184,.18);color:var(--m);z-index:1;font-size:.7rem}
.wb-step-b svg{width:.9rem;height:.9rem}
.wb-step.done .wb-step-b{background:#34d399;color:#052e22}
.wb-step.current .wb-step-b{background:#38bdf8;color:#082f49;box-shadow:0 0 10px rgba(56,189,248,.7)}
.wb-step.danger .wb-step-b{background:#f87171;color:#450a0a}
.wb-step.locked .wb-step-b{background:transparent;border:1px dashed rgba(148,163,184,.5)}
.wb-step-l{font-size:.62rem;text-align:center;color:var(--m);max-width:7rem}
.wb-step.current .wb-step-l{color:var(--t);font-weight:600}
.wb-dtabs{display:flex;gap:.3rem;border-bottom:1px solid var(--line);padding-bottom:.5rem}
.wb-dtab{border:none;background:transparent;padding:.35rem .8rem;border-radius:.6rem;font-size:.76rem;color:var(--m);cursor:pointer}
.wb-dtab.on{background:rgba(56,189,248,.14);color:#38bdf8;font-weight:600}
.wb-cols{display:grid;grid-template-columns:1fr 15rem;gap:1rem;align-items:start}
@media(max-width:900px){.wb-cols{grid-template-columns:1fr}}
.wb-sec{border:1px solid var(--line);border-radius:.8rem;padding:.85rem .95rem;display:flex;flex-direction:column;gap:.55rem;background:rgba(2,6,23,.1)}
.wb-sec-t{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--m)}
.wb-doc{display:flex;align-items:center;gap:.55rem;font-size:.77rem;color:var(--t2)}
.wb-doc-s{margin-left:auto;font-size:.66rem;font-weight:600;white-space:nowrap}
.wb-kv{display:flex;gap:.6rem;font-size:.76rem}
.wb-kv b{color:var(--m);font-weight:500;min-width:7.5rem;flex-shrink:0}
.wb-kv span{color:var(--t2);overflow-wrap:anywhere}
.wb-note{border-left:3px solid var(--h,#fbbf24);border-radius:.5rem;background:color-mix(in srgb,var(--h,#fbbf24) 9%,transparent);padding:.6rem .75rem;font-size:.75rem;color:var(--t2)}
.wb-acts{display:flex;flex-direction:column;gap:.45rem}
.wb-btn{--h:#38bdf8;display:flex;align-items:center;gap:.5rem;width:100%;border:1px solid color-mix(in srgb,var(--h) 45%,transparent);background:color-mix(in srgb,var(--h) 10%,transparent);color:var(--h);border-radius:.65rem;padding:.5rem .7rem;font-size:.74rem;font-weight:600;cursor:pointer;transition:all .15s;text-align:left}
.wb-btn:hover{background:color-mix(in srgb,var(--h) 20%,transparent)}
.wb-btn.solid{background:var(--h);color:#052e22;border-color:var(--h)}
.wb-btn svg{width:.95rem;height:.95rem;flex-shrink:0}
.wb-empty{padding:2.5rem 1rem;text-align:center;color:var(--m);font-size:.85rem}
.wb-ev{display:flex;gap:.6rem;font-size:.74rem;color:var(--t2);padding:.4rem 0;border-bottom:1px dashed var(--line)}
.wb-ev:last-child{border-bottom:none}
.wb-ev time{color:var(--m);white-space:nowrap;font-size:.68rem}
.wb-modal{position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;background:rgba(2,6,23,.6);backdrop-filter:blur(4px)}
.wb-modal-c{width:min(30rem,92vw);padding:1.2rem;display:flex;flex-direction:column;gap:.8rem}
.wb-modal-t{font-size:.95rem;font-weight:700;color:var(--t)}
.wb-modal textarea,.wb-modal select{width:100%;border:1px solid var(--line);border-radius:.6rem;background:rgba(2,6,23,.25);color:var(--t);font-size:.8rem;padding:.55rem .7rem}
.wb-modal textarea{min-height:6rem;resize:vertical}
.wb-modal-f{display:flex;gap:.5rem;justify-content:flex-end}
.wb-modal-f .wb-btn{width:auto}
@media (prefers-reduced-motion:reduce){.wb-tile,.wb-item,.wb-btn{transition:none}.wb-tile:hover,.wb-item:hover{transform:none}}
</style>

<div class="wb">

    {{-- KPI tiles --}}
    <div class="wb-stats">
        @foreach ($stats as $s)
            <div class="wb-glass wb-tile {{ $tab === $s['key'] ? 'on' : '' }}" style="--h:{{ $s['hue'] }}" wire:click="setTab('{{ $s['key'] }}')">
                <span class="wb-tile-ic">@svg($s['icon'])</span>
                <span>
                    <span class="wb-tile-n">{{ $s['count'] }}</span>
                    <div class="wb-tile-l">{{ __('bikube.worker_board.tile_' . $s['key']) }}</div>
                    @if ($s['delta'] > 0)<div class="wb-tile-d">+{{ $s['delta'] }} {{ __('bikube.worker_board.delta_7d') }}</div>@endif
                </span>
            </div>
        @endforeach
    </div>

    {{-- search + tabs --}}
    <div class="wb-glass wb-bar">
        <label class="wb-search">
            @svg('heroicon-m-magnifying-glass')
            <input type="text" wire:model.live.debounce.400ms="search" placeholder="{{ __('bikube.worker_board.search_placeholder') }}">
        </label>
        <div class="wb-tabs">
            @foreach (['all', 'new', 'review', 'missing', 'ready', 'closed'] as $t)
                <button type="button" class="wb-tab {{ $tab === $t ? 'on' : '' }}" wire:click="setTab('{{ $t }}')">
                    {{ __('bikube.worker_board.tab_' . $t) }} <b>{{ $tabs[$t] }}</b>
                </button>
            @endforeach
        </div>
    </div>

    <div class="wb-body">

        {{-- applicant list --}}
        <div class="wb-list">
            @forelse ($apps as $a)
                @php $sc = $hex($res::statusColor($a->status)); $p = $this->docProgress($a); @endphp
                <div class="wb-glass wb-item {{ $selectedId === $a->id ? 'on' : '' }}" style="--h:{{ $sc }}" wire:click="selectRecord({{ $a->id }})">
                    <div class="wb-item-h">
                        <span class="wb-ava" style="background:hsl({{ $avatarHue($a) }} 55% 42%)">{{ $initials($a->name) }}</span>
                        <span style="min-width:0;flex:1;overflow:hidden">
                            <div class="wb-item-n">{{ $a->name }}</div>
                            <div class="wb-item-m">{{ $a->email }}</div>
                        </span>
                        <span class="wb-chip" style="margin-left:auto;color:{{ $sc }};background:{{ $sc }}1f;border:1px solid {{ $sc }}40">{{ $res::statusLabel($a->status) }}</span>
                    </div>
                    <div class="wb-dots">
                        @foreach ($this->steps($a) as $st)<span class="wb-dot {{ $st['state'] }}" title="{{ $st['label'] }}"></span>@endforeach
                        <span style="margin-left:auto;font-size:.66rem;color:var(--m)">{{ __('bikube.worker_board.docs_short') }} {{ $p['ok'] }}/{{ $p['total'] }}</span>
                    </div>
                    <div class="wb-item-f">
                        <span>{{ $a->desired_service_area ?: '—' }}</span>
                        <span>{{ $a->submitted_at?->translatedFormat('j M, H:i') }}</span>
                    </div>
                </div>
            @empty
                <div class="wb-glass wb-empty">{{ __('bikube.worker_board.no_results') }}</div>
            @endforelse
        </div>

        {{-- detail --}}
        @if ($sel)
            @php
                $sc = $hex($res::statusColor($sel->status));
                $p = $this->docProgress($sel);
                $ready = ($sel->metadata['owner_activation_status'] ?? 'blocked') === 'ready_for_owner_approval';
                $open = in_array($sel->status, ['application_submitted', 'submitted', 'under_admin_review'], true);
            @endphp
            <div class="wb-glass wb-detail">
                <div class="wb-dhead">
                    <span class="wb-ava" style="background:hsl({{ $avatarHue($sel) }} 55% 42%)">{{ $initials($sel->name) }}</span>
                    <span style="min-width:0">
                        <div class="wb-dname">{{ $sel->name }}</div>
                        <div class="wb-dmeta">
                            <span>@svg('heroicon-m-envelope'){{ $sel->email }}</span>
                            @if ($sel->phone)<span>@svg('heroicon-m-phone'){{ $sel->phone }}</span>@endif
                            @if ($sel->desired_service_area)<span>@svg('heroicon-m-map-pin'){{ $sel->desired_service_area }}</span>@endif
                            @if ($sel->vehicle_type)<span>@svg('heroicon-m-truck'){{ $res::vehicleLabel((string) $sel->vehicle_type) }}</span>@endif
                        </div>
                    </span>
                    <span class="wb-chip" style="margin-left:auto;color:{{ $sc }};background:{{ $sc }}1f;border:1px solid {{ $sc }}40">{{ $res::statusLabel($sel->status) }}</span>
                </div>

                {{-- pipeline --}}
                <div class="wb-steps">
                    @foreach ($this->steps($sel) as $i => $st)
                        <div class="wb-step {{ $st['state'] }}">
                            <span class="wb-step-b">
                                @if ($st['state'] === 'done') @svg('heroicon-m-check')
                                @elseif ($st['state'] === 'locked') @svg('heroicon-m-lock-closed')
                                @elseif ($st['state'] === 'danger') @svg('heroicon-m-x-mark')
                                @else {{ $i + 1 }} @endif
                            </span>
                            <span class="wb-step-l">{{ $st['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="wb-dtabs">
                    <button type="button" class="wb-dtab {{ $detailTab === 'overview' ? 'on' : '' }}" wire:click="setDetailTab('overview')">{{ __('bikube.worker_board.dt_overview') }}</button>
                    <button type="button" class="wb-dtab {{ $detailTab === 'documents' ? 'on' : '' }}" wire:click="setDetailTab('documents')">{{ __('bikube.worker_board.dt_documents') }} ({{ $p['ok'] }}/{{ $p['total'] }})</button>
                    <button type="button" class="wb-dtab {{ $detailTab === 'activity' ? 'on' : '' }}" wire:click="setDetailTab('activity')">{{ __('bikube.worker_board.dt_activity') }}</button>
                </div>

                <div class="wb-cols">
                    <div style="display:flex;flex-direction:column;gap:1rem;min-width:0">

                        @if ($detailTab === 'overview')
                            <div class="wb-sec">
                                <div class="wb-sec-t">{{ __('bikube.worker_board.sec_verification') }}</div>
                                @forelse ($sel->documents as $d)
                                    @php [$dc, $dl] = $docState($d->status); @endphp
                                    <div class="wb-doc">
                                        <span style="color:{{ $dc }}">@svg($d->status === 'approved' ? 'heroicon-m-check-circle' : ($d->status === 'submitted' ? 'heroicon-m-clock' : (in_array($d->status, ['rejected', 'expired']) ? 'heroicon-m-x-circle' : 'heroicon-m-minus-circle')), 'w-4 h-4')</span>
                                        {{ $res::docTypeLabel((string) $d->document_type) }}
                                        <span class="wb-doc-s" style="color:{{ $dc }}">{{ $dl }}</span>
                                    </div>
                                @empty
                                    <div style="font-size:.75rem;color:var(--m);font-style:italic">{{ __('bikube.worker_admin.no_checklist_yet') }}</div>
                                @endforelse
                                @if ($p['total'] > 0)
                                    <div style="display:flex;align-items:center;gap:.6rem;margin-top:.2rem">
                                        <div class="wb-prog"><i style="width:{{ $p['pct'] }}%"></i></div>
                                        <span style="font-size:.68rem;color:var(--m);white-space:nowrap">{{ __('bikube.worker_board.docs_completed') }} {{ $p['ok'] }}/{{ $p['total'] }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="wb-sec">
                                <div class="wb-sec-t">{{ __('bikube.worker_board.sec_summary') }}</div>
                                <div class="wb-kv"><b>{{ __('bikube.worker_board.sum_services') }}</b><span>{{ collect(is_array($sel->capabilities) ? $sel->capabilities : [])->map(fn ($v) => $res::capabilityLabel((string) $v))->implode(', ') ?: '—' }}</span></div>
                                <div class="wb-kv"><b>{{ __('bikube.worker_board.sum_transport') }}</b><span>{{ $sel->vehicle_type ? $res::vehicleLabel((string) $sel->vehicle_type) : '—' }}</span></div>
                                <div class="wb-kv"><b>{{ __('bikube.worker_board.sum_area') }}</b><span>{{ $sel->desired_service_area ?: '—' }}</span></div>
                                @if (filled($sel->experience_notes))<div class="wb-kv"><b>{{ __('bikube.worker_board.sum_experience') }}</b><span>{{ $sel->experience_notes }}</span></div>@endif
                                @if (filled($sel->metadata['availability_note'] ?? null))<div class="wb-kv"><b>{{ __('bikube.worker_board.sum_availability') }}</b><span>{{ $sel->metadata['availability_note'] }}</span></div>@endif
                                @if (filled($sel->decision_reason))<div class="wb-kv"><b>{{ __('bikube.worker_board.sum_decision') }}</b><span>{{ $sel->decision_reason }}</span></div>@endif
                            </div>

                            {{-- recommendation --}}
                            @if ($ready)
                                <div class="wb-note" style="--h:#34d399"><b>{{ __('bikube.worker_board.ready_title') }}</b> — {{ __('bikube.worker_board.ready_text') }}</div>
                            @elseif (! empty($selEval['blockers']))
                                <div class="wb-note" style="--h:#fbbf24">
                                    <b>{{ __('bikube.worker_board.blockers_title') }}</b>
                                    <ul style="margin:.35rem 0 0;padding-left:1rem;display:flex;flex-direction:column;gap:.2rem">
                                        @foreach ($selEval['blockers'] as $b)<li>{{ $b }}</li>@endforeach
                                    </ul>
                                </div>
                            @endif
                        @endif

                        @if ($detailTab === 'documents')
                            <div class="wb-sec">
                                <div class="wb-sec-t">{{ __('bikube.worker_board.dt_documents') }}</div>
                                @forelse ($sel->documents as $d)
                                    @php [$dc, $dl] = $docState($d->status); @endphp
                                    <div class="wb-doc">
                                        <span style="color:{{ $dc }}">@svg('heroicon-m-document-text', 'w-4 h-4')</span>
                                        <span style="min-width:0">
                                            {{ $res::docTypeLabel((string) $d->document_type) }}
                                            <div style="font-size:.64rem;color:var(--m)">{{ $d->required ? __('bikube.worker_board.doc_required') : __('bikube.worker_board.doc_optional') }} · {{ $d->updated_at?->translatedFormat('j M Y, H:i') }}</div>
                                        </span>
                                        <span class="wb-doc-s" style="color:{{ $dc }}">{{ $dl }}</span>
                                    </div>
                                @empty
                                    <div style="font-size:.75rem;color:var(--m);font-style:italic">{{ __('bikube.worker_admin.no_checklist_yet') }}</div>
                                @endforelse
                            </div>
                        @endif

                        @if ($detailTab === 'activity')
                            <div class="wb-sec">
                                <div class="wb-sec-t">{{ __('bikube.worker_board.dt_activity') }}</div>
                                @forelse ($sel->events as $e)
                                    <div class="wb-ev">
                                        <time>{{ $e->created_at?->translatedFormat('j M, H:i') }}</time>
                                        <span style="min-width:0">
                                            {{ str($e->event_type)->replace(['.', '_'], ' ') }}
                                            @if ($e->from_status || $e->to_status)<span style="color:var(--m)"> · {{ $e->from_status ?: '∅' }} → {{ $e->to_status ?: '∅' }}</span>@endif
                                            @if ($e->note)<div style="color:var(--m);font-size:.68rem">{{ $e->note }}</div>@endif
                                        </span>
                                    </div>
                                @empty
                                    <div style="font-size:.75rem;color:var(--m);font-style:italic">{{ __('bikube.worker_board.no_events') }}</div>
                                @endforelse
                            </div>
                        @endif
                    </div>

                    {{-- action rail --}}
                    <div class="wb-acts">
                        <div class="wb-sec-t" style="padding:.1rem .1rem 0">{{ __('bikube.worker_board.sec_actions') }}</div>
                        @if ($canManage)
                            @if ($ready)
                                <div class="wb-note" style="--h:#34d399;font-size:.68rem">{{ __('bikube.worker_board.owner_gate_note') }}</div>
                            @endif
                            @if (in_array($sel->status, ['application_submitted', 'submitted'], true))
                                <button type="button" class="wb-btn solid" style="--h:#34d399" wire:click="openModal('review')">@svg('heroicon-m-eye'){{ __('bikube.worker_board.act_mark_review') }}</button>
                            @endif
                            @if ($sel->status === 'under_admin_review' && $p['total'] === 0)
                                <button type="button" class="wb-btn" style="--h:#38bdf8" wire:click="openModal('checklist')">@svg('heroicon-m-clipboard-document-list'){{ __('bikube.worker_board.act_prepare_checklist') }}</button>
                            @endif
                            @if (! ($sel->user_id && $p['total'] > 0))
                                <button type="button" class="wb-btn" style="--h:#38bdf8" wire:click="openModal('handoff')">@svg('heroicon-m-key'){{ __('bikube.worker_board.act_handoff') }}</button>
                            @endif
                            @if (($selEval['ready_for_owner_approval'] ?? false) && ! $ready)
                                <button type="button" class="wb-btn solid" style="--h:#fbbf24" wire:click="openModal('ready')">@svg('heroicon-m-shield-check'){{ __('bikube.worker_board.act_mark_ready') }}</button>
                            @endif
                            <button type="button" class="wb-btn" style="--h:#38bdf8" wire:click="openModal('email')">@svg('heroicon-m-paper-airplane'){{ __('bikube.worker_board.act_send_email') }}</button>
                            <button type="button" class="wb-btn" style="--h:#94a3b8" wire:click="actRefresh">@svg('heroicon-m-arrow-path'){{ __('bikube.worker_board.act_refresh') }}</button>
                            @if ($open)
                                <button type="button" class="wb-btn" style="--h:#f87171" wire:click="openModal('reject')">@svg('heroicon-m-x-circle'){{ __('bikube.worker_board.act_reject') }}</button>
                                <button type="button" class="wb-btn" style="--h:#94a3b8" wire:click="openModal('withdraw')">@svg('heroicon-m-archive-box'){{ __('bikube.worker_board.act_withdraw') }}</button>
                            @endif
                        @endif
                        <a class="wb-btn" style="--h:#a78bfa;text-decoration:none" href="{{ $res::getUrl('edit', ['record' => $sel]) }}">@svg('heroicon-m-pencil-square'){{ __('bikube.worker_board.act_edit') }}</a>
                    </div>
                </div>
            </div>
        @else
            <div class="wb-glass wb-empty">{{ __('bikube.worker_board.select_hint') }}</div>
        @endif
    </div>

    {{-- modal --}}
    @if ($modal !== '')
        @php
            $conf = match ($modal) {
                'review' => ['t' => __('bikube.worker_board.act_mark_review'), 'a' => 'actMarkReview', 'text' => 'optional'],
                'checklist' => ['t' => __('bikube.worker_board.act_prepare_checklist'), 'a' => 'actPrepareChecklist', 'text' => 'optional'],
                'handoff' => ['t' => __('bikube.worker_board.act_handoff'), 'a' => 'actHandoff', 'text' => 'none'],
                'email' => ['t' => __('bikube.worker_board.act_send_email'), 'a' => 'actSendEmail', 'text' => 'optional'],
                'ready' => ['t' => __('bikube.worker_board.act_mark_ready'), 'a' => 'actMarkReady', 'text' => 'required'],
                'reject' => ['t' => __('bikube.worker_board.act_reject'), 'a' => 'actReject', 'text' => 'required'],
                'withdraw' => ['t' => __('bikube.worker_board.act_withdraw'), 'a' => 'actWithdraw', 'text' => 'optional'],
                default => null,
            };
        @endphp
        @if ($conf)
            <div class="wb-modal" wire:click.self="closeModal">
                <div class="wb-glass wb-modal-c">
                    <div class="wb-modal-t">{{ $conf['t'] }}</div>
                    @if ($modal === 'handoff')
                        <div style="font-size:.78rem;color:var(--t2)">{{ __('bikube.worker_board.handoff_confirm') }}</div>
                    @endif
                    @if ($modal === 'email')
                        <select wire:model="emailKind">
                            @foreach ($emailKinds as $k)<option value="{{ $k }}">{{ __('bikube.worker_board.kind_' . $k) }}</option>@endforeach
                        </select>
                    @endif
                    @if ($conf['text'] !== 'none')
                        <textarea wire:model="modalText" placeholder="{{ $conf['text'] === 'required' ? __('bikube.worker_board.m_reason_required') : __('bikube.worker_board.m_note_optional') }}"></textarea>
                    @endif
                    <div class="wb-modal-f">
                        <button type="button" class="wb-btn" style="--h:#94a3b8" wire:click="closeModal">{{ __('bikube.worker_board.m_cancel') }}</button>
                        <button type="button" class="wb-btn solid" style="--h:#34d399" wire:click="{{ $conf['a'] }}" wire:loading.attr="disabled">{{ __('bikube.worker_board.m_confirm') }}</button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
</x-filament-panels::page>

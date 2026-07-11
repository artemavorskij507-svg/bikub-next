<x-filament-panels::page>
@php
    $B = \App\Filament\Resources\WorkerDocuments\Pages\ListWorkerDocuments::class;
    $AppRes = \App\Filament\Resources\WorkerApplications\WorkerApplicationResource::class;

    $stats = $this->stats();
    $counts = $this->tabCounts();
    $docs = $this->filteredQuery()->get();
    $sel = $this->selected();
    $canManage = auth()->user()?->can('admin.people.manage') ?? false;
    $canFiles = auth()->user()?->can('admin.people.documents.download') ?? false;

    $tabs = [
        'all' => __('bikube.worker_docs.tab_all'),
        'review' => __('bikube.worker_docs.tab_review'),
        'requested' => __('bikube.worker_docs.tab_requested'),
        'approved' => __('bikube.worker_docs.tab_approved'),
        'issues' => __('bikube.worker_docs.tab_issues'),
    ];

    $selMedia = $sel?->getFirstMedia('worker_documents');
    $selIsImage = $selMedia && str_starts_with((string) $selMedia->mime_type, 'image/');
    $selIsPdf = $selMedia && $selMedia->mime_type === 'application/pdf';
    [$selHex, $selBg] = $sel ? $B::statusHex($sel->status) : ['#94a3b8', 'rgba(148,163,184,.14)'];
@endphp

<style>
.wd{position:relative;z-index:1;display:flex;flex-direction:column;gap:1rem;color:#e2e8f0;--panel:rgba(17,28,48,.82);--line:rgba(148,163,184,.16);--muted:#94a3b8;--brand:#84ff2a}
.wd *{box-sizing:border-box}
.fi-page-header,.fi-header,.fi-breadcrumbs{display:none!important}
.dark .wd-bgfx{position:fixed;inset:0;z-index:0;pointer-events:none;background:
 radial-gradient(60rem 34rem at 8% -6%,rgba(11,124,255,.14),transparent 60%),
 radial-gradient(52rem 30rem at 96% 14%,rgba(51,226,111,.10),transparent 60%),
 radial-gradient(44rem 30rem at 55% 110%,rgba(0,229,255,.08),transparent 60%),
 linear-gradient(180deg,#060b16,#08101f 45%,#060c18)}
.dark .wd-bgfx::after{content:'';position:absolute;inset:0;background-image:linear-gradient(rgba(148,163,184,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(148,163,184,.05) 1px,transparent 1px);background-size:48px 48px;mask-image:radial-gradient(70rem 40rem at 50% 0%,#000 30%,transparent 75%)}
.wd-glass{border:1px solid var(--line);border-radius:1rem;background:var(--panel);box-shadow:0 14px 40px rgba(0,0,0,.35),inset 0 1px 0 rgba(255,255,255,.05)}
@keyframes wdEnter{from{opacity:0;transform:translateY(10px);filter:blur(4px)}to{opacity:1;transform:none;filter:none}}
.wd-enter{animation:wdEnter .5s cubic-bezier(.2,.7,.2,1) both}
.wd-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap}
.wd-head h1{margin:0;font-size:1.35rem;font-weight:800;letter-spacing:-.01em;color:#f8fafc}
.wd-head p{margin:.15rem 0 0;font-size:.8rem;color:var(--muted)}
.wd-live{display:inline-flex;align-items:center;gap:.45rem;font-size:.72rem;font-weight:700;color:#4ade80}
.wd-live i{width:.5rem;height:.5rem;border-radius:999px;background:#4ade80;box-shadow:0 0 0 0 rgba(74,222,128,.6);animation:wdPing 2.4s ease-out infinite}
@keyframes wdPing{0%{box-shadow:0 0 0 0 rgba(74,222,128,.55)}70%{box-shadow:0 0 0 .55rem rgba(74,222,128,0)}100%{box-shadow:0 0 0 0 rgba(74,222,128,0)}}
.wd-export{display:inline-flex;align-items:center;gap:.4rem;border:1px solid rgba(132,255,42,.4);border-radius:.6rem;padding:.42rem .8rem;background:rgba(132,255,42,.1);color:#bdf6d9;font-size:.75rem;font-weight:700;cursor:pointer;transition:background .15s}
.wd-export:hover{background:rgba(132,255,42,.18)}
.wd-tiles{display:grid;grid-template-columns:repeat(5,1fr);gap:.8rem}
@media(max-width:1250px){.wd-tiles{grid-template-columns:repeat(3,1fr)}}
@media(max-width:760px){.wd-tiles{grid-template-columns:repeat(2,1fr)}}
.wd-tile{--h:#0b7cff;--h2:#003b95;position:relative;overflow:hidden;display:flex;flex-direction:column;gap:.3rem;border:1px solid color-mix(in srgb,var(--h) 34%,transparent);border-radius:1rem;padding:.9rem 1rem;background:linear-gradient(155deg,color-mix(in srgb,var(--h2) 68%,#060b16),rgba(8,14,26,.92));box-shadow:0 12px 32px rgba(0,0,0,.35);transition:transform .22s ease,box-shadow .22s ease}
.wd-tile:hover{transform:translateY(-4px) rotateX(2deg);box-shadow:0 20px 44px rgba(0,0,0,.5)}
.wd-tile::after{content:'';position:absolute;top:-40%;right:-25%;width:60%;height:120%;background:radial-gradient(circle,color-mix(in srgb,var(--h) 34%,transparent),transparent 70%);pointer-events:none}
.wd-tile-l{font-size:.68rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:color-mix(in srgb,var(--h) 70%,#e2e8f0)}
.wd-tile-row{display:flex;align-items:flex-end;justify-content:space-between;gap:.5rem}
.wd-tile-n{font-size:1.7rem;font-weight:800;line-height:1;color:#f8fafc}
.wd-spark{width:5.4rem;height:2rem;overflow:visible}
.wd-spark polyline{fill:none;stroke:var(--h);stroke-width:2;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:200;stroke-dashoffset:200;animation:wdDraw 1.4s .3s ease forwards}
@keyframes wdDraw{to{stroke-dashoffset:0}}
.wd-bar{position:relative;display:flex;align-items:center;gap:.8rem;flex-wrap:wrap;padding:.7rem .9rem;border-radius:1rem}
.wd-bar::after{content:'';position:absolute;inset:-1px;border-radius:1rem;padding:1px;background:linear-gradient(120deg,transparent 20%,rgba(132,255,42,.55) 40%,rgba(0,229,255,.4) 60%,transparent 80%) 0 0/300% 100%;-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;animation:wdFlow 7s linear infinite;pointer-events:none}
@keyframes wdFlow{to{background-position:300% 0}}
.wd-search{flex:1 1 16rem;min-width:12rem;border:1px solid var(--line);border-radius:.65rem;padding:.5rem .8rem;background:rgba(8,14,26,.7);color:#e2e8f0;font-size:.8rem;outline:none;transition:border-color .15s,box-shadow .15s}
.wd-search:focus{border-color:rgba(132,255,42,.6);box-shadow:0 0 0 3px rgba(132,255,42,.14)}
.wd-tabs{display:flex;gap:.35rem;flex-wrap:wrap}
.wd-tab{display:inline-flex;align-items:center;gap:.4rem;border:1px solid var(--line);border-radius:999px;padding:.35rem .8rem;background:transparent;color:var(--muted);font-size:.74rem;font-weight:700;cursor:pointer;transition:all .15s}
.wd-tab:hover{color:#e2e8f0;border-color:rgba(148,163,184,.4)}
.wd-tab.on{color:#06100b;background:linear-gradient(120deg,#84ff2a,#22e58a);border-color:transparent;box-shadow:0 6px 18px rgba(34,229,138,.3)}
.wd-tab b{font-weight:800;opacity:.75}
.wd-layout{display:grid;grid-template-columns:minmax(19rem,26rem) 1fr;gap:1rem;align-items:start}
@media(max-width:1000px){.wd-layout{grid-template-columns:1fr}}
.wd-list{position:sticky;top:5rem;display:flex;flex-direction:column;gap:.55rem;max-height:calc(100vh - 6.5rem);overflow-y:auto;padding:.7rem;scrollbar-width:thin;scrollbar-color:rgba(148,163,184,.35) transparent}
.wd-list::-webkit-scrollbar{width:.4rem}
.wd-list::-webkit-scrollbar-thumb{border-radius:999px;background:rgba(148,163,184,.35)}
@media(max-width:1000px){.wd-list{position:static;max-height:19rem}}
.wd-item{flex-shrink:0;position:relative;display:flex;flex-direction:column;gap:.35rem;border:1px solid var(--line);border-radius:.8rem;padding:.65rem .8rem;background:rgba(10,17,32,.6);cursor:pointer;text-align:left;transition:border-color .15s,box-shadow .15s,transform .15s;color:inherit;width:100%}
.wd-item:hover{border-color:rgba(132,255,42,.32);transform:translateX(2px)}
.wd-item.on{border-color:rgba(132,255,42,.72);box-shadow:0 0 0 1px rgba(132,255,42,.18),0 0 30px rgba(132,255,42,.14),inset 0 1px 0 rgba(255,255,255,.08)}
.wd-item-top{display:flex;align-items:center;justify-content:space-between;gap:.5rem}
.wd-item-name{font-size:.82rem;font-weight:700;color:#f1f5f9;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.wd-dot{flex-shrink:0;width:.55rem;height:.55rem;border-radius:999px}
.wd-dot.pulse{animation:wdDot 2s ease-in-out infinite}
@keyframes wdDot{0%,100%{box-shadow:0 0 0 0 var(--dc)}50%{box-shadow:0 0 0 .35rem transparent}}
.wd-item-sub{display:flex;align-items:center;gap:.5rem;font-size:.7rem;color:var(--muted);flex-wrap:wrap}
.wd-chip{display:inline-flex;align-items:center;gap:.3rem;border-radius:999px;padding:.12rem .55rem;font-size:.66rem;font-weight:700}
.wd-detail{display:flex;flex-direction:column;gap:.9rem;padding:1.1rem}
@keyframes wdFade{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
.wd-fadein{animation:wdFade .35s ease both}
.wd-dhead{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap}
.wd-dhead h2{margin:0;font-size:1.05rem;font-weight:800;color:#f8fafc}
.wd-dhead a{color:#7dd3fc;text-decoration:none;font-size:.78rem}
.wd-dhead a:hover{text-decoration:underline}
.wd-sec{font-size:.68rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.wd-preview{position:relative;display:flex;align-items:center;justify-content:center;min-height:11rem;border:1px dashed rgba(148,163,184,.3);border-radius:.9rem;background:rgba(6,11,22,.6);overflow:hidden}
.wd-preview img{max-width:100%;max-height:26rem;object-fit:contain;border-radius:.5rem}
.wd-preview iframe{width:100%;height:30rem;border:0;background:#fff;border-radius:.5rem;color-scheme:light}
.wd-preview-empty{display:flex;flex-direction:column;align-items:center;gap:.5rem;padding:1.6rem 1rem;color:var(--muted);font-size:.78rem;text-align:center;max-width:26rem}
.wd-preview-empty svg{width:2.2rem;height:2.2rem;opacity:.5}
.wd-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:.7rem}
.wd-meta > div{border:1px solid var(--line);border-radius:.7rem;padding:.55rem .7rem;background:rgba(10,17,32,.5)}
.wd-meta dt{margin:0;font-size:.62rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--muted)}
.wd-meta dd{margin:.25rem 0 0;font-size:.8rem;color:#e2e8f0;overflow-wrap:break-word}
.wd-callout{border:1px solid;border-radius:.8rem;padding:.7rem .9rem;font-size:.78rem;line-height:1.55}
.wd-actions{display:flex;flex-wrap:wrap;gap:.5rem}
.wd-btn{display:inline-flex;align-items:center;gap:.45rem;border:1px solid var(--line);border-radius:.65rem;padding:.5rem .85rem;background:rgba(15,23,42,.6);color:#e2e8f0;font-size:.76rem;font-weight:700;cursor:pointer;text-decoration:none;transition:all .15s}
.wd-btn:hover{transform:translateY(-1px);border-color:rgba(148,163,184,.45)}
.wd-btn.ok{border-color:rgba(52,211,153,.45);color:#6ee7b7;background:rgba(52,211,153,.08)}
.wd-btn.bad{border-color:rgba(248,113,113,.45);color:#fca5a5;background:rgba(248,113,113,.08)}
.wd-btn.warn{border-color:rgba(251,191,36,.45);color:#fcd34d;background:rgba(251,191,36,.08)}
.wd-btn svg{width:.95rem;height:.95rem}
.wd-note{font-size:.72rem;color:var(--muted);font-style:italic;overflow-wrap:anywhere;min-width:0}
.wd-found{font-size:.72rem;font-weight:700;color:#bdf6d9;white-space:nowrap}
.wd-modal{position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(3,7,15,.7);backdrop-filter:blur(4px)}
.wd-modal-card{width:100%;max-width:30rem;display:flex;flex-direction:column;gap:.8rem;border:1px solid rgba(148,163,184,.25);border-radius:1rem;padding:1.2rem;background:#0b1426;box-shadow:0 30px 80px rgba(0,0,0,.6);animation:wdFade .25s ease both;color-scheme:dark}
.wd-modal-card h3{margin:0;font-size:.95rem;font-weight:800;color:#f8fafc}
.wd-modal-card p{margin:0;font-size:.75rem;color:var(--muted);line-height:1.5}
.wd-modal-card label{display:flex;flex-direction:column;gap:.3rem;font-size:.7rem;font-weight:700;color:#cbd5e1}
.wd-modal-card textarea,.wd-modal-card input,.wd-modal-card select{border:1px solid var(--line);border-radius:.6rem;padding:.5rem .7rem;background:rgba(8,14,26,.8);color:#e2e8f0;font-size:.8rem;outline:none;color-scheme:dark}
.wd-modal-card textarea:focus,.wd-modal-card input:focus,.wd-modal-card select:focus{border-color:rgba(132,255,42,.55)}
.wd-modal-card select option{background:#0b1426;color:#e2e8f0}
.wd-modal-card input[type=date]::-webkit-calendar-picker-indicator{filter:invert(.75);cursor:pointer}
.wd-modal-foot{display:flex;justify-content:flex-end;gap:.5rem}
.wd-empty{display:flex;flex-direction:column;align-items:center;gap:.6rem;padding:3rem 1rem;color:var(--muted);font-size:.82rem}
@media(prefers-reduced-motion:reduce){.wd *,.wd::before,.wd::after,.wd-bgfx::after{animation:none!important;transition:none!important}.wd-spark polyline{stroke-dashoffset:0!important}}
.wb-lite .wd-bar::after,.wb-lite .wd-live i,.wb-lite .wd-dot.pulse{animation:none}
.wb-lite .wd-spark polyline{animation:none;stroke-dashoffset:0}
.wb-lite .wd-enter,.wb-lite .wd-fadein{animation:none}
</style>

<div class="dark:block hidden wd-bgfx" aria-hidden="true"></div>

{{-- Poll only while no modal is open: a background refresh must never re-render under a dialog the admin is typing in. --}}
<div class="wd" @if ($modal === '') wire:poll.60s @endif>
    <div class="wd-head wd-enter">
        <div>
            <h1>{{ __('bikube.worker_docs.title') }}</h1>
            <p>{{ __('bikube.worker_docs.subtitle') }}</p>
        </div>
        <div style="display:flex;align-items:center;gap:1rem">
            <span class="wd-live"><i></i>{{ __('bikube.worker_board.auto_refresh') }}</span>
            <button type="button" class="wd-export" wire:click="exportCsv">⬇ {{ __('bikube.worker_board.export_csv') }}</button>
        </div>
    </div>

    <div class="wd-tiles">
        @foreach ($stats as $i => $t)
            @php
                $max = max(max($t['spark']), 1);
                $pts = collect($t['spark'])->map(fn ($v, $k) => round($k * (86 / 6), 1).','.round(30 - ($v / $max) * 26, 1))->implode(' ');
            @endphp
            <div class="wd-tile wd-enter" style="--h:{{ $t['h'] }};--h2:{{ $t['h2'] }};animation-delay:{{ $i * 70 }}ms">
                <span class="wd-tile-l">{{ $t['label'] }}</span>
                <div class="wd-tile-row">
                    <span class="wd-tile-n">{{ $t['value'] }}</span>
                    <svg class="wd-spark" viewBox="0 0 86 32" preserveAspectRatio="none"><polyline points="{{ $pts }}" /></svg>
                </div>
            </div>
        @endforeach
    </div>

    <div class="wd-bar wd-glass wd-enter" style="animation-delay:.2s">
        <input type="search" class="wd-search" placeholder="{{ __('bikube.worker_docs.search_placeholder') }}" wire:model.live.debounce.400ms="search" />
        <div class="wd-tabs">
            @foreach ($tabs as $key => $label)
                <button type="button" class="wd-tab {{ $tab === $key ? 'on' : '' }}" wire:click="setTab('{{ $key }}')">{{ $label }} <b>{{ $counts[$key] }}</b></button>
            @endforeach
        </div>
        @if (trim($search) !== '')
            <span class="wd-found">{{ __('bikube.worker_docs.results_count', ['count' => $docs->count()]) }}</span>
        @endif
    </div>

    <div class="wd-layout">
        <div class="wd-list wd-glass wd-enter" style="animation-delay:.28s">
            @forelse ($docs as $doc)
                @php [$hex, $bg] = $B::statusHex($doc->status); @endphp
                <button type="button" class="wd-item {{ $selectedId === $doc->id ? 'on' : '' }}" wire:click="selectRecord({{ $doc->id }})" wire:key="doc-{{ $doc->id }}">
                    <div class="wd-item-top">
                        <span class="wd-item-name">{{ $doc->application?->name ?? __('bikube.worker_docs.no_applicant') }}</span>
                        <span class="wd-dot {{ $doc->status === 'submitted' ? 'pulse' : '' }}" style="background:{{ $hex }};--dc:{{ $bg }}"></span>
                    </div>
                    <div class="wd-item-sub">
                        <span class="wd-chip" style="color:{{ $hex }};background:{{ $bg }}">{{ $B::docTypeLabel($doc->document_type) }}</span>
                        <span style="color:{{ $hex }};font-weight:700">{{ __('bikube.worker_docs.st_'.$doc->status) }}</span>
                        @if ($doc->hasMedia('worker_documents'))<span title="{{ __('bikube.worker_docs.has_file') }}">📎</span>@endif
                        <span style="margin-left:auto">{{ $doc->updated_at?->diffForHumans(short: true) }}</span>
                    </div>
                </button>
            @empty
                <div class="wd-empty">{{ __('bikube.worker_docs.no_results') }}</div>
            @endforelse
        </div>

        <div class="wd-detail wd-glass wd-fadein" @if($sel) wire:key="det-{{ $sel->id }}-{{ $sel->updated_at?->timestamp }}" @endif>
            @if (! $sel)
                <div class="wd-empty">{{ __('bikube.worker_board.select_hint') }}</div>
            @else
                <div class="wd-dhead">
                    <div>
                        <h2>{{ $B::docTypeLabel($sel->document_type) }} — {{ $sel->application?->name ?? __('bikube.worker_docs.no_applicant') }}</h2>
                        @if ($sel->application)
                            <a href="{{ $AppRes::getUrl('edit', ['record' => $sel->application]) }}">{{ $sel->application->email }} → {{ __('bikube.worker_docs.open_application') }}</a>
                        @endif
                    </div>
                    <span class="wd-chip" style="color:{{ $selHex }};background:{{ $selBg }};border:1px solid {{ $selHex }}55;font-size:.74rem;padding:.3rem .75rem">{{ __('bikube.worker_docs.st_'.$sel->status) }}</span>
                </div>

                <div>
                    <div class="wd-sec" style="margin-bottom:.5rem">{{ __('bikube.worker_docs.sec_preview') }}</div>
                    <div class="wd-preview">
                        @if ($selMedia && $canFiles && $selIsImage)
                            <img src="{{ route('admin.worker-documents.preview', $sel) }}" alt="{{ $selMedia->file_name }}" loading="lazy" />
                        @elseif ($selMedia && $canFiles && $selIsPdf)
                            <iframe src="{{ route('admin.worker-documents.preview', $sel) }}#toolbar=0" title="{{ $selMedia->file_name }}"></iframe>
                        @elseif ($selMedia && ! $canFiles)
                            <div class="wd-preview-empty">
                                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                {{ __('bikube.worker_docs.no_file_permission') }}
                            </div>
                        @elseif ($selMedia)
                            <div class="wd-preview-empty">{{ $selMedia->file_name }} · {{ $selMedia->mime_type }}</div>
                        @else
                            <div class="wd-preview-empty">
                                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                {{ __('bikube.worker_docs.no_file_yet') }}
                            </div>
                        @endif
                    </div>
                    @if ($selMedia)
                        <div class="wd-note" style="margin-top:.4rem">{{ $selMedia->file_name }} · {{ number_format($selMedia->size / 1024, 0) }} KB · {{ $selMedia->mime_type }} · {{ __('bikube.worker_docs.preview_logged') }}</div>
                    @endif
                </div>

                <div>
                    <div class="wd-sec" style="margin-bottom:.5rem">{{ __('bikube.worker_docs.sec_details') }}</div>
                    <dl class="wd-meta" style="margin:0">
                        <div><dt>{{ __('bikube.worker_docs.f_required') }}</dt><dd>{{ $sel->required ? __('bikube.worker_board.doc_required') : __('bikube.worker_board.doc_optional') }}</dd></div>
                        <div><dt>{{ __('bikube.worker_docs.f_compliance') }}</dt><dd>{{ $B::complianceLabel($sel->compliance_status) }}</dd></div>
                        <div><dt>{{ __('bikube.worker_docs.f_risk') }}</dt><dd>{{ $B::riskLabel($sel->risk_level) }}</dd></div>
                        <div><dt>{{ __('bikube.worker_docs.f_expires') }}</dt><dd>{{ $sel->expires_at?->translatedFormat('j M Y') ?? '—' }}</dd></div>
                        <div><dt>{{ __('bikube.worker_docs.f_reviewed') }}</dt><dd>{{ $sel->reviewed_at ? $sel->reviewed_at->translatedFormat('j M Y H:i') : '—' }}</dd></div>
                        <div><dt>{{ __('bikube.worker_docs.f_updated') }}</dt><dd>{{ $sel->updated_at?->translatedFormat('j M Y H:i') }}</dd></div>
                    </dl>
                </div>

                @if (filled($sel->verification_note))
                    <div class="wd-callout" style="border-color:rgba(52,211,153,.35);background:rgba(52,211,153,.07);color:#a7f3d0"><b>{{ __('bikube.worker_docs.f_note') }}:</b> {{ $sel->verification_note }}</div>
                @endif
                @if (filled($sel->rejection_reason))
                    <div class="wd-callout" style="border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.07);color:#fecaca"><b>{{ __('bikube.worker_docs.f_rejection') }}:</b> {{ $sel->rejection_reason }}</div>
                @endif
                @if ($sel->supportTickets->isNotEmpty())
                    <div class="wd-note">{{ __('bikube.worker_docs.tickets') }}:
                        @foreach ($sel->supportTickets as $tk)
                            <a href="{{ \App\Filament\Resources\SupportTickets\SupportTicketResource::getUrl('view', ['record' => $tk]) }}" style="color:#7dd3fc">{{ $tk->ticket_number }}</a>@if(!$loop->last), @endif
                        @endforeach
                    </div>
                @endif

                <div>
                    <div class="wd-sec" style="margin-bottom:.5rem">{{ __('bikube.worker_board.sec_actions') }}</div>
                    <div class="wd-actions">
                        @if ($canManage && in_array($sel->status, ['pending', 'submitted', 'rejected', 'expired'], true))
                            <button type="button" class="wd-btn ok" wire:click="openModal('approve')">✓ {{ __('bikube.worker_docs.act_approve') }}</button>
                        @endif
                        @if ($canManage && $sel->status !== 'rejected')
                            <button type="button" class="wd-btn bad" wire:click="openModal('reject')">✕ {{ __('bikube.worker_docs.act_reject') }}</button>
                            <button type="button" class="wd-btn warn" wire:click="openModal('replace')">↻ {{ __('bikube.worker_docs.act_replace') }}</button>
                        @endif
                        @if ($canManage && in_array($sel->document_type, ['driver_license', 'vehicle_registration', 'insurance', 'other'], true) && ! ($sel->status === 'approved' && $sel->compliance_status === 'not_required'))
                            <button type="button" class="wd-btn" wire:click="openModal('notrequired')">∅ {{ __('bikube.worker_docs.act_not_required') }}</button>
                        @endif
                        @if ($selMedia && $canFiles)
                            <a class="wd-btn" href="{{ route('admin.worker-documents.download', $sel) }}" target="_blank" rel="noopener">⬇ {{ __('bikube.worker_docs.act_download') }}</a>
                        @endif
                        <button type="button" class="wd-btn" wire:click="openModal('ticket')">☰ {{ __('bikube.worker_docs.act_ticket') }}</button>
                        <a class="wd-btn" href="{{ \App\Filament\Resources\WorkerDocuments\WorkerDocumentResource::getUrl('edit', ['record' => $sel]) }}">✎ {{ __('bikube.worker_docs.act_edit') }}</a>
                    </div>
                    <div class="wd-note" style="margin-top:.55rem">{{ __('bikube.worker_docs.scope_note') }}</div>
                </div>
            @endif
        </div>
    </div>

    @if ($modal !== '' && $sel)
        {{-- x-on: (not @) — morphed-in elements lose @-shorthand attributes --}}
        <div class="wd-modal" wire:click.self="closeModal" x-data x-on:keydown.escape.window="$wire.closeModal()" role="dialog" aria-modal="true">
            <div class="wd-modal-card" x-init="$nextTick(() => $el.querySelector('textarea, input, select')?.focus())">
                @if ($modal === 'approve')
                    <h3>{{ __('bikube.worker_docs.act_approve') }}</h3>
                    <p>{{ __('bikube.worker_docs.approve_desc') }}</p>
                    <label>{{ __('bikube.worker_docs.f_note') }} *<textarea rows="3" wire:model.live.debounce.300ms="modalText"></textarea></label>
                    <label>{{ __('bikube.worker_docs.f_compliance') }}
                        <select wire:model.live="mCompliance">
                            <option value="controlled_pilot_verified">{{ __('bikube.worker_docs.c_controlled_pilot_verified') }}</option>
                            <option value="verified">{{ __('bikube.worker_docs.c_verified') }}</option>
                            <option value="needs_legal_review">{{ __('bikube.worker_docs.c_needs_legal_review') }}</option>
                            <option value="needs_insurance_review">{{ __('bikube.worker_docs.c_needs_insurance_review') }}</option>
                        </select>
                    </label>
                    <label>{{ __('bikube.worker_docs.f_risk') }}
                        <select wire:model.live="mRisk">
                            <option value="low">{{ __('bikube.worker_docs.r_low') }}</option>
                            <option value="medium">{{ __('bikube.worker_docs.r_medium') }}</option>
                            <option value="high">{{ __('bikube.worker_docs.r_high') }}</option>
                        </select>
                    </label>
                    <label>{{ __('bikube.worker_docs.f_expires_opt') }}<input type="date" wire:model.live="mExpires" /></label>
                    <div class="wd-modal-foot">
                        <button type="button" class="wd-btn" wire:click="closeModal">{{ __('bikube.worker_board.m_cancel') }}</button>
                        <button type="button" class="wd-btn ok" wire:click="actApprove" wire:loading.attr="disabled">{{ __('bikube.worker_board.m_confirm') }}</button>
                    </div>
                @elseif ($modal === 'reject' || $modal === 'replace')
                    <h3>{{ $modal === 'reject' ? __('bikube.worker_docs.act_reject') : __('bikube.worker_docs.act_replace') }}</h3>
                    <p>{{ $modal === 'reject' ? __('bikube.worker_docs.reject_desc') : __('bikube.worker_docs.replace_desc') }}</p>
                    <label>{{ __('bikube.worker_board.m_reason_required') }}<textarea rows="4" wire:model.live.debounce.300ms="modalText"></textarea></label>
                    <div class="wd-modal-foot">
                        <button type="button" class="wd-btn" wire:click="closeModal">{{ __('bikube.worker_board.m_cancel') }}</button>
                        <button type="button" class="wd-btn bad" wire:click="{{ $modal === 'reject' ? 'actReject' : 'actReplace' }}" wire:loading.attr="disabled">{{ __('bikube.worker_board.m_confirm') }}</button>
                    </div>
                @elseif ($modal === 'notrequired')
                    <h3>{{ __('bikube.worker_docs.act_not_required') }}</h3>
                    <p>{{ __('bikube.worker_docs.not_required_desc') }}</p>
                    <label>{{ __('bikube.worker_board.m_reason_required') }}<textarea rows="4" wire:model.live.debounce.300ms="modalText"></textarea></label>
                    <div class="wd-modal-foot">
                        <button type="button" class="wd-btn" wire:click="closeModal">{{ __('bikube.worker_board.m_cancel') }}</button>
                        <button type="button" class="wd-btn warn" wire:click="actNotRequired" wire:loading.attr="disabled">{{ __('bikube.worker_board.m_confirm') }}</button>
                    </div>
                @elseif ($modal === 'ticket')
                    <h3>{{ __('bikube.worker_docs.act_ticket') }}</h3>
                    <label>{{ __('bikube.worker_docs.t_subject') }} *<input type="text" wire:model.live.debounce.300ms="mSubject" /></label>
                    <label>{{ __('bikube.worker_docs.t_summary') }}<textarea rows="2" wire:model.live.debounce.300ms="mSummary"></textarea></label>
                    <label>{{ __('bikube.worker_docs.t_internal_note') }}<textarea rows="2" wire:model.live.debounce.300ms="modalText"></textarea></label>
                    <div class="wd-modal-foot">
                        <button type="button" class="wd-btn" wire:click="closeModal">{{ __('bikube.worker_board.m_cancel') }}</button>
                        <button type="button" class="wd-btn ok" wire:click="actTicket" wire:loading.attr="disabled">{{ __('bikube.worker_board.m_confirm') }}</button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <script>
    (function () {
        if (window.__wdFx) return; window.__wdFx = 1;
        var root = document.documentElement; /* survives Livewire morphs, matches .wb-lite .wd-* rules */
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { root.classList.add('wb-lite'); return; }
        setTimeout(function () {
            var f = 0, t0 = performance.now();
            (function probe() {
                f++;
                if (performance.now() - t0 < 1100) return requestAnimationFrame(probe);
                if (f / ((performance.now() - t0) / 1000) < 32) root.classList.add('wb-lite');
            })();
        }, 2200);
    })();
    </script>

    <script>
    (function () {
        if (window.__wdUx) return; window.__wdUx = 1;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        document.querySelectorAll('.wd-tile-n').forEach(function (el) {
            var target = parseInt(el.textContent.trim(), 10);
            if (!target || target < 1) return;
            var t0 = performance.now(), dur = 800;
            requestAnimationFrame(function step(t) {
                var k = Math.min((t - t0) / dur, 1);
                el.textContent = Math.round(target * (1 - Math.pow(1 - k, 3)));
                if (k < 1) requestAnimationFrame(step);
            });
        });
    })();
    </script>
</div>
</x-filament-panels::page>

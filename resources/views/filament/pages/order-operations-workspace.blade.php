<x-filament-panels::page>
@php
    $hex = fn (string $k) => match ($k) {
        'submitted', 'pending', 'manual_review_required', 'assigned' => '#fbbf24',
        'accepted', 'reserved', 'quote_prepared', 'quote_sent', 'in_progress' => '#38bdf8',
        'completed', 'paid', 'quote_accepted', 'approved' => '#34d399',
        'cancelled', 'failed', 'refunded', 'quote_declined', 'disputed', 'rejected' => '#f87171',
        default => '#94a3b8',
    };
    $chip = fn (?string $label, string $key) => $label
        ? '<span class="ows-chip" style="color:'.$hex($key).';background:'.$hex($key).'1f;border:1px solid '.$hex($key).'40">'.e($label).'</span>'
        : '<span class="ows-chip" style="color:#94a3b8;background:#94a3b81f;border:1px solid #94a3b840">—</span>';
    $fmt = fn ($v) => $v ? $v->translatedFormat('j M Y, H:i') : '—';
    $money = fn ($v, $c = 'NOK') => is_null($v) ? '—' : number_format((float) $v, 2).' '.$c;
    $tabs = [
        'overview' => ['Overview', 'heroicon-m-squares-2x2'],
        'intake' => ['Intake / Manual Quote', 'heroicon-m-clipboard-document-check'],
        'timeline' => ['Timeline', 'heroicon-m-clock'],
        'documents' => ['Documents & Evidence', 'heroicon-m-camera'],
        'financials' => ['Financials', 'heroicon-m-banknotes'],
        'dispatch' => ['Worker / Dispatch', 'heroicon-m-truck'],
        'tracking' => ['Route & Tracking', 'heroicon-m-map'],
        'audit' => ['Audit', 'heroicon-m-shield-check'],
        'notifications' => ['Notifications', 'heroicon-m-bell'],
        'communication' => ['Communication', 'heroicon-m-chat-bubble-left-right'],
    ];
@endphp

<style>
.fi-page-header,.fi-header,.fi-breadcrumbs{display:none!important}
.ows{--panel:rgba(255,255,255,.66);--line:rgba(2,6,23,.09);--t:#0f172a;--t2:#334155;--m:#64748b;display:flex;flex-direction:column;gap:1rem;position:relative;z-index:1}
.dark .ows{--panel:rgba(17,28,48,.82);--line:rgba(255,255,255,.08);--t:#f1f5f9;--t2:#cbd5e1;--m:#94a3b8}
.ows-glass{position:relative;overflow:hidden;border:1px solid var(--line);border-top-color:rgba(255,255,255,.22);border-radius:14px;background:var(--panel);box-shadow:0 10px 30px rgba(2,6,23,.18),inset 0 1px 0 rgba(255,255,255,.07)}
.ows-bar{display:flex;flex-wrap:wrap;gap:1rem;align-items:center;padding:1.1rem 1.25rem}
.ows-bar::before{content:'';position:absolute;left:18px;right:18px;top:0;height:1px;background:linear-gradient(90deg,transparent,rgba(132,255,42,.55),transparent);pointer-events:none}
.ows-ono{font-size:1.3rem;font-weight:800;color:var(--t);letter-spacing:-.01em;line-height:1.15}
.ows-osub{font-size:.76rem;color:var(--m);margin-top:.15rem}
.ows-live{display:inline-flex;align-items:center;gap:.4rem;margin-top:.3rem;font-size:.66rem;font-weight:700;color:var(--m)}
.ows-live-dot{width:7px;height:7px;border-radius:999px;background:#94a3b8}
.ows-live[data-state="connected"] .ows-live-dot{background:#34d399;box-shadow:0 0 6px rgba(52,211,153,.6)}
.ows-live[data-state="connected"]{color:#34d399}
.ows-live[data-state="connecting"] .ows-live-dot{background:#fbbf24;animation:owsPulse 1.2s infinite}
.ows-live[data-state="unavailable"] .ows-live-dot,.ows-live[data-state="lost"] .ows-live-dot{background:#f87171}
.ows-live[data-state="unavailable"],.ows-live[data-state="lost"]{color:#f87171}
@keyframes owsPulse{0%,100%{opacity:1}50%{opacity:.35}}
.ows-facts{display:flex;flex-wrap:wrap;gap:.9rem 1.6rem;margin-left:auto;align-items:center}
.ows-fact{display:flex;flex-direction:column;gap:.25rem}
.ows-fact-l{font-size:.6rem;text-transform:uppercase;letter-spacing:.06em;color:var(--m);font-weight:700}
.ows-chip{display:inline-block;padding:.16rem .6rem;border-radius:999px;font-size:.68rem;font-weight:700;white-space:nowrap}
.ows-na{display:inline-flex;align-items:center;gap:.4rem;padding:.28rem .7rem;border-radius:999px;font-size:.72rem;font-weight:700;color:#052e22;background:#84ff2a;border:1px solid #84ff2a}
.ows-na.info{color:#082f49;background:#7dd3fc;border-color:#7dd3fc}
.ows-na svg{width:.9rem;height:.9rem}
.ows-tabs{display:flex;flex-wrap:wrap;gap:.35rem;padding:.6rem .7rem}
.ows-tab{display:inline-flex;align-items:center;gap:.4rem;border:1px solid var(--line);border-radius:999px;padding:.38rem .85rem;font-size:.76rem;font-weight:600;color:var(--t2);cursor:pointer;background:transparent;transition:all .15s}
.ows-tab svg{width:.95rem;height:.95rem}
.ows-tab:hover{border-color:rgba(132,255,42,.4)}
.ows-tab.on{color:#052e22;background:#84ff2a;border-color:#84ff2a}
.ows-tab b{font-size:.64rem;padding:.05rem .4rem;border-radius:999px;background:rgba(15,23,42,.18)}
.ows-panel{padding:1.15rem 1.25rem;display:flex;flex-direction:column;gap:1rem;animation:owsFade .3s ease}
@keyframes owsFade{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
.ows-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem;align-items:start}
@media(max-width:900px){.ows-grid{grid-template-columns:1fr}}
.ows-sec{border:1px solid var(--line);border-radius:.85rem;padding:.9rem 1rem;display:flex;flex-direction:column;gap:.6rem;background:rgba(2,6,23,.06)}
.dark .ows-sec{background:rgba(2,6,23,.22)}
.ows-sec-t{font-size:.66rem;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--m);display:flex;align-items:center;gap:.4rem}
.ows-sec-t svg{width:.9rem;height:.9rem}
.ows-kv{display:flex;gap:.7rem;font-size:.78rem;line-height:1.4}
.ows-kv b{color:var(--m);font-weight:600;min-width:9rem;flex-shrink:0}
.ows-kv span{color:var(--t2);overflow-wrap:anywhere}
.ows-note{border-left:3px solid var(--h,#fbbf24);border-radius:.5rem;background:color-mix(in srgb,var(--h,#fbbf24) 10%,transparent);padding:.6rem .8rem;font-size:.76rem;color:var(--t2)}
.ows-ev{display:flex;gap:.75rem;font-size:.77rem;color:var(--t2);padding:.5rem 0;border-bottom:1px dashed var(--line)}
.ows-ev:last-child{border-bottom:none}
.ows-ev time{color:var(--m);white-space:nowrap;font-size:.68rem;min-width:6.5rem}
.ows-ev-dot{width:9px;height:9px;border-radius:999px;margin-top:.3rem;flex-shrink:0;background:#38bdf8;box-shadow:0 0 8px rgba(56,189,248,.5)}
.ows-empty{padding:2.25rem 1rem;text-align:center;color:var(--m);font-size:.82rem}
.ows-empty svg{width:2.1rem;height:2.1rem;opacity:.4;margin:0 auto .5rem;display:block}
.ows-break{display:flex;justify-content:space-between;gap:1rem;font-size:.8rem;padding:.4rem 0;border-bottom:1px dashed var(--line)}
.ows-break:last-child{border-bottom:none}
.ows-break b{color:var(--t2);font-weight:500}
.ows-break span{color:var(--t);font-weight:700;white-space:nowrap}
.ows-total{display:flex;justify-content:space-between;gap:1rem;font-size:.95rem;padding-top:.6rem;margin-top:.2rem;border-top:1px solid var(--line)}
.ows-total b{color:var(--t);font-weight:700}
.ows-total span{color:#84ff2a;font-weight:800}
.ows-btn{display:inline-flex;align-items:center;gap:.5rem;border:1px solid color-mix(in srgb,var(--h,#84ff2a) 45%,transparent);background:color-mix(in srgb,var(--h,#84ff2a) 12%,transparent);color:var(--h,#84ff2a);border-radius:.65rem;padding:.5rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;transition:all .15s}
.ows-btn:hover{background:color-mix(in srgb,var(--h,#84ff2a) 22%,transparent)}
.ows-btn.solid{background:var(--h,#84ff2a);color:#052e22;border-color:var(--h,#84ff2a)}
.ows-btn svg{width:.95rem;height:.95rem}
.ows-steps{display:flex;gap:0;overflow-x:auto;padding:.4rem 0}
.ows-step{flex:1;min-width:5rem;display:flex;flex-direction:column;align-items:center;gap:.35rem;position:relative}
.ows-step::before{content:'';position:absolute;top:.75rem;left:-50%;width:100%;height:2px;background:rgba(148,163,184,.25)}
.ows-step:first-child::before{display:none}
.ows-step.done::before{background:#34d399}
.ows-step-b{width:1.6rem;height:1.6rem;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(148,163,184,.2);color:var(--m);z-index:1;font-size:.7rem}
.ows-step-b svg{width:.85rem;height:.85rem}
.ows-step.done .ows-step-b{background:#34d399;color:#052e22}
.ows-step.current .ows-step-b{background:#38bdf8;color:#082f49}
.ows-step-l{font-size:.6rem;text-align:center;color:var(--m);max-width:6.5rem}
.ows-step.current .ows-step-l{color:var(--t);font-weight:700}
.ows-modal{position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;background:rgba(2,6,23,.62);backdrop-filter:blur(4px)}
.ows-modal-c{width:min(34rem,94vw);max-height:92vh;overflow-y:auto;padding:1.3rem;display:flex;flex-direction:column;gap:.75rem}
.ows-modal-t{font-size:1rem;font-weight:800;color:var(--t)}
.ows-modal-d{font-size:.74rem;color:var(--m)}
.ows-field{display:flex;flex-direction:column;gap:.25rem}
.ows-field label{font-size:.68rem;font-weight:700;color:var(--t2)}
.ows-field input,.ows-field textarea,.ows-field select{width:100%;border:1px solid var(--line);border-radius:.6rem;background:rgba(2,6,23,.06);color:var(--t);font-size:.8rem;padding:.5rem .65rem}
.dark .ows-field input,.dark .ows-field textarea,.dark .ows-field select{background:rgba(2,6,23,.3);color-scheme:dark}
.ows-field textarea{min-height:3.2rem;resize:vertical}
.ows-row2{display:grid;grid-template-columns:1fr 1fr;gap:.6rem}
.ows-modal-f{display:flex;gap:.5rem;justify-content:flex-end;margin-top:.3rem}
</style>

<div class="ows" wire:poll.15s="refreshOrder" data-order-id="{{ $order->id }}">

    {{-- ===== TOP OPERATIONAL BAR ===== --}}
    <div class="ows-glass ows-bar">
        <div>
            <div class="ows-ono">{{ $order->order_number }}</div>
            <div class="ows-osub">{{ $topbar['service'] }} · {{ $topbar['customer'] }}@if($topbar['customer_email']) · {{ $topbar['customer_email'] }}@endif</div>
            <div id="ows-live-indicator" class="ows-live" data-state="connecting">
                <span class="ows-live-dot"></span>
                <span class="ows-live-text">Connecting…</span>
            </div>
        </div>
        <div class="ows-facts">
            <div class="ows-fact">
                <span class="ows-fact-l">Operational</span>
                {!! $chip($topbar['operational'], $topbar['operational_key']) !!}
            </div>
            <div class="ows-fact">
                <span class="ows-fact-l">Payment</span>
                {!! $chip($topbar['payment'], $topbar['payment_key']) !!}
            </div>
            <div class="ows-fact">
                <span class="ows-fact-l">Quote</span>
                {!! $chip($topbar['quote'], $truth->quoteStatus() ?? 'none') !!}
            </div>
            <div class="ows-fact">
                <span class="ows-fact-l">Worker</span>
                @if($topbar['worker_name'])
                    <span class="ows-chip" style="color:#a78bfa;background:#a78bfa1f;border:1px solid #a78bfa40">{{ $topbar['worker_name'] }}</span>
                @else
                    {!! $chip('Unassigned', 'none') !!}
                @endif
            </div>
            <div class="ows-fact">
                <span class="ows-fact-l">Next allowed action</span>
                @if($topbar['payment_hold'])
                    <span class="ows-chip" style="color:#f87171;background:#f871711f;border:1px solid #f8717140">Payment hold — review</span>
                @elseif($can_prepare_quote)
                    <button type="button" class="ows-na" wire:click="openPrepare">@svg('heroicon-m-calculator'){{ $is_quote_revision ? 'Revise manual quote' : 'Prepare manual quote' }}</button>
                @elseif($topbar['worker_next_action'] && ($topbar['worker_next_action']['key'] ?? null))
                    <span class="ows-na info" title="Worker-side action (read-only here)">@svg('heroicon-m-arrow-right-circle'){{ $topbar['worker_next_action']['label'] }}</span>
                @else
                    <span class="ows-chip" style="color:#94a3b8;background:#94a3b81f;border:1px solid #94a3b840">No action available</span>
                @endif
            </div>
        </div>
    </div>

    {{-- ===== TABS ===== --}}
    <div class="ows-glass ows-tabs">
        @foreach($tabs as $key => [$label, $icon])
            <button type="button" class="ows-tab {{ $tab === $key ? 'on' : '' }}" wire:click="setTab('{{ $key }}')">
                @svg($icon){{ $label }}
                @if($key === 'timeline' && count($timeline))<b>{{ count($timeline) }}</b>@endif
                @if($key === 'documents' && (count($proofs) + count($billing)))<b>{{ count($proofs) + count($billing) }}</b>@endif
                @if($key === 'tracking' && count($tracking['pings']))<b>{{ count($tracking['pings']) }}</b>@endif
                @if($key === 'audit' && count($audit))<b>{{ count($audit) }}</b>@endif
                @if($key === 'notifications' && count($notifications))<b>{{ count($notifications) }}</b>@endif
            </button>
        @endforeach
    </div>

    <div class="ows-glass" wire:key="panel-{{ $tab }}">

        {{-- ===== OVERVIEW ===== --}}
        @if($tab === 'overview')
            <div class="ows-panel">
                <div class="ows-grid">
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-identification')Order summary</div>
                        <div class="ows-kv"><b>Order number</b><span>{{ $order->order_number }}</span></div>
                        <div class="ows-kv"><b>Service</b><span>{{ $topbar['service'] }}</span></div>
                        <div class="ows-kv"><b>Scenario key</b><span>{{ $order->service_scenario_key }}</span></div>
                        <div class="ows-kv"><b>Source</b><span>{{ $order->source ?? '—' }}</span></div>
                        <div class="ows-kv"><b>Customer</b><span>{{ $topbar['customer'] }}</span></div>
                        @if($topbar['customer_phone'])<div class="ows-kv"><b>Phone</b><span>{{ $topbar['customer_phone'] }}</span></div>@endif
                        <div class="ows-kv"><b>Submitted</b><span>{{ $fmt($order->submitted_at) }}</span></div>
                        <div class="ows-kv"><b>Scheduled</b><span>{{ $fmt($order->scheduled_at) }}</span></div>
                    </div>
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-signal')Lifecycle truth</div>
                        <div class="ows-kv"><b>Operational status</b><span>{!! $chip($topbar['operational'], $topbar['operational_key']) !!}</span></div>
                        <div class="ows-kv"><b>Payment status</b><span>{!! $chip($topbar['payment'], $topbar['payment_key']) !!}</span></div>
                        <div class="ows-kv"><b>Quote status</b><span>{!! $chip($topbar['quote'], $truth->quoteStatus() ?? 'none') !!}</span></div>
                        <div class="ows-kv"><b>Assignment</b><span>{!! $chip($topbar['assignment'], $truth->assignmentStatus() ?? 'none') !!}</span></div>
                        <div class="ows-kv"><b>Proof status</b><span>{!! $chip($topbar['proof'], $topbar['proof_key']) !!}</span></div>
                        <div class="ows-kv"><b>Worker next action</b><span>{{ $topbar['worker_next_action']['label'] ?? '—' }}</span></div>
                    </div>
                </div>

                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-exclamation-triangle')Attention &amp; risk (OrderHealthService)</div>
                    @forelse($attention as $a)
                        @php $sev = $a['severity'] ?? 'info'; $sc = in_array($sev,['danger','high','critical'])?'#f87171':(in_array($sev,['warning','medium'])?'#fbbf24':'#38bdf8'); @endphp
                        <div class="ows-note" style="--h:{{ $sc }}">
                            <b>{{ $a['label'] ?? ucfirst($sev) }}</b> — {{ $a['reason'] ?? '' }}
                            @if(!empty($a['action']))<div style="color:var(--m);font-size:.7rem;margin-top:.2rem">{{ $a['action'] }}</div>@endif
                        </div>
                    @empty
                        <div style="font-size:.78rem;color:var(--m)">No attention flags. Order is healthy.</div>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- ===== INTAKE / MANUAL QUOTE ===== --}}
        @if($tab === 'intake')
            <div class="ows-panel">
                @if($presenter['is_manual_quote'] ?? false)
                    <div class="ows-grid">
                        <div class="ows-sec">
                            <div class="ows-sec-t">@svg('heroicon-m-clipboard-document-check'){{ $presenter['title'] ?? 'Manual quote' }}</div>
                            <div class="ows-kv"><b>Quote type</b><span>{{ \Illuminate\Support\Str::of($presenter['quote_type'] ?? '')->replace('_',' ')->title() }}</span></div>
                            <div class="ows-kv"><b>Customer need</b><span>{{ $presenter['customer_need_summary'] ?? '—' }}</span></div>
                            <div class="ows-kv"><b>Pickup / from</b><span>{{ $presenter['pickup_address'] ?? '—' }}</span></div>
                            <div class="ows-kv"><b>Drop-off / to</b><span>{{ $presenter['dropoff_address'] ?? '—' }}</span></div>
                            <div class="ows-kv"><b>Recommended</b><span>{{ $presenter['recommended_next_action'] ?? '—' }}</span></div>
                        </div>
                        <div class="ows-sec">
                            <div class="ows-sec-t">@svg('heroicon-m-list-bullet')Service details</div>
                            @forelse($presenter['service_details'] ?? [] as $l)
                                <div class="ows-kv"><b>{{ $l['label'] }}</b><span>{{ $l['value'] }}</span></div>
                            @empty
                                <div style="font-size:.78rem;color:var(--m)">Not provided.</div>
                            @endforelse
                        </div>
                        <div class="ows-sec">
                            <div class="ows-sec-t">@svg('heroicon-m-calculator')Pricing inputs</div>
                            @forelse($presenter['pricing_inputs'] ?? [] as $l)
                                <div class="ows-kv"><b>{{ $l['label'] }}</b><span>{{ $l['value'] }}</span></div>
                            @empty
                                <div style="font-size:.78rem;color:var(--m)">Not provided.</div>
                            @endforelse
                        </div>
                        <div class="ows-sec">
                            <div class="ows-sec-t">@svg('heroicon-m-shield-exclamation')Required checks / risk flags</div>
                            @foreach($presenter['risk_flags'] ?? [] as $l)
                                <div class="ows-kv"><b>{{ $l['label'] }}</b><span>{{ $l['value'] }}</span></div>
                            @endforeach
                            @foreach($presenter['blocked_confirmations'] ?? [] as $l)
                                <div class="ows-kv"><b>{{ $l['label'] }}</b><span>{{ $l['value'] }}</span></div>
                            @endforeach
                        </div>
                    </div>

                    @if(!empty($presenter['prepared_quote_summary']))
                        <div class="ows-sec">
                            <div class="ows-sec-t">@svg('heroicon-m-document-check')Prepared quote summary</div>
                            @foreach($presenter['prepared_quote_summary'] as $l)
                                <div class="ows-kv"><b>{{ $l['label'] }}</b><span>{{ $l['value'] }}</span></div>
                            @endforeach
                            <div style="font-size:.68rem;color:var(--m)">Prepared quote is not customer-accepted yet. Payment is still not reserved.</div>
                        </div>
                    @endif

                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-banknotes')Payment truth</div>
                        @foreach($presenter['payment_truth'] ?? [] as $l)
                            <div class="ows-kv"><b>{{ $l['label'] }}</b><span>{{ $l['value'] }}</span></div>
                        @endforeach
                        <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:.4rem">
                            @if($can_prepare_quote)
                                <button type="button" class="ows-btn solid" wire:click="openPrepare">@svg('heroicon-m-calculator'){{ $is_quote_revision ? 'Revise manual quote' : 'Prepare manual quote' }}</button>
                            @else
                                <span style="font-size:.72rem;color:var(--m);align-self:center">Quote preparation is not available in the current state.</span>
                            @endif
                            <button type="button" class="ows-btn" wire:click="openRequestInfo">@svg('heroicon-m-question-mark-circle')Request customer information</button>
                            @if($can_resend_quote)
                                <button type="button" class="ows-btn" wire:click="resendQuote" wire:loading.attr="disabled" wire:confirm="Resend the current quote notification to the customer? This does not change the price.">@svg('heroicon-m-paper-airplane')Resend quote notification</button>
                            @endif
                        </div>
                        @if($waiting_for_customer_info)
                            <div class="ows-note" style="--h:#38bdf8;margin-top:.5rem">
                                <b>Waiting for customer information</b> — requested {{ $waiting_for_customer_info->diffForHumans() }}
                            </div>
                        @endif
                    </div>
                @else
                    <div class="ows-empty">@svg('heroicon-o-clipboard-document')This order is not a manual-quote intake. Standard scenario intake was captured at checkout.</div>
                    @php $intake = $order->metadata['intake'] ?? []; @endphp
                    @if(!empty($intake))
                        <div class="ows-sec">
                            <div class="ows-sec-t">@svg('heroicon-m-list-bullet')Captured intake</div>
                            @foreach($intake as $k => $v)
                                @continue(is_array($v))
                                <div class="ows-kv"><b>{{ \Illuminate\Support\Str::of((string) $k)->replace('_',' ')->title() }}</b><span>{{ is_bool($v) ? ($v ? 'Yes' : 'No') : $v }}</span></div>
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>
        @endif

        {{-- ===== TIMELINE ===== --}}
        @if($tab === 'timeline')
            <div class="ows-panel">
                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-clock')Order lifecycle timeline ({{ count($timeline) }})</div>
                    @forelse($timeline as $ev)
                        <div class="ows-ev">
                            <span class="ows-ev-dot"></span>
                            <time>{{ $fmt($ev['at']) }}</time>
                            <span style="min-width:0">
                                <b style="color:var(--t)">{{ $ev['type'] }}</b>
                                @if($ev['from'] || $ev['to'])<span style="color:var(--m)"> · {{ $ev['from'] ?: '∅' }} → {{ $ev['to'] ?: '∅' }}</span>@endif
                                @if($ev['actor'])<span style="color:var(--m)"> · by {{ $ev['actor'] }}</span>@endif
                                @if($ev['note'])<div style="color:var(--m);font-size:.7rem">{{ $ev['note'] }}</div>@endif
                            </span>
                        </div>
                    @empty
                        <div class="ows-empty">@svg('heroicon-o-clock')No lifecycle events recorded yet.</div>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- ===== DOCUMENTS ===== --}}
        @if($tab === 'documents')
            <div class="ows-panel">
                @if(count($outstanding_proof_types))
                    <div class="ows-sec" style="border-color:#f59e0b">
                        <div class="ows-sec-t">@svg('heroicon-m-exclamation-triangle')Outstanding required evidence</div>
                        <div style="font-size:.78rem;color:var(--t2)">{{ implode(', ', $outstanding_proof_types) }} — required for this service type, not yet submitted or approved.</div>
                    </div>
                @else
                    <div class="ows-sec" style="border-color:#34d399">
                        <div class="ows-sec-t">@svg('heroicon-m-check-circle')Required evidence complete</div>
                        <div style="font-size:.78rem;color:var(--t2)">All photo evidence required for this service type has been submitted and approved. This does not affect the separate customer-facing completion proof below.</div>
                    </div>
                @endif
                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-camera')Completion proofs</div>
                    @forelse($proofs as $p)
                        <div style="border:1px solid var(--line);border-radius:.6rem;padding:.6rem .75rem;display:flex;flex-direction:column;gap:.35rem;margin-bottom:.5rem">
                            <div style="display:flex;gap:.6rem;align-items:center">
                                {!! $chip($p['status'], $p['status_key']) !!}
                                @if($p['type'])<span style="font-size:.72rem;color:var(--m)">{{ $p['type'] }}</span>@endif
                                <span style="margin-left:auto;font-size:.68rem;color:var(--m)">{{ $fmt($p['submitted_at']) }}</span>
                            </div>
                            @if($p['worker'])<div class="ows-kv"><b>Submitter</b><span>{{ $p['worker'] }}</span></div>@endif
                            @if($p['worker_note'])<div class="ows-kv"><b>Worker note</b><span>{{ $p['worker_note'] }}</span></div>@endif
                            @if($p['customer_note'])<div class="ows-kv"><b>Customer note</b><span>{{ $p['customer_note'] }}</span></div>@endif
                            @if($p['admin_note'])<div class="ows-kv"><b>Admin note</b><span>{{ $p['admin_note'] }}</span></div>@endif
                            @if($p['revision_reason'])<div class="ows-kv"><b>Revision requested</b><span>{{ $p['revision_reason'] }}</span></div>@endif
                            @if(count($p['media']))
                                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                                    @foreach($p['media'] as $m)
                                        @if($m['is_image'])
                                            <a href="{{ $m['preview_url'] }}" target="_blank" rel="noopener"><img src="{{ $m['preview_url'] }}" alt="{{ $m['file_name'] }}" style="width:84px;height:84px;object-fit:cover;border-radius:.4rem;border:1px solid var(--line)"></a>
                                        @else
                                            <a href="{{ $m['download_url'] }}" class="ows-btn">@svg('heroicon-m-paper-clip'){{ $m['file_name'] }}</a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                            @if($p['is_supplementary_evidence'] && $can_review_evidence && in_array($p['status_key'], ['submitted', 'revision_requested'], true))
                                <div style="display:flex;gap:.4rem;align-items:flex-start;flex-wrap:wrap;margin-top:.3rem">
                                    <textarea wire:model="evidenceReviewNote" rows="1" placeholder="Note (required for reject/revision)" style="flex:1;min-width:180px"></textarea>
                                    <button type="button" wire:click="approveEvidence({{ $p['id'] }})" class="ows-btn">@svg('heroicon-m-check')Approve</button>
                                    <button type="button" wire:click="requestEvidenceRevision({{ $p['id'] }})" class="ows-btn">@svg('heroicon-m-arrow-path')Request revision</button>
                                    <button type="button" wire:click="rejectEvidence({{ $p['id'] }})" wire:confirm="Reject this evidence?" class="ows-btn">@svg('heroicon-m-x-mark')Reject</button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div style="font-size:.78rem;color:var(--m)">No completion proof submitted yet.</div>
                    @endforelse
                </div>
                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-document-text')Billing documents</div>
                    @forelse($billing as $b)
                        <div style="border:1px solid var(--line);border-radius:.6rem;padding:.5rem .75rem;margin-bottom:.4rem">
                            <div class="ows-kv"><b>{{ $b['number'] ?? '—' }}</b><span>{{ $b['type'] }} · {!! $chip($b['status'], $b['status_key']) !!} · {{ $money($b['total'], $b['currency'] ?? 'NOK') }}</span></div>
                            @if($b['file'])
                                <a href="{{ $b['file']['preview_url'] }}" class="ows-btn" target="_blank" rel="noopener">@svg('heroicon-m-eye'){{ $b['file']['file_name'] }}</a>
                                <a href="{{ $b['file']['download_url'] }}" class="ows-btn">@svg('heroicon-m-arrow-down-tray')Download</a>
                                @if($can_review_evidence)
                                    <div style="display:flex;gap:.4rem;align-items:center;margin-top:.3rem;flex-wrap:wrap">
                                        <input type="file" wire:model="billingDocumentFile" accept="application/pdf">
                                        <input type="text" wire:model="billingReplaceReason" placeholder="Reason for replacing this file" style="flex:1;min-width:160px">
                                        <button type="button" wire:click="replaceBillingDocumentFile({{ $b['id'] }})" wire:confirm="Replace {{ $b['file']['file_name'] }}? The original file cannot be recovered." class="ows-btn">@svg('heroicon-m-arrow-path')Replace file</button>
                                    </div>
                                    @error('billingReplaceReason') <span style="color:var(--danger,#dc2626);font-size:.7rem">{{ $message }}</span> @enderror
                                @endif
                            @elseif($can_review_evidence)
                                <div style="display:flex;gap:.4rem;align-items:center;margin-top:.3rem">
                                    <input type="file" wire:model="billingDocumentFile" accept="application/pdf">
                                    <button type="button" wire:click="attachBillingDocumentFile({{ $b['id'] }})" class="ows-btn">@svg('heroicon-m-paper-clip')Attach PDF</button>
                                </div>
                                @error('billingDocumentFile') <span style="color:var(--danger,#dc2626);font-size:.7rem">{{ $message }}</span> @enderror
                            @endif
                        </div>
                    @empty
                        <div style="font-size:.78rem;color:var(--m)">No billing documents exist for this order yet.</div>
                    @endforelse
                    <div style="font-size:.68rem;color:var(--m)">Attaching a file here does not issue or generate an invoice/receipt — issuing remains blocked pending owner/accounting approval.</div>
                </div>
            </div>
        @endif

        {{-- ===== FINANCIALS ===== --}}
        @if($tab === 'financials')
            <div class="ows-panel">
                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-shield-exclamation')Financial operations readiness</div>
                    <div style="font-size:.68rem;color:var(--m);margin-bottom:.4rem">Decision support only — real blocker computations from the existing finance services. No capture, refund, invoice-issuing, or payout action is available here; those remain blocked pending owner/accounting approval.</div>
                    <div class="ows-grid">
                        <div>
                            <div style="font-size:.75rem;font-weight:600;color:var(--t)">Payment capture &amp; payout</div>
                            <div style="font-size:.72rem;color:var(--t2);margin-bottom:.2rem">{{ $financials['payment_readiness']['safe_payment_copy'] }}</div>
                            @forelse($financials['payment_readiness']['capture_blockers'] as $b)
                                <div style="font-size:.7rem;color:#f59e0b">• {{ $b }}</div>
                            @empty
                                <div style="font-size:.72rem;color:#34d399">Ready — no blockers.</div>
                            @endforelse
                        </div>
                        <div>
                            <div style="font-size:.75rem;font-weight:600;color:var(--t)">Invoice capture readiness</div>
                            @forelse($financials['capture_readiness'] as $b)
                                <div style="font-size:.7rem;color:#f59e0b">• {{ $b }}</div>
                            @empty
                                <div style="font-size:.72rem;color:#34d399">Ready — no blockers.</div>
                            @endforelse
                        </div>
                        <div>
                            <div style="font-size:.75rem;font-weight:600;color:var(--t)">Worker settlement</div>
                            @if($financials['settlement_readiness']['ready'])
                                <div style="font-size:.72rem;color:#34d399">Ready — no blockers.</div>
                            @else
                                @foreach($financials['settlement_readiness']['blockers'] as $b)
                                    <div style="font-size:.7rem;color:#f59e0b">• {{ $b }}</div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
                <div class="ows-grid">
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-banknotes')Latest quote breakdown</div>
                        @if($financials['latest_quote'])
                            @php $q = $financials['latest_quote']; @endphp
                            <div class="ows-kv"><b>Quote number</b><span>{{ $q['number'] ?? '—' }}</span></div>
                            <div class="ows-kv"><b>Status</b><span>{!! $chip($q['status'], $q['status_key']) !!}</span></div>
                            @forelse($q['breakdown'] as $line)
                                <div class="ows-break"><b>{{ $line['label'] ?? ($line['code'] ?? 'Line') }}</b><span>{{ $money($line['amount'] ?? 0, $q['currency'] ?? 'NOK') }}</span></div>
                            @empty
                                @if(!is_null($q['subtotal']))<div class="ows-break"><b>Subtotal</b><span>{{ $money($q['subtotal'], $q['currency']) }}</span></div>@endif
                                @if((float)$q['fees_total'] > 0)<div class="ows-break"><b>Fees</b><span>{{ $money($q['fees_total'], $q['currency']) }}</span></div>@endif
                                @if((float)$q['tax_total'] > 0)<div class="ows-break"><b>Tax</b><span>{{ $money($q['tax_total'], $q['currency']) }}</span></div>@endif
                            @endforelse
                            @if((float)($q['discounts_total'] ?? 0) > 0)<div class="ows-break"><b>Discounts</b><span>−{{ $money($q['discounts_total'], $q['currency']) }}</span></div>@endif
                            <div class="ows-total"><b>Total</b><span>{{ $money($q['total'], $q['currency'] ?? 'NOK') }}</span></div>
                            @if($q['expires_at'])<div style="font-size:.68rem;color:var(--m)">Expires {{ $fmt($q['expires_at']) }}</div>@endif
                        @else
                            <div style="font-size:.78rem;color:var(--m)">No price quote generated for this order.</div>
                        @endif
                    </div>
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-chart-bar')Order totals</div>
                        <div class="ows-kv"><b>Estimated total</b><span>{{ $money($financials['estimated_total'], $financials['currency']) }}</span></div>
                        <div class="ows-kv"><b>Final total</b><span>{{ $money($financials['final_total'], $financials['currency']) }}</span></div>
                        <div class="ows-sec-t" style="margin-top:.5rem">Quote history</div>
                        @forelse($financials['history'] as $h)
                            <div class="ows-kv"><b>{{ $h['number'] ?? '—' }}</b><span>{{ $h['status'] }} · {{ $money($h['total'], $h['currency'] ?? 'NOK') }} · {{ $fmt($h['at']) }}</span></div>
                        @empty
                            <div style="font-size:.78rem;color:var(--m)">No quote history.</div>
                        @endforelse
                    </div>
                </div>
                @if(count($financials['versions']))
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-clock')Revision history ({{ count($financials['versions']) }} prior version{{ count($financials['versions']) === 1 ? '' : 's' }})</div>
                        <div style="font-size:.68rem;color:var(--m);margin-bottom:.3rem">Each entry is the quote's real state immediately before that revision overwrote it — not reconstructed or estimated.</div>
                        @foreach($financials['versions'] as $v)
                            <div class="ows-break">
                                <b>Version {{ $v['version_number'] }}: {{ $money($v['total'], $v['currency']) }}</b>
                                <span style="color:{{ $v['difference'] > 0 ? '#f87171' : ($v['difference'] < 0 ? '#34d399' : 'var(--t)') }}">
                                    {{ $v['difference'] > 0 ? '+' : '' }}{{ $money($v['difference'], $v['currency']) }} since
                                </span>
                            </div>
                            <div style="font-size:.68rem;color:var(--m);margin-bottom:.4rem">
                                {{ $v['created_by'] ?? 'Unknown admin' }} · {{ $fmt($v['created_at']) }}
                                @if($v['change_reason'])· {{ $v['change_reason'] }}@endif
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="ows-grid">
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-credit-card')Payment records</div>
                        @forelse($financials['payments'] as $p)
                            <div class="ows-kv"><b>{{ $money($p['amount'], $p['currency'] ?? 'NOK') }}</b><span>{!! $chip($p['status'], $p['status_key']) !!} @if($p['provider']) · {{ $p['provider'] }}@endif · {{ $fmt($p['captured_at'] ?? $p['at']) }}</span></div>
                        @empty
                            <div style="font-size:.78rem;color:var(--m)">No payment records exist for this order.</div>
                        @endforelse
                    </div>
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-scale')Worker settlement &amp; platform margin</div>
                        @forelse($financials['settlements'] as $s)
                            <div class="ows-kv"><b>{{ $s['entry_number'] ?? '—' }}</b><span>{!! $chip($s['status'], $s['status_key']) !!}</span></div>
                            <div class="ows-break"><b>Gross</b><span>{{ $money($s['gross_amount'], $s['currency'] ?? 'NOK') }}</span></div>
                            <div class="ows-break"><b>Worker payout</b><span>{{ $money($s['worker_amount'], $s['currency'] ?? 'NOK') }}</span></div>
                            <div class="ows-break"><b>Platform fee (margin)</b><span>{{ $money($s['platform_fee_amount'], $s['currency'] ?? 'NOK') }}</span></div>
                            @if((float)($s['tax_amount'] ?? 0) > 0)<div class="ows-break"><b>Tax</b><span>{{ $money($s['tax_amount'], $s['currency'] ?? 'NOK') }}</span></div>@endif
                            @if($s['blocker_reason'])<div class="ows-note" style="--h:#fbbf24">{{ $s['blocker_reason'] }}</div>@endif
                            @if($s['paid_at'])<div style="font-size:.68rem;color:var(--m)">Paid out {{ $fmt($s['paid_at']) }}</div>@endif
                        @empty
                            <div style="font-size:.78rem;color:var(--m)">No settlement entry exists for this order yet — margin is not computed until one is created.</div>
                        @endforelse
                    </div>
                </div>
                <div style="font-size:.68rem;color:var(--m)">Payment and settlement rows above are the real PaymentRecord/WorkerSettlementEntry data for this order — not derived or estimated.</div>
            </div>
        @endif

        {{-- ===== WORKER / DISPATCH ===== --}}
        @if($tab === 'dispatch')
            <div class="ows-panel">
                @if($dispatch['stepper'])
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-map')Grocery lifecycle</div>
                        <div class="ows-steps">
                            @foreach($dispatch['stepper'] as $i => $st)
                                <div class="ows-step {{ $st['complete'] ? 'done' : ($st['current'] ? 'current' : '') }}">
                                    <span class="ows-step-b">@if($st['complete'])@svg('heroicon-m-check')@else{{ $i + 1 }}@endif</span>
                                    <span class="ows-step-l">{{ $st['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="ows-grid">
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-user')Assigned worker</div>
                        @if($dispatch['assignment'])
                            @php $as = $dispatch['assignment']; @endphp
                            <div class="ows-kv"><b>Worker</b><span>{{ $as['worker'] ?? '—' }}</span></div>
                            @if($as['worker_phone'])<div class="ows-kv"><b>Phone</b><span>{{ $as['worker_phone'] }}</span></div>@endif
                            <div class="ows-kv"><b>Assignment status</b><span>{!! $chip($as['status'], $as['status_key']) !!}</span></div>
                            @if($as['type'])<div class="ows-kv"><b>Type</b><span>{{ $as['type'] }}</span></div>@endif
                            <div class="ows-kv"><b>Assigned at</b><span>{{ $fmt($as['assigned_at']) }}</span></div>
                            <div class="ows-kv"><b>Accepted at</b><span>{{ $fmt($as['accepted_at']) }}</span></div>
                            @if($as['notes'])<div class="ows-kv"><b>Notes</b><span>{{ $as['notes'] }}</span></div>@endif
                        @else
                            <div style="font-size:.78rem;color:var(--m)">Not assigned to any worker.</div>
                        @endif
                        <div class="ows-kv"><b>Real location pings</b><span>{{ $dispatch['ping_count'] }}</span></div>
                    </div>
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-bolt')Dispatch events</div>
                        @forelse($dispatch['events'] as $ev)
                            <div class="ows-ev">
                                <span class="ows-ev-dot"></span>
                                <time>{{ $fmt($ev['at']) }}</time>
                                <span style="min-width:0"><b style="color:var(--t)">{{ $ev['type'] }}</b>@if($ev['note'])<div style="color:var(--m);font-size:.7rem">{{ $ev['note'] }}</div>@endif</span>
                            </div>
                        @empty
                            <div style="font-size:.78rem;color:var(--m)">No dispatch events recorded.</div>
                        @endforelse
                        @if($dispatch['can_manage_dispatch'])
                            <div class="ows-field" style="margin-top:.6rem">
                                <textarea wire:model="dispatchNote" rows="2" placeholder="Add a dispatch note..."></textarea>
                                @error('dispatchNote') <span style="color:var(--danger,#dc2626);font-size:.7rem">{{ $message }}</span> @enderror
                                <button type="button" wire:click="addDispatchNote" class="ows-btn" style="margin-top:.4rem">@svg('heroicon-m-pencil-square')Add note</button>
                            </div>
                            <div style="font-size:.68rem;color:var(--m);margin-top:.3rem">A note is an annotation only — it does not assign, reassign, or change dispatch state. That stays in Dispatch Center.</div>
                        @endif
                    </div>
                </div>
                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-pencil-square')Internal notes</div>
                    <div style="font-size:.78rem;color:var(--t2);white-space:pre-wrap">{{ $internal_notes ?: '—' }}</div>
                    <div style="font-size:.68rem;color:var(--m)">Edited on the standard order edit form — shown here read-only so there is only one place that writes this field.</div>
                </div>
                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-arrow-top-right-on-square')Related operational views</div>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                        <a href="{{ \App\Filament\Pages\DispatchCenter::getUrl() }}" class="ows-btn">@svg('heroicon-m-truck')Dispatch Center</a>
                        <a href="{{ \App\Filament\Pages\LiveOperationsMap::getUrl() }}" class="ows-btn">@svg('heroicon-m-map')Live Operations Map</a>
                        <a href="{{ \App\Filament\Pages\OrdersHub::getUrl() }}" class="ows-btn">@svg('heroicon-m-squares-2x2')Orders Hub</a>
                    </div>
                    <div style="font-size:.68rem;color:var(--m)">Assignment/reassignment actions live in Dispatch Center — this Workspace is read-only for dispatch to avoid a second place that can mutate assignments.</div>
                </div>
            </div>
        @endif

        {{-- ===== ROUTE & TRACKING ===== --}}
        @if($tab === 'tracking')
            @php
                $connMeta = [
                    'fresh' => ['GPS is fresh.', '#34d399', false],
                    'stale' => ['Worker GPS is stale — last position is older than expected.', '#fbbf24', true],
                    'lost' => ['Worker connection lost.', '#f87171', true],
                    'no_gps' => ['Worker is assigned but no GPS ping has been received yet.', '#fbbf24', false],
                    'no_worker' => ['No worker assigned to this order yet.', '#94a3b8', false],
                ][$tracking['connection_state']];
                [$connLabel, $connColor, $connUrgent] = $connMeta;
            @endphp
            <div class="ows-panel">
                @if($connUrgent)
                    <div class="ows-note" style="--h:{{ $connColor }}">
                        <b>Requires attention</b> — {{ $connLabel }}
                        @if($tracking['latest_ping'])<div style="color:var(--m);font-size:.72rem;margin-top:.15rem">Last real ping {{ $fmt($tracking['latest_ping']->captured_at) }}. The order may be delayed.</div>@endif
                        <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.5rem">
                            @if($dispatch['assignment']['worker_phone'] ?? null)<a class="ows-btn" href="tel:{{ $dispatch['assignment']['worker_phone'] }}">@svg('heroicon-m-phone')Call worker</a>@endif
                            <a class="ows-btn" href="{{ route('filament.admin.pages.dispatch-center') }}">@svg('heroicon-m-truck')Open Dispatch</a>
                        </div>
                    </div>
                @endif
                <div class="ows-grid">
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-map-pin')Pickup</div>
                        <div class="ows-kv"><b>Address (intake)</b><span>{{ $tracking['pickup_address'] ?? '—' }}</span></div>
                        @if($tracking['pickup'])
                            <div class="ows-kv"><b>Coordinates</b><span>{{ number_format($tracking['pickup']['lat'],5) }}, {{ number_format($tracking['pickup']['lng'],5) }}</span></div>
                            <div class="ows-kv"><b>Confirmed</b><span>{{ $tracking['pickup']['source'] === 'admin' ? 'By admin' : $this->labelize($tracking['pickup']['source']) }} · {{ $fmt(\Illuminate\Support\Carbon::parse($tracking['pickup']['verified_at'])) }}</span></div>
                        @else
                            <div class="ows-chip" style="color:#fbbf24;background:#fbbf241f;border:1px solid #fbbf2440">Coordinates not confirmed</div>
                            <div style="font-size:.68rem;color:var(--m)">No geocoding provider is configured. Click the map below to confirm the real pickup point.</div>
                            <button type="button" class="ows-btn" id="ows-set-pickup-btn">@svg('heroicon-m-map-pin')Set pickup on map</button>
                        @endif
                    </div>
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-flag')Drop-off</div>
                        <div class="ows-kv"><b>Address</b><span>{{ $tracking['dropoff_address'] ?? '—' }}</span></div>
                        @if($tracking['dropoff'])
                            <div class="ows-kv"><b>Coordinates</b><span>{{ number_format($tracking['dropoff']['lat'],5) }}, {{ number_format($tracking['dropoff']['lng'],5) }}</span></div>
                            @if($tracking['dropoff']['accuracy'])<div class="ows-kv"><b>Accuracy</b><span>{{ number_format((float)$tracking['dropoff']['accuracy']) }} m</span></div>@endif
                            <div style="font-size:.68rem;color:var(--m)">Captured from the customer's device at checkout.</div>
                        @else
                            <div class="ows-chip" style="color:#94a3b8;background:#94a3b81f;border:1px solid #94a3b840">Coordinates missing</div>
                        @endif
                    </div>
                </div>
                <div class="ows-grid">
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-signal')Live position</div>
                        <div class="ows-kv"><b>Connection</b><span class="ows-chip" style="color:{{ $connColor }};background:{{ $connColor }}1f;border:1px solid {{ $connColor }}40">{{ $this->labelize($tracking['connection_state']) }}</span></div>
                        @if($tracking['latest_ping'])
                            <div class="ows-kv"><b>Captured</b><span>{{ $fmt($tracking['latest_ping']->captured_at) }}</span></div>
                            <div class="ows-kv"><b>Accuracy</b><span>{{ $tracking['latest_ping']->accuracy_meters ? number_format((float)$tracking['latest_ping']->accuracy_meters).' m' : '—' }}</span></div>
                            @if($tracking['latest_ping']->heading !== null)<div class="ows-kv"><b>Heading</b><span>{{ number_format((float)$tracking['latest_ping']->heading) }}°</span></div>@endif
                            @if($tracking['latest_ping']->speed_mps !== null)<div class="ows-kv"><b>Speed</b><span>{{ number_format((float)$tracking['latest_ping']->speed_mps * 3.6,1) }} km/h</span></div>@endif
                        @else
                            <div style="font-size:.78rem;color:var(--m)">No GPS ping recorded for this order yet.</div>
                        @endif
                    </div>
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-map')Route</div>
                        @if($tracking['pickup'] && $tracking['dropoff'])
                            <div style="font-size:.78rem;color:var(--t2)">Straight reference line shown between confirmed pickup and drop-off points.</div>
                        @endif
                        <div style="font-size:.68rem;color:var(--m)">No route/ETA provider is configured — a real routed path is not available. Only real confirmed points and GPS history are plotted, never a fabricated route.</div>
                    </div>
                </div>
                @if(count($tracking['pings']) || $tracking['pickup'] || $tracking['dropoff'])
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-map')Map ({{ count($tracking['pings']) }} worker pings)</div>
                        <div id="ows-tracking-map" wire:ignore style="height:380px;border-radius:.6rem;overflow:hidden"></div>
                        <p id="ows-tracking-map-status" style="font-size:.68rem;color:var(--m)"></p>
                    </div>
                @else
                    <div class="ows-empty">@svg('heroicon-o-map')No GPS pings and no confirmed pickup/drop-off coordinates for this order.</div>
                @endif
            </div>
        @endif

        {{-- ===== AUDIT ===== --}}
        @if($tab === 'audit')
            <div class="ows-panel">
                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-shield-check')Raw model change audit ({{ count($audit) }})</div>
                    <div style="font-size:.68rem;color:var(--m);margin-bottom:.3rem">Distinct from the Timeline tab: Timeline is domain lifecycle events, this is the raw Spatie Activitylog record of attribute changes on this order.</div>
                    @forelse($audit as $a)
                        <div class="ows-ev">
                            <span class="ows-ev-dot"></span>
                            <time>{{ $fmt($a['at']) }}</time>
                            <span style="min-width:0">
                                <b style="color:var(--t)">{{ $a['event'] }}</b>
                                <span style="color:var(--m)"> · by {{ $a['actor'] }}</span>
                                @if(count($a['field_changes']))
                                    <div style="font-size:.68rem;overflow-wrap:anywhere">
                                        @foreach($a['field_changes'] as $fc)
                                            <div><b style="color:var(--m)">{{ $fc['field'] }}:</b> {{ $fc['old'] === null ? '—' : $fc['old'] }} → {{ $fc['new'] === null ? '—' : $fc['new'] }}</div>
                                        @endforeach
                                    </div>
                                @endif
                            </span>
                        </div>
                    @empty
                        <div class="ows-empty">@svg('heroicon-o-shield-check')No audited attribute changes recorded for this order.</div>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- ===== NOTIFICATIONS ===== --}}
        @if($tab === 'notifications')
            <div class="ows-panel">
                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-bell')Customer notifications sent ({{ count($notifications) }})</div>
                    <div style="font-size:.68rem;color:var(--m);margin-bottom:.3rem">Real database-channel notifications already sent to this order's customer — not a separate notification system.</div>
                    @forelse($notifications as $n)
                        <div class="ows-ev">
                            <span class="ows-ev-dot"></span>
                            <time>{{ $fmt($n['created_at']) }}</time>
                            <span style="min-width:0">
                                <b style="color:var(--t)">{{ $n['title'] }}</b>
                                <span style="color:var(--m)">{{ $n['read_at'] ? ' · read '.$fmt($n['read_at']) : ' · unread' }}</span>
                            </span>
                        </div>
                    @empty
                        <div class="ows-empty">@svg('heroicon-o-bell')No notifications sent for this order yet.</div>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- ===== COMMUNICATION ===== --}}
        @if($tab === 'communication')
            <div class="ows-panel">
                <div class="ows-sec">
                    <div class="ows-sec-t">@svg('heroicon-m-chat-bubble-left-right')Support tickets for this order</div>
                    <div style="font-size:.68rem;color:var(--m);margin-bottom:.4rem">Real support_tickets/support_messages rows — the same system as Support Center and the customer/worker portals.</div>
                    @forelse($communication['tickets'] as $t)
                        <div class="ows-sec" style="margin-bottom:.6rem">
                            <div class="ows-sec-t" style="font-size:.8rem">{{ $t['ticket_number'] }} — {{ $t['subject'] }}
                                <span style="color:var(--m);font-weight:400"> · {{ $t['status'] }} · {{ $t['priority'] }}</span>
                            </div>
                            @forelse($t['messages'] as $m)
                                <div class="ows-ev">
                                    <span class="ows-ev-dot"></span>
                                    <time>{{ $fmt($m['at']) }}</time>
                                    <span style="min-width:0"><b style="color:var(--t)">{{ $m['author_type'] }}</b><span style="color:var(--m)"> · {{ $m['visibility'] }}</span><div style="color:var(--t2);font-size:.75rem;white-space:pre-wrap">{{ $m['body'] }}</div></span>
                                </div>
                            @empty
                                <div style="font-size:.78rem;color:var(--m)">No messages on this ticket yet.</div>
                            @endforelse
                        </div>
                    @empty
                        <div class="ows-empty">@svg('heroicon-o-chat-bubble-left-right')No support tickets exist for this order yet.</div>
                    @endforelse
                </div>
                @if($communication['can_manage'])
                    <div class="ows-sec">
                        <div class="ows-sec-t">@svg('heroicon-m-paper-airplane')Send a message</div>
                        <div class="ows-field">
                            <label>Send to</label>
                            <select wire:model="newMessageVisibility">
                                <option value="customer_visible" @disabled(!$communication['has_customer'])>Customer</option>
                                <option value="worker_visible" @disabled(!$communication['has_active_worker'])>Assigned worker</option>
                            </select>
                        </div>
                        <div class="ows-field">
                            <textarea wire:model="newMessageBody" rows="3" placeholder="Message..."></textarea>
                            @error('newMessageBody') <span style="color:var(--danger,#dc2626);font-size:.7rem">{{ $message }}</span> @enderror
                        </div>
                        <button type="button" wire:click="sendSupportMessage" class="ows-btn">@svg('heroicon-m-paper-airplane')Send</button>
                        <div style="font-size:.68rem;color:var(--m);margin-top:.4rem">Sent through the existing support-ticket system — visible in the recipient's own support portal, and creates a new ticket automatically if none is open.</div>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- ===== PREPARE MANUAL QUOTE MODAL ===== --}}
    @if($showPrepare)
        <div class="ows-modal" wire:click.self="closePrepare">
            <div class="ows-glass ows-modal-c">
                <div class="ows-modal-t">{{ $is_quote_revision ? 'Revise customer-facing manual quote' : 'Prepare customer-facing manual quote' }}</div>
                <div class="ows-modal-d">Admin-only. This prepares a quote; it does not accept it for the customer and does not reserve payment.</div>
                <div class="ows-row2">
                    <div class="ows-field"><label>Currency</label><input type="text" maxlength="3" wire:model="prepareForm.currency"></div>
                    <div class="ows-field"><label>Total quote amount</label><input type="number" step="0.01" min="0.01" wire:model="prepareForm.total"></div>
                </div>
                <div class="ows-row2">
                    <div class="ows-field"><label>Service subtotal</label><input type="number" step="0.01" min="0" wire:model="prepareForm.subtotal"></div>
                    <div class="ows-field"><label>Fees</label><input type="number" step="0.01" min="0" wire:model="prepareForm.fees_total"></div>
                </div>
                <div class="ows-row2">
                    <div class="ows-field"><label>Tax</label><input type="number" step="0.01" min="0" wire:model="prepareForm.tax_total"></div>
                    <div class="ows-field"><label>Quote expires at</label><input type="datetime-local" wire:model="prepareForm.expires_at"></div>
                </div>

                <div class="ows-canon">
                    <div class="ows-canon-h">Trusted charge allocation <span class="ows-canon-req">required for Rewards snapshot</span></div>
                    <div class="ows-canon-d">Each line is an explicit, server-validated charge. Enter amounts in NOK; the server converts to integer øre. Eligible totals and checksums are derived server-side.</div>
                    @foreach($prepareForm['canonical_lines'] as $ci => $cline)
                        <div class="ows-canon-row">
                            <input type="text" maxlength="64" placeholder="Code" wire:model="prepareForm.canonical_lines.{{ $ci }}.code">
                            <input type="text" maxlength="120" placeholder="Label" wire:model="prepareForm.canonical_lines.{{ $ci }}.label">
                            <select wire:model="prepareForm.canonical_lines.{{ $ci }}.category">
                                <option value="">Category…</option>
                                <option value="service_fee">BiKuBe service fee</option>
                                <option value="delivery_fee">BiKuBe delivery fee</option>
                                <option value="platform_fee">BiKuBe platform fee</option>
                                <option value="worker_compensation">Worker compensation</option>
                                <option value="retailer_goods">Retailer goods</option>
                                <option value="tax">Tax</option>
                                <option value="tip">Tip</option>
                                <option value="payment_fee">Payment fee</option>
                                <option value="refundable_deposit">Refundable deposit</option>
                                <option value="third_party_pass_through">Third-party expense</option>
                                <option value="other">Other</option>
                                <option value="internal_discount">Internal discount</option>
                                <option value="points_redemption">Points redemption</option>
                            </select>
                            <input type="number" step="0.01" min="0" placeholder="Amount NOK" wire:model="prepareForm.canonical_lines.{{ $ci }}.amount_nok">
                            <select wire:model="prepareForm.canonical_lines.{{ $ci }}.revenue_owner">
                                <option value="">Owner…</option>
                                <option value="bikube">BiKuBe</option>
                                <option value="worker">Worker</option>
                                <option value="retailer">Retailer</option>
                                <option value="tax_authority">Tax authority</option>
                                <option value="payment_provider">Payment provider</option>
                                <option value="third_party">Third party</option>
                                <option value="customer">Customer</option>
                            </select>
                            <label class="ows-canon-chk"><input type="checkbox" wire:model="prepareForm.canonical_lines.{{ $ci }}.rewards_eligible"> Rewards</label>
                            <label class="ows-canon-chk"><input type="checkbox" wire:model="prepareForm.canonical_lines.{{ $ci }}.refundable"> Refundable</label>
                            <input type="text" maxlength="64" placeholder="Source" wire:model="prepareForm.canonical_lines.{{ $ci }}.source">
                            <input type="text" maxlength="32" placeholder="v1" wire:model="prepareForm.canonical_lines.{{ $ci }}.calculation_version">
                            <button type="button" class="ows-btn" style="--h:#ef4444" wire:click="removeCanonicalLine({{ $ci }})">×</button>
                        </div>
                    @endforeach
                    <button type="button" class="ows-btn" wire:click="addCanonicalLine">+ Add charge line</button>
                </div>
                <div class="ows-field"><label>Customer-facing quote note</label><textarea wire:model="prepareForm.customer_note" placeholder="Visible in later customer quote review. Payment is not reserved yet."></textarea></div>
                <div class="ows-row2">
                    <div class="ows-field"><label>Included</label><textarea wire:model="prepareForm.included"></textarea></div>
                    <div class="ows-field"><label>Excluded / conditions</label><textarea wire:model="prepareForm.excluded"></textarea></div>
                </div>
                <div class="ows-field"><label>Internal admin note</label><textarea wire:model="prepareForm.internal_note"></textarea></div>
                @if($is_quote_revision)
                    <div class="ows-field"><label>Reason for this revision</label><input type="text" wire:model="prepareForm.change_reason" placeholder="e.g. Additional helper required" maxlength="255"></div>
                @endif
                <div class="ows-modal-f">
                    <button type="button" class="ows-btn" style="--h:#94a3b8" wire:click="closePrepare">Cancel</button>
                    <button type="button" class="ows-btn solid" wire:click="submitPrepare" wire:loading.attr="disabled">{{ $is_quote_revision ? 'Save revision' : 'Prepare quote' }}</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===== REQUEST CUSTOMER INFORMATION MODAL ===== --}}
    @if($showRequestInfo)
        <div class="ows-modal" wire:click.self="closeRequestInfo">
            <div class="ows-glass ows-modal-c">
                <div class="ows-modal-t">Request customer information</div>
                <div class="ows-modal-d">Sends the customer a notification asking for the information below. Does not change the quote status or price, and does not accept/decline on the customer's behalf.</div>
                <div class="ows-field">
                    <label>Category</label>
                    <select wire:model="requestInfoForm.category">
                        <option value="general">General</option>
                        <option value="item_details">Item details</option>
                        <option value="access">Access / logistics</option>
                        <option value="photos">Photos needed</option>
                    </select>
                </div>
                <div class="ows-field"><label>Question for the customer</label><textarea wire:model="requestInfoForm.question" placeholder="What do you need to know to finish pricing this order?" required></textarea></div>
                <div class="ows-field"><label>Internal note (not visible to customer)</label><textarea wire:model="requestInfoForm.internal_note"></textarea></div>
                <div class="ows-modal-f">
                    <button type="button" class="ows-btn" style="--h:#94a3b8" wire:click="closeRequestInfo">Cancel</button>
                    <button type="button" class="ows-btn solid" wire:click="submitRequestInfo" wire:loading.attr="disabled">Send request</button>
                </div>
            </div>
        </div>
    @endif
</div>

@if($tab === 'tracking' && (count($tracking['pings']) || $tracking['pickup'] || $tracking['dropoff']))
    @push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    @endpush
    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
    (() => {
        const init = () => {
            const container = document.getElementById('ows-tracking-map');
            if (!container || typeof L === 'undefined' || container.dataset.owsMapReady === '1') return;
            container.dataset.owsMapReady = '1';

            const pings = @json(collect($tracking['pings'])->map(fn ($p) => ['lat' => $p['lat'], 'lng' => $p['lng']]));
            const pickup = @json($tracking['pickup']);
            const dropoff = @json($tracking['dropoff']);
            const bounds = [];

            const map = L.map(container, { zoomControl: true });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(map);

            if (pings.length) {
                const latlngs = pings.map(p => [p.lat, p.lng]);
                L.polyline(latlngs, { color: '#84ff2a', weight: 3 }).addTo(map);
                L.circleMarker(latlngs[0], { radius: 6, color: '#38bdf8', fillColor: '#38bdf8', fillOpacity: 1 }).addTo(map).bindPopup('Most recent worker ping');
                if (latlngs.length > 1) {
                    L.circleMarker(latlngs[latlngs.length - 1], { radius: 6, color: '#94a3b8', fillColor: '#94a3b8', fillOpacity: 1 }).addTo(map).bindPopup('Oldest ping shown');
                }
                bounds.push(...latlngs);
            }
            if (pickup) {
                L.marker([pickup.lat, pickup.lng], { title: 'Pickup' }).addTo(map).bindPopup('Pickup (confirmed by ' + pickup.source + ')');
                bounds.push([pickup.lat, pickup.lng]);
            }
            if (dropoff) {
                L.marker([dropoff.lat, dropoff.lng], { title: 'Drop-off' }).addTo(map).bindPopup('Drop-off (customer device)');
                bounds.push([dropoff.lat, dropoff.lng]);
            }
            if (pickup && dropoff) {
                // Plain straight reference line only - no routing provider is
                // configured, so no real routed path exists to draw.
                L.polyline([[pickup.lat, pickup.lng], [dropoff.lat, dropoff.lng]], { color: '#94a3b8', weight: 2, dashArray: '6 8' }).addTo(map);
            }

            if (bounds.length > 1) {
                map.fitBounds(bounds, { maxZoom: 15, padding: [24, 24] });
            } else if (bounds.length === 1) {
                map.setView(bounds[0], 14);
            } else {
                map.setView([68.4385, 17.4272], 10);
            }

            // Admin manual pickup pin-drop: the only safe way to record a
            // pickup point without a geocoding provider (none configured).
            const setPickupBtn = document.getElementById('ows-set-pickup-btn');
            const statusEl = document.getElementById('ows-tracking-map-status');
            let armed = false;
            if (setPickupBtn) {
                setPickupBtn.addEventListener('click', () => {
                    armed = !armed;
                    setPickupBtn.textContent = armed ? 'Click the map to confirm pickup…' : 'Set pickup on map';
                    if (statusEl) statusEl.textContent = armed ? 'Click anywhere on the map to record the real pickup location.' : '';
                });
            }
            map.on('click', async (e) => {
                if (!armed) return;
                armed = false;
                if (setPickupBtn) setPickupBtn.textContent = 'Set pickup on map';
                let node = container;
                while (node && !node.hasAttribute?.('wire:id')) node = node.parentElement;
                const component = node && window.Livewire?.find(node.getAttribute('wire:id'));
                if (!component) {
                    if (statusEl) statusEl.textContent = 'Error: component connection unavailable. Refresh the page.';
                    return;
                }
                try {
                    await component.call('setPickupCoordinate', e.latlng.lat, e.latlng.lng);
                    if (statusEl) statusEl.textContent = 'Pickup location confirmed. Reloading map…';
                    // wire:ignore freezes this map's subtree from Livewire's own
                    // re-render diffing, so a full reload is the simplest way
                    // to actually show the newly confirmed pickup marker.
                    setTimeout(() => window.location.reload(), 600);
                } catch (err) {
                    if (statusEl) statusEl.textContent = 'Error: ' + (err?.message || 'could not save pickup location.');
                }
            });
        };
        document.addEventListener('DOMContentLoaded', init, { once: true });
        document.addEventListener('livewire:navigated', init);
        setTimeout(init, 50);
    })();
    </script>
    @endpush
@endif

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js" crossorigin="anonymous"></script>
<script>
(() => {
    // Real Reverb realtime (Stage C, TREK continuation). Falls back to the
    // existing wire:poll.15s if the socket is unavailable/drops - polling
    // never stops just because a socket connected once. Subscribes to the
    // same private per-order channel and versioned event already defined in
    // routes/channels.php and OrderStatusChanged (Stage 1) - no new channel
    // or event is invented here, this only adds a live listener for them.
    const init = () => {
        const root = document.querySelector('.ows[data-order-id]');
        const indicator = document.getElementById('ows-live-indicator');
        if (!root || !indicator || typeof Pusher === 'undefined' || typeof Echo === 'undefined') return;
        if (root.dataset.owsEchoReady === '1') return;
        root.dataset.owsEchoReady = '1';

        const orderId = root.getAttribute('data-order-id');
        const setState = (state, text) => {
            indicator.dataset.state = state;
            indicator.querySelector('.ows-live-text').textContent = text;
        };

        let echo;
        try {
            {{--
                Deliberately NOT reading config('reverb.apps.apps.0.options.*')
                here - that is the SERVER-side broadcaster's view (localhost:
                6001, since the Laravel app and Reverb run co-located), which
                would be meaningless to a real browser. The browser must
                connect back through the public nginx-proxied path, so this
                derives host/scheme from the actual request instead.
            --}}
            echo = new Echo({
                broadcaster: 'reverb',
                key: @json(config('reverb.apps.apps.0.key')),
                wsHost: @json(request()->getHost()),
                wsPort: 443,
                wssPort: 443,
                forceTLS: @json(request()->isSecure()),
                enabledTransports: ['ws', 'wss'],
            });
        } catch (e) {
            setState('unavailable', 'Live updates unavailable — updating every 15s');
            return;
        }

        const pusher = echo.connector.pusher;
        pusher.connection.bind('connecting', () => setState('connecting', 'Connecting…'));
        pusher.connection.bind('connected', () => setState('connected', 'Live'));
        pusher.connection.bind('unavailable', () => setState('unavailable', 'Live connection lost — updating every 15s'));
        pusher.connection.bind('failed', () => setState('unavailable', 'Live connection unavailable — updating every 15s'));
        pusher.connection.bind('disconnected', () => setState('lost', 'Live connection lost — updating every 15s'));

        const findComponent = () => {
            let node = root;
            while (node && !node.hasAttribute?.('wire:id')) node = node.parentElement;
            return node && window.Livewire?.find(node.getAttribute('wire:id'));
        };

        echo.private('order.' + orderId).listen('.OrderStatusChanged.v1', () => {
            const component = findComponent();
            component?.call('refreshOrder');
        });

        const destroy = () => { try { echo.disconnect(); } catch (e) {} };
        document.addEventListener('livewire:navigating', destroy, { once: true });
    };
    document.addEventListener('DOMContentLoaded', init, { once: true });
    document.addEventListener('livewire:navigated', init);
    setTimeout(init, 50);
})();
</script>
@endpush
</x-filament-panels::page>

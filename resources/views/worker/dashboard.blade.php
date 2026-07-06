@extends('worker.layout')
@section('title', 'Worker City Cockpit')
@section('body-class', 'worker-dashboard-mapfirst')
@section('content')
@php
    $profile = $user->workerProfile;
    $isControlledPilot = data_get($profile?->metadata, 'activation_type') === 'controlled_internal_pilot';
    $dispatchAvailabilityDisabled = $isControlledPilot && data_get($profile?->metadata, 'dispatch_eligibility_intended') === false;
    $availabilityStatus = $availability?->status ?? 'offline';
    $actualOnline = in_array($availabilityStatus, ['online', 'available'], true);
    $pilotCenter = [(float)($mapConfig['center_lat'] ?? 68.4385), (float)($mapConfig['center_lng'] ?? 17.4272)];
    $hasLastPing = (bool) $lastPing;
    $gpsAgeLabel = $lastPing ? $lastPing->created_at->diffForHumans() : 'No real GPS ping yet';
    $locationState = request()->secure() ? ($hasLastPing ? 'Last real GPS: '.$gpsAgeLabel : 'Location not shared yet') : 'HTTPS required for browser GPS';
    $capabilities = [
        ['icon'=>'🛒','label'=>'Grocery delivery','state'=>$profile?->can_deliver ? '✅ Active' : '🚫 Disabled for controlled pilot', 'on'=>(bool)($profile?->can_deliver)],
        ['icon'=>'🍔','label'=>'Food delivery','state'=>'🚫 Disabled for controlled pilot', 'on'=>false],
        ['icon'=>'🏗','label'=>'Bulky / materials','state'=>'🚫 Disabled for no-vehicle pilot', 'on'=>false],
        ['icon'=>'🤝','label'=>'Errands','state'=>$profile?->can_run_errands ? '✅ Internal pilot scope only' : '❌ Not configured', 'on'=>(bool)($profile?->can_run_errands)],
        ['icon'=>'🛠','label'=>'Handyman','state'=>'🚫 Disabled for controlled pilot', 'on'=>false],
    ];
    $activeNextAction = $activeOrder ? app(\App\Services\Workers\WorkerOrderWorkflowService::class)->nextAction($activeOrder) : null;
    $currentState = ! $actualOnline ? 'offline' : 'waiting';
    if ($activeOrder) {
        $status = (string) ($activeOrder->status->value ?? $activeOrder->status ?? '');
        $action = (string) ($activeNextAction['key'] ?? '');
        $currentState = match (true) {
            str_contains($action, 'accept') => 'offer',
            str_contains($action, 'arrived_pickup') || str_contains($action, 'start') => 'navigate_pickup',
            str_contains($action, 'picked_up') => 'pickup',
            str_contains($action, 'arrived_dropoff') => 'navigate_client',
            str_contains($action, 'proof') || str_contains($action, 'complete') => 'proof',
            str_contains($status, 'complete') => 'completed',
            default => 'accepted',
        };
    }
    $stateLabels = [
        'offline'          => ['title'=>'Offline',              'subtitle'=>'Not visible for new dispatch assignments.'],
        'waiting'          => ['title'=>'Online',               'subtitle'=>'Waiting for a real assignment from dispatch.'],
        'offer'            => ['title'=>'Order Offer',          'subtitle'=>'A real dispatch assignment needs your decision.'],
        'accepted'         => ['title'=>'Accepted',             'subtitle'=>'Assignment accepted. Follow the next action.'],
        'navigate_pickup'  => ['title'=>'Navigate to pickup',   'subtitle'=>'Go to the pickup / task start location.'],
        'pickup'           => ['title'=>'At Pickup',            'subtitle'=>'Confirm pickup only when it really happened.'],
        'navigate_client'  => ['title'=>'Navigate to client',   'subtitle'=>'Continue to client / dropoff location.'],
        'delivery'         => ['title'=>'Delivery',             'subtitle'=>'Complete the service step by step.'],
        'proof'            => ['title'=>'Proof required',       'subtitle'=>'Submit real completion proof before client confirmation.'],
        'completed'        => ['title'=>'Completed',            'subtitle'=>'Job completed. Return to waiting when ready.'],
    ];
    $state = $stateLabels[$currentState] ?? $stateLabels['offline'];
    $coreFlow = [
        ['key'=>'onboarding',       'label'=>'Onboarding'],
        ['key'=>'offline',          'label'=>'Go online'],
        ['key'=>'waiting',          'label'=>'Waiting'],
        ['key'=>'offer',            'label'=>'Offer'],
        ['key'=>'accepted',         'label'=>'Accept'],
        ['key'=>'navigate_pickup',  'label'=>'Pickup route'],
        ['key'=>'pickup',           'label'=>'Pickup'],
        ['key'=>'navigate_client',  'label'=>'Client route'],
        ['key'=>'proof',            'label'=>'Proof'],
        ['key'=>'completed',        'label'=>'Complete'],
    ];
    $serviceScreens = [
        ['label'=>'Orders',   'route'=>'worker.orders.index',   'items'=>'Active · Upcoming · History'],
        ['label'=>'Work',     'route'=>'worker.schedule.index', 'items'=>'Availability · Break · Zones'],
        ['label'=>'Money',    'route'=>'worker.wallet.index',   'items'=>'Wallet · Payout · Tax'],
        ['label'=>'Support',  'route'=>'worker.support.index',  'items'=>'FAQ · Ticket · Emergency'],
        ['label'=>'Profile',  'route'=>'worker.profile.index',  'items'=>'Vehicle · BankID · Documents'],
        ['label'=>'Settings', 'route'=>'worker.profile.index',  'items'=>'GPS · Privacy · Language'],
    ];
    $sheetMarketLabel = $activeOrder ? 'Assignment mode' : ($actualOnline ? 'Available for dispatch' : 'Offline');
    $sheetMarketCopy  = $activeOrder
        ? 'A real dispatch assignment is active. Keep the map visible and open Current Job.'
        : ($actualOnline
            ? 'You are visible to dispatch. BiKuBe does not invent demand, ETA or bonuses.'
            : ($dispatchAvailabilityDisabled ? 'Controlled pilot worker is not enabled for dispatch availability.' : 'Go online when you are physically ready to accept real Narvik / Ballangen work.'));

    // CTA button
    if ($activeOrder) {
        $ctaClass  = 'open-job';
        $ctaText   = 'Open Current Job →';
        $ctaAction = 'open-job';
        $ctaUrl    = route('worker.orders.show', $activeOrder);
    } elseif ($actualOnline) {
        $ctaClass  = 'go-offline';
        $ctaText   = 'Go Offline';
        $ctaAction = 'go-offline';
        $ctaUrl    = '';
    } else {
        $ctaClass  = $dispatchAvailabilityDisabled ? 'go-offline' : 'go-online';
        $ctaText   = $dispatchAvailabilityDisabled ? 'Dispatch availability disabled' : 'Go Online';
        $ctaAction = $dispatchAvailabilityDisabled ? 'dispatch-disabled' : 'go-online';
        $ctaUrl    = '';
    }

    $mapPayload = [
        'center'  => $pilotCenter,
        'zoom'    => (int)($mapConfig['default_zoom'] ?? 11),
        'csrf'    => csrf_token(),
        'pingUrl' => route('worker.location-pings.store'),
        'online'  => $actualOnline,
        'secure'  => request()->secure(),
        'lastPing'=> $lastPing ? ['lat'=>(float)$lastPing->latitude,'lng'=>(float)$lastPing->longitude,'accuracy'=>(float)$lastPing->accuracy_meters,'label'=>$gpsAgeLabel] : null,
    ];
@endphp

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
/* ── BASE RESET ───────────────────────────────────────────────── */
html,body{overflow:hidden;margin:0;background:#050d18}
body.worker-dashboard-mapfirst .worker-shell{display:block}
body.worker-dashboard-mapfirst .worker-sidebar,
body.worker-dashboard-mapfirst .worker-topbar,
body.worker-dashboard-mapfirst .worker-bottom,
body.worker-dashboard-mapfirst .worker-tablet-nav{display:none!important}
body.worker-dashboard-mapfirst .worker-content{padding:0}

/* ── CITY WRAPPER ─────────────────────────────────────────────── */
.city{position:fixed;inset:0;background:#050d18;color:#eef7ff;overflow:hidden}

/* ── MAP ──────────────────────────────────────────────────────── */
.city-map{position:absolute;inset:0;width:100vw;height:100dvh;z-index:1}
.leaflet-container{background:#07111f}
.leaflet-tile{filter:brightness(.95) saturate(.85) contrast(1.05) hue-rotate(150deg);opacity:.75}

/* ── SHADE ────────────────────────────────────────────────────── */
.city-shade{position:absolute;inset:0;z-index:2;pointer-events:none;
  background:radial-gradient(circle at 24% 16%,rgba(39,240,131,.08),transparent 28%),
  linear-gradient(180deg,rgba(2,8,16,.08),transparent 42%,rgba(2,8,16,.18))}

/* ── GLASS ────────────────────────────────────────────────────── */
.glass{border:1px solid rgba(170,196,220,.14);background:rgba(8,18,32,.62);
  backdrop-filter:blur(22px);box-shadow:0 8px 32px rgba(0,0,0,.28)}

/* ── TOPBAR ───────────────────────────────────────────────────── */
.topbar{position:absolute;z-index:10;top:max(.75rem,env(safe-area-inset-top));
  left:.9rem;right:.9rem;display:flex;align-items:center;justify-content:space-between;pointer-events:none}
.topbar>*{pointer-events:auto}
.brand{display:flex;align-items:center;gap:.5rem;border-radius:999px;padding:.4rem .7rem;
  color:#fff;text-decoration:none}
.logo{width:34px;height:34px;border-radius:999px;background:linear-gradient(135deg,#27f083,#39ccff);
  display:grid;place-items:center;color:#03130d;font-weight:900;font-size:.9rem}
.brand strong{font-size:.86rem;display:block;line-height:1}
.brand small{font-size:.6rem;color:#9fb4cc;display:block}
.top-actions{display:flex;gap:.4rem;align-items:center}
.status-pill{display:flex;align-items:center;gap:.4rem;border-radius:999px;padding:.48rem .7rem;
  font-size:.76rem;font-weight:900}
.status-pill .dot{width:.5rem;height:.5rem;border-radius:50%;flex-shrink:0}
.status-pill.offline .dot{background:#94a3b8}
.status-pill.offline{color:#94a3b8}
.status-pill.online .dot{background:#27f083;box-shadow:0 0 8px rgba(39,240,131,.8)}
.status-pill.online{color:#b9ffe1}
.bell{width:40px;height:40px;display:grid;place-items:center;border-radius:999px;
  text-decoration:none;color:#eaf3ff}

/* ── LOCATION CARD ────────────────────────────────────────────── */
.location-card{position:absolute;z-index:8;top:5.5rem;left:.9rem;
  width:min(360px,calc(100vw - 1.8rem));border-radius:20px;padding:.8rem 1rem}
.location-card strong{display:block;font-size:.9rem;margin-bottom:.3rem}
.location-card p{margin:0;color:#9fb4cc;font-size:.8rem;line-height:1.4}
.gps-btn{display:inline-flex;align-items:center;gap:.4rem;margin-top:.6rem;
  min-height:2.2rem;padding:0 .8rem;border-radius:999px;font-family:inherit;
  border:1px solid rgba(57,204,255,.3);background:rgba(57,204,255,.1);
  color:#dff8ff;font-size:.78rem;font-weight:900;cursor:pointer}
.gps-btn:disabled{opacity:.5;cursor:not-allowed}

/* ── BOTTOM SHEET — ALWAYS CENTERED ──────────────────────────── */
.sheet{
  position:fixed;z-index:20;
  left:50%;transform:translateX(-50%);
  bottom:0;
  width:min(480px,calc(100% - 1.2rem));
  max-height:90dvh;
  border-radius:24px 24px 0 0;
  transition:height .3s cubic-bezier(.22,1,.36,1);
  overflow:hidden;
  display:flex;flex-direction:column;
}
.sheet[data-state=collapsed]{height:var(--peek,170px)}
.sheet[data-state=half]     {height:min(520px,60dvh)}
.sheet[data-state=expanded] {height:90dvh}

/* ── SHEET TOP (always visible) ───────────────────────────────── */
.sheet-top{padding:.6rem .9rem .4rem;flex-shrink:0;cursor:pointer}
.sheet-handle{width:48px;height:4px;border-radius:99px;
  background:rgba(180,200,220,.35);margin:0 auto .55rem}
.sheet-status{display:flex;align-items:center;justify-content:space-between;gap:.6rem}
.sheet-status-left b{display:block;font-size:.96rem;font-weight:900}
.sheet-status-left small{display:block;color:#91a6bf;font-size:.68rem;margin-top:.1rem}
.sheet-chevron{color:#91a6bf;font-size:.8rem;flex-shrink:0}

/* ── PRIMARY CTA (always in peek) ────────────────────────────── */
.sheet-cta{
  flex-shrink:0;
  margin:.4rem .9rem .5rem;
  width:calc(100% - 1.8rem);
  min-height:52px;
  border-radius:16px;
  border:0;
  font:900 .95rem/1 inherit;
  cursor:pointer;
  transition:opacity .15s,transform .1s;
  display:flex;align-items:center;justify-content:center;gap:.4rem;
}
.sheet-cta:active{transform:scale(.98);opacity:.9}
.sheet-cta.go-online {background:linear-gradient(135deg,#27f083,#34d186);color:#03130d}
.sheet-cta.go-offline{background:rgba(148,163,184,.15);border:1px solid rgba(148,163,184,.25);color:#94a3b8}
.sheet-cta.open-job  {background:linear-gradient(135deg,#39ccff,#27a8ff);color:#03130d}
.sheet-cta:disabled{opacity:.72;cursor:not-allowed;transform:none!important}

/* ── SHEET BODY (scrollable, hidden when collapsed) ───────────── */
.sheet-body{flex:1;overflow-y:auto;padding:.2rem .9rem .8rem;
  overscroll-behavior:contain}
.sheet-body::-webkit-scrollbar{width:4px}
.sheet-body::-webkit-scrollbar-thumb{background:rgba(170,196,220,.2);border-radius:99px}
.sheet[data-state=collapsed] .sheet-body{display:none}

/* ── SHEET CONTENT BLOCKS ─────────────────────────────────────── */
.state-block{border:1px solid rgba(39,240,131,.2);
  background:linear-gradient(135deg,rgba(39,240,131,.1),rgba(57,204,255,.05));
  border-radius:18px;padding:.8rem;margin:.6rem 0}
.state-block small{color:#86f7c7;font-size:.58rem;font-weight:900;letter-spacing:.12em;text-transform:uppercase}
.state-block strong{display:block;font-size:1.1rem;margin:.1rem 0}
.state-block p{margin:.1rem 0 0;color:#adc0d4;font-size:.78rem}

.lifecycle{display:flex;gap:.25rem;overflow-x:auto;padding:.2rem;
  border-radius:999px;background:rgba(255,255,255,.03);
  border:1px solid rgba(170,196,220,.1);margin:.6rem 0}
.lifecycle span{flex-shrink:0;border-radius:999px;padding:.25rem .5rem;
  color:#8fa4bd;font-size:.6rem;font-weight:900;text-transform:uppercase;white-space:nowrap}
.lifecycle span.is-now{background:rgba(39,240,131,.15);color:#baffdf;
  box-shadow:inset 0 0 0 1px rgba(39,240,131,.2)}

.demand-block{border-radius:18px;padding:.8rem;background:rgba(255,255,255,.04);
  border:1px solid rgba(170,196,220,.1);margin:.6rem 0}
.demand-block strong{font-size:.9rem}
.demand-block p{margin:.2rem 0 0;color:#91a6bf;font-size:.76rem}

.section-title{font-size:.75rem;font-weight:900;color:#eef7ff;margin:.7rem 0 .3rem}

.work-link{display:flex;align-items:center;justify-content:space-between;gap:.6rem;
  text-decoration:none;color:#eef7ff;border:1px solid rgba(57,204,255,.2);
  background:rgba(57,204,255,.06);border-radius:14px;padding:.7rem .8rem}
.work-link b{display:block;font-size:.88rem}
.work-link small{color:#91a6bf;font-size:.68rem;margin-top:.1rem;display:block}
.work-link-empty{border-color:rgba(170,196,220,.12);background:rgba(255,255,255,.03)}

.quick-row{display:flex;align-items:center;justify-content:space-between;gap:.6rem;
  padding:.6rem 0;border-bottom:1px solid rgba(170,196,220,.1);
  text-decoration:none;color:#eef7ff;font-size:.86rem;font-weight:900}
.quick-row em{color:#8094ad;font-style:normal}
.quick-row b{display:block}
.quick-row small{color:#91a6bf;font-size:.66rem}
.quick-row.is-disabled{opacity:.55;pointer-events:none}

.services-grid{display:grid;grid-template-columns:1fr 1fr;gap:.4rem;margin:.4rem 0}
.svc-card{border:1px solid rgba(170,196,220,.12);background:rgba(255,255,255,.04);
  border-radius:14px;padding:.6rem}
.svc-card.on{border-color:rgba(39,240,131,.25);background:rgba(39,240,131,.07)}
.svc-card b{display:block;font-size:.72rem}
.svc-card small{display:block;font-size:.6rem;color:#9fb4cc;margin-top:.2rem}

/* ── MOBILE BOTTOM NAV ────────────────────────────────────────── */
.nav-mini{display:none}
@media(max-width:639px){
  .nav-mini{
    display:flex;position:fixed;z-index:30;
    left:.6rem;right:.6rem;
    bottom:calc(.6rem + env(safe-area-inset-bottom));
    height:64px;align-items:center;justify-content:space-around;gap:.2rem;
    border-radius:22px;padding:.3rem;
    background:rgba(5,14,25,.88);backdrop-filter:blur(20px);
    box-shadow:0 8px 32px rgba(0,0,0,.4)
  }
  .nav-mini a{flex:1;display:flex;flex-direction:column;align-items:center;
    justify-content:center;gap:.08rem;border-radius:14px;padding:.3rem;
    text-decoration:none;color:#bcd0e8;font-size:.58rem;font-weight:900}
  .nav-mini a.is-active{background:rgba(39,240,131,.15);color:#27f083}
  .sheet{bottom:calc(72px + env(safe-area-inset-bottom))}
}

/* ── ZONE LABEL ───────────────────────────────────────────────── */
.zone-label{font-size:.72rem;font-weight:950;color:#d8f9ff;text-shadow:0 2px 9px #000}
</style>
@endpush

<div class="city" id="city-cockpit">
    <div id="city-map" class="city-map" role="application" aria-label="Live Narvik worker map"></div>
    <div class="city-shade" aria-hidden="true"></div>

    <header class="topbar" aria-label="BiKuBe Worker top bar">
        <a class="brand glass" href="{{ route('worker.dashboard') }}">
            <span class="logo">B</span>
            <span><strong>BiKuBe</strong><small>Narvik City OS</small></span>
        </a>
        <div class="top-actions">
            <div class="status-pill glass {{ $actualOnline ? 'online' : 'offline' }}" title="{{ $actualOnline ? ($activeOrder ? 'Online — busy with an active job' : 'Online — available for dispatch') : 'Offline — not receiving jobs' }}">
                <i class="dot"></i>
                <span>{{ $actualOnline ? ($activeOrder ? 'Online · Busy' : 'Online · Available') : 'Offline · Not receiving jobs' }}</span>
            </div>
            @foreach($orders as $activeJobOrder)
                <a class="bell glass" href="{{ route('worker.orders.show', $activeJobOrder) }}" style="width:auto;padding:0 .6rem;font-size:.62rem;font-weight:900" title="Active job {{ $activeJobOrder->order_number }}">{{ $activeJobOrder->order_number }}</a>
            @endforeach
            <a class="bell glass" href="{{ route('worker.notifications.index') }}" aria-label="Notifications">🔔</a>
        </div>
    </header>

    @if($isControlledPilot)
    <aside class="location-card glass" style="top:5.5rem;border-color:rgba(245,189,84,.36)" aria-label="Controlled pilot safety status">
        <strong>Controlled internal pilot · no real customer dispatch</strong>
        <p>Dispatch availability is disabled. Cannot go online. Payout is not enabled; manual/accountant review is required. BankID/e-sign is not integrated.</p>
        <p style="margin-top:.45rem;color:#ffd166">No vehicle, bulky, moving, tow, food delivery or handyman capability is enabled.</p>
    </aside>
    @endif

    <aside class="location-card glass" id="location-card" aria-label="Location status" @if($isControlledPilot) style="top:13.8rem" @endif>
        <strong>{{ request()->secure() ? ($hasLastPing ? 'GPS active · '.$gpsAgeLabel : 'GPS not shared yet') : 'HTTPS required for GPS' }}</strong>
        <p>{{ $locationState }}. BiKuBe never fakes worker position.</p>
        <button class="gps-btn" id="gps-enable-btn" type="button">
            {{ request()->secure() ? 'Enable GPS tracking' : 'HTTPS needed' }}
        </button>
    </aside>

    {{-- BOTTOM SHEET — ALWAYS CENTERED --}}
    <section class="sheet glass" id="main-sheet" data-state="collapsed" style="--peek:170px" aria-label="Worker control sheet">

        {{-- Always-visible top: handle + status row --}}
        <div class="sheet-top" id="sheet-top">
            <div class="sheet-handle" id="sheet-handle"></div>
            <div class="sheet-status">
                <div class="sheet-status-left">
                    <b>{{ $state['title'] }} · {{ $sheetMarketLabel }}</b>
                    <small>{{ $state['subtitle'] }}</small>
                    @if($orders->count() > 1)
                        <small>{{ $orders->count() }} active jobs — this account is over the normal one-job-at-a-time limit; ask a dispatcher to review.</small>
                    @endif
                    @foreach($orders as $activeJobOrder)
                        @php
                            $activeJobOrderStatus = $activeJobOrder->status?->value ?? (string) $activeJobOrder->status;
                            $activeJobAssignmentStatus = $activeJobOrder->activeDispatchAssignment()?->status ?? 'unknown';
                        @endphp
                        <small>Order {{ $activeJobOrder->order_number }} · order status: {{ str($activeJobOrderStatus)->replace('_',' ')->title() }} · assignment: {{ str($activeJobAssignmentStatus)->title() }}</small>
                    @endforeach
                </div>
                <span class="sheet-chevron" id="sheet-chevron">⌃</span>
            </div>
        </div>

        {{-- Primary CTA — always visible in peek --}}
        <button
            class="sheet-cta {{ $ctaClass }}"
            id="main-cta"
            type="button"
            data-action="{{ $ctaAction }}"
            @if($ctaUrl) data-url="{{ $ctaUrl }}" @endif
            @if($dispatchAvailabilityDisabled && $ctaAction === 'dispatch-disabled') disabled aria-disabled="true" title="Controlled pilot worker is not enabled for dispatch availability." @endif
        >{{ $ctaText }}</button>

        {{-- Scrollable body — hidden when collapsed --}}
        <div class="sheet-body" id="sheet-body">

            <div class="state-block">
                <small>LIVE STATE</small>
                <strong>{{ $state['title'] }}</strong>
                <p>{{ $state['subtitle'] }}</p>
                @if($isControlledPilot)
                    <p style="margin-top:.4rem;color:#ffd166;font-size:.74rem">Controlled internal pilot only: no real customer dispatch, no payout setup, no BankID/e-sign, no vehicle/bulky/moving/tow/food/handyman capability.</p>
                    <p style="margin-top:.25rem;color:#ffd166;font-size:.74rem">Controlled pilot worker is not enabled for dispatch availability.</p>
                @endif
                <p style="margin-top:.4rem;color:#86f7c7;font-size:.7rem">{{ $activeOrder ? 'Order #'.$activeOrder->id : 'No active order' }}</p>
            </div>

            <div class="lifecycle">
                @foreach($coreFlow as $step)
                    <span class="{{ $step['key'] === $currentState ? 'is-now' : '' }}">{{ $step['label'] }}</span>
                @endforeach
            </div>

            <div class="demand-block">
                <strong>{{ $orders->count() ? 'Assigned work active' : 'Demand forecast not connected' }}</strong>
                <p>{{ $orders->count()
                    ? 'You have real assigned work from dispatch.'
                    : 'Hourly demand bars are intentionally disabled until a real demand engine exists.' }}</p>
            </div>

            {{-- Current work card --}}
            <p class="section-title">Current work</p>
            @if($activeOrder)
                <a class="work-link" href="{{ route('worker.orders.show', $activeOrder) }}">
                    <span>
                        <b>Open Current Job</b>
                        <small>{{ $activeOrder->scenario?->name ?? 'Scenario order' }} · #{{ $activeOrder->id }}</small>
                    </span>
                    <span>›</span>
                </a>
            @else
                <div class="work-link work-link-empty">
                    <span>
                        <b>{{ $actualOnline ? 'Waiting for assignment' : 'Not on the line' }}</b>
                        <small>{{ $actualOnline ? 'Dispatch has not assigned a real order yet.' : ($dispatchAvailabilityDisabled ? 'Dispatch availability disabled for controlled pilot.' : 'Go online when ready for real work.') }}</small>
                    </span>
                </div>
            @endif

            {{-- Fast controls --}}
            <p class="section-title">Fast controls</p>
            @if($orders->skip(1)->first())
                <a class="quick-row" href="{{ route('worker.orders.show', $orders->skip(1)->first()) }}">
                    <span><b>Previous assignment</b><small>Review latest real assigned job.</small></span>
                    <em>›</em>
                </a>
            @else
                <div class="quick-row is-disabled">
                    <span><b>Previous assignment</b><small>No previous assignment available.</small></span>
                    <em>—</em>
                </div>
            @endif
            <a class="quick-row" href="{{ route('worker.support.index') }}">
                <span><b>Support</b><small>One-tap operational help and tickets.</small></span>
                <em>›</em>
            </a>

            {{-- Service screens --}}
            <p class="section-title">Service screens</p>
            @foreach($serviceScreens as $screen)
                @if(Route::has($screen['route']))
                    <a class="quick-row" href="{{ route($screen['route']) }}">
                        <span><b>{{ $screen['label'] }}</b><small>{{ $screen['items'] }}</small></span>
                        <em>›</em>
                    </a>
                @endif
            @endforeach

            {{-- Services grid --}}
            <p class="section-title">BiKuBe V1 Services</p>
            <div class="services-grid">
                @foreach($capabilities as $service)
                    <article class="svc-card {{ $service['on'] ? 'on' : '' }}">
                        <b>{{ $service['icon'] }} {{ $service['label'] }}</b>
                        <small>{{ $service['state'] }}</small>
                    </article>
                @endforeach
            </div>

        </div>{{-- /sheet-body --}}
    </section>

    <nav class="nav-mini glass" aria-label="Worker app navigation">
        <a class="is-active" href="{{ route('worker.dashboard') }}">⌂<span>Home</span></a>
        <a href="{{ route('worker.orders.index') }}">📦<span>Orders</span></a>
        <a href="{{ route('worker.wallet.index') }}">💳<span>Wallet</span></a>
        <a href="{{ route('worker.support.index') }}">🛟<span>Help</span></a>
        <a href="{{ route('worker.profile.index') }}">👤<span>More</span></a>
    </nav>
</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function(){
  const cfg = @json($mapPayload);

  /* ── MAP SETUP ──────────────────────────────────────────────── */
  const mapEl = document.getElementById('city-map');
  if (!mapEl || !window.L) return;
  const map = L.map(mapEl, {
    zoomControl:      false,
    attributionControl: false,
    dragging:         false,   // LOCKED — no user drag
    scrollWheelZoom:  false,   // LOCKED
    doubleClickZoom:  false,
    boxZoom:          false,
    keyboard:         false,
    tap:              false
  }).setView(cfg.center, cfg.zoom || 13);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom:19}).addTo(map);
  setTimeout(()=>map.invalidateSize(), 150);
  window.addEventListener('resize', ()=>map.invalidateSize());

  /* Pilot zones */
  const narvik    = [[68.54,17.18],[68.49,17.62],[68.35,17.69],[68.31,17.25]];
  const ballangen = [[68.41,16.75],[68.35,17.05],[68.22,16.98],[68.26,16.68]];
  L.polygon(narvik,    {color:'#27f083',weight:1.5,fillColor:'#27f083',fillOpacity:.08,dashArray:'6 6'}).addTo(map);
  L.polygon(ballangen, {color:'#38d9ff',weight:1.5,fillColor:'#38d9ff',fillOpacity:.06,dashArray:'6 6'}).addTo(map);
  L.marker([68.4385,17.4272],{interactive:false,icon:L.divIcon({className:'zone-label',html:'Narvik / Ballangen pilot'})}).addTo(map);

  /* Last known GPS marker */
  let courierMarker = null;
  if (cfg.lastPing) {
    courierMarker = L.marker([cfg.lastPing.lat, cfg.lastPing.lng], {
      icon: L.divIcon({className:'', html:'<div style="width:18px;height:18px;border-radius:50%;background:#27f083;box-shadow:0 0 0 5px rgba(39,240,131,.35),0 0 0 10px rgba(39,240,131,.12)"></div>', iconSize:[18,18], iconAnchor:[9,9]})
    }).addTo(map);
    map.setView([cfg.lastPing.lat, cfg.lastPing.lng], 14);
  }

  /* ── GPS TRACKING ───────────────────────────────────────────── */
  let watchId = null;

  function updateCourierOnMap(lat, lng) {
    if (courierMarker) {
      courierMarker.setLatLng([lat, lng]);
    } else {
      courierMarker = L.marker([lat, lng], {
        icon: L.divIcon({className:'', html:'<div style="width:18px;height:18px;border-radius:50%;background:#27f083;box-shadow:0 0 0 5px rgba(39,240,131,.35),0 0 0 10px rgba(39,240,131,.12)"></div>', iconSize:[18,18], iconAnchor:[9,9]})
      }).addTo(map);
    }
    map.setView([lat, lng], map.getZoom() < 13 ? 14 : map.getZoom());
  }

  async function sendGPSPing(pos) {
    updateCourierOnMap(pos.coords.latitude, pos.coords.longitude);
    try {
      await fetch(cfg.pingUrl, {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN':cfg.csrf,'Accept':'application/json'},
        body: JSON.stringify({
          latitude:        pos.coords.latitude,
          longitude:       pos.coords.longitude,
          accuracy_meters: pos.coords.accuracy,
          heading:         pos.coords.heading,
          speed_mps:       pos.coords.speed,
          consent:         'accepted'
        })
      });
    } catch(e) { /* silent */ }
  }

  function startGPS() {
    if (!navigator.geolocation || watchId !== null) return;
    watchId = navigator.geolocation.watchPosition(
      sendGPSPing,
      err => console.warn('GPS error:', err.message),
      {enableHighAccuracy:true, timeout:15000, maximumAge:5000}
    );
  }

  function stopGPS() {
    if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
  }

  if (cfg.online) startGPS();

  /* ── BOTTOM SHEET EXPAND/COLLAPSE ───────────────────────────── */
  const sheet      = document.getElementById('main-sheet');
  const sheetTop   = document.getElementById('sheet-top');
  const sheetChevron = document.getElementById('sheet-chevron');
  const states     = ['collapsed','half','expanded'];
  let dragStart    = null;

  function setSheetState(s) {
    sheet.dataset.state = s;
    sheetChevron.textContent = s === 'expanded' ? '⌄' : '⌃';
  }

  sheetTop.addEventListener('click', e => {
    if (e.target.closest('button,a')) return;
    const idx = states.indexOf(sheet.dataset.state);
    setSheetState(idx < states.length-1 ? states[idx+1] : 'collapsed');
  });

  sheetTop.addEventListener('pointerdown', e => {
    dragStart = {y: e.clientY, state: sheet.dataset.state};
    sheetTop.setPointerCapture(e.pointerId);
  });
  sheetTop.addEventListener('pointermove', e => {
    if (!dragStart) return;
    if (Math.abs(e.clientY - dragStart.y) > 10) e.preventDefault();
  });
  sheetTop.addEventListener('pointerup', e => {
    if (!dragStart) return;
    const dy  = e.clientY - dragStart.y;
    const idx = states.indexOf(dragStart.state);
    if      (dy < -40 && idx < states.length-1) setSheetState(states[idx+1]);
    else if (dy >  40 && idx > 0)               setSheetState(states[idx-1]);
    dragStart = null;
  });

  /* ── MAIN CTA ───────────────────────────────────────────────── */
  const mainCta = document.getElementById('main-cta');
  if (mainCta) {
    mainCta.addEventListener('click', async () => {
      const action = mainCta.dataset.action;

      if (action === 'open-job' && mainCta.dataset.url) {
        window.location.href = mainCta.dataset.url;
        return;
      }
      if (action === 'dispatch-disabled') {
        alert('Controlled pilot worker is not enabled for dispatch availability.');
        return;
      }
      if (action === 'go-online') {
        mainCta.disabled = true;
        mainCta.textContent = 'Connecting…';
        try {
          const r = await fetch('{{ route("worker.presence.online") }}', {
            method:'POST',
            headers:{'X-CSRF-TOKEN':cfg.csrf,'Accept':'application/json','Content-Type':'application/json'}
          });
          if (r.ok || r.redirected) { startGPS(); window.location.reload(); }
          else { mainCta.disabled=false; mainCta.textContent='Go Online'; }
        } catch(e) { mainCta.disabled=false; mainCta.textContent='Go Online'; }
        return;
      }
      if (action === 'go-offline') {
        mainCta.disabled = true;
        mainCta.textContent = 'Going offline…';
        try {
          const r = await fetch('{{ route("worker.presence.offline") }}', {
            method:'POST',
            headers:{'X-CSRF-TOKEN':cfg.csrf,'Accept':'application/json','Content-Type':'application/json'}
          });
          if (r.ok || r.redirected) { stopGPS(); window.location.reload(); }
          else { mainCta.disabled=false; mainCta.textContent='Go Offline'; }
        } catch(e) { mainCta.disabled=false; mainCta.textContent='Go Offline'; }
        return;
      }
    });
  }

  /* ── GPS ENABLE BUTTON ──────────────────────────────────────── */
  document.getElementById('gps-enable-btn')?.addEventListener('click', () => {
    if (!window.isSecureContext) {
      alert('GPS requires HTTPS. This server runs on HTTP — configure SSL to enable real GPS tracking.');
      return;
    }
    startGPS();
  });

})();
</script>
@endpush
@endsection

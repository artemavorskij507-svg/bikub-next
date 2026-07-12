@extends('layouts.account-shell')
@section('title', $order->order_number)
@push('styles')
@if(in_array($order->status->value, ['accepted','in_progress'], true))
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endif
<style>
.bkb-map-live {
  height: 260px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--line);
  overflow: hidden;
  position: relative;
  background: #0a1e30;
}
.leaflet-container {
  background: #0a1e30 !important;
  font-family: inherit;
}
.bkb-map-live .map-pulse {
  position: absolute;
  top: 50%; left: 50%;
  transform: translate(-50%,-50%);
  display: flex; flex-direction: column; align-items: center; gap:.5rem;
  color: var(--muted); font-size:.82rem; z-index: 10;
}
.bkb-map-route-static {
  width: 100%; height: 200px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--line);
  object-fit: cover;
}
.bkb-courier-badge {
  display: inline-flex; align-items: center; gap: .4rem;
  padding: .35rem .75rem;
  background: rgba(200,255,0,.08);
  border: 1px solid var(--green-border);
  border-radius: 999px;
  font-size: .78rem; font-weight: 700; color: var(--green);
}
.bkb-courier-badge .dot {
  width: 7px; height: 7px;
  border-radius: 50%; background: var(--green);
  animation: tl-pulse 1.5s infinite;
}
</style>
@endpush
@section('content')
@php
  $completionProof = $order->completionProofs->first();
  $sv = $order->status->value;
  $latestQuote = $order->latestPriceQuote();
  $isActive = !in_array($sv, ['completed','cancelled']);
  $sp = ['submitted'=>0,'accepted'=>1,'in_progress'=>2,'completed'=>3];
  $cs = $sp[$sv] ?? 0;
  $cc = match($sv) { 'completed'=>'chip-blue','cancelled'=>'chip-danger','in_progress'=>'chip-green',default=>'chip-amber' };
  $invoice = $order->billingDocuments->first();
  $aa = $order->dispatchAssignments->whereIn('status',['assigned','accepted'])->first();
  $lastAssignment = $order->dispatchAssignments->sortByDesc('created_at')->first();
  $proofWorkerId = $completionProof?->worker_id ?? $completionProof?->user_id ?? null;
  $hasGps = in_array($sv, ['accepted','in_progress'], true);
  $latestPing = $aa?->assigned_user_id
    ? $order->workerLocationPings()->where('user_id', $aa->assigned_user_id)->latest('created_at')->first()
    : null;
  $pingAge = $latestPing?->created_at ? now()->diffInSeconds($latestPing->created_at) : null;
  $pingFresh = $pingAge !== null && $pingAge < 120;
  $hasGps = $hasGps && $aa && $latestPing && $pingFresh;
  $paymentValue = $order->payment_status?->value ?? $order->payment_status;
  $statusLabel = match($sv) {
    'submitted' => __('account_orders_ui.statuses.submitted'),
    'accepted' => __('account_orders_ui.statuses.accepted'),
    'in_progress' => __('account_orders_ui.statuses.in_progress'),
    'completed' => __('account_orders_ui.statuses.completed'),
    'cancelled' => __('account_orders_ui.statuses.cancelled'),
    default => __('account_orders_ui.statuses.updated'),
  };
  $proofLabel = $completionProof
    ? match($completionProof->status) {
        'submitted' => __('account_orders_ui.proof.submitted'),
        'accepted' => __('account_orders_ui.proof.accepted'),
        'disputed' => __('account_orders_ui.proof.disputed'),
        default => __('account_orders_ui.proof.updated'),
      }
    : null;
  $workerTruth = match (true) {
    $sv === 'submitted' && ! $aa => __('account_orders_ui.worker.waiting'),
    in_array($sv, ['accepted', 'in_progress'], true) && $aa => $aa->status === 'accepted' ? __('account_orders_ui.worker.accepted') : __('account_orders_ui.worker.assigned'),
    in_array($sv, ['accepted', 'in_progress'], true) => __('account_orders_ui.worker.waiting'),
    $sv === 'completed' && $proofWorkerId => __('account_orders_ui.worker.completed_assigned'),
    $sv === 'completed' => __('account_orders_ui.worker.completed_closed'),
    $sv === 'cancelled' => __('account_orders_ui.worker.cancelled'),
    $lastAssignment => __('account_orders_ui.worker.previous_closed'),
    default => __('account_orders_ui.worker.none'),
  };
  $trackingTruth = match (true) {
    $latestPing && ! $pingFresh => __('account_orders_ui.tracking_stale', ['time' => $latestPing->created_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i')]),
    $hasGps => __('account_orders_ui.tracking_fresh'),
    $sv === 'completed' => __('account_orders_ui.tracking_completed'),
    default => __('account_orders_ui.tracking_unavailable'),
  };
  $proofTruth = $completionProof
    ? ($proofLabel ?? __('account_orders_ui.proof.updated'))
    : ($sv === 'completed' ? __('account_orders_ui.proof.missing_completed') : __('account_orders_ui.proof.expected'));
  $confirmationTruth = $completionProof
    ? match($completionProof->status) {
        'submitted' => __('account_orders_ui.confirmation.required'),
        'accepted' => __('account_orders_ui.confirmation.accepted'),
        'disputed' => __('account_orders_ui.confirmation.disputed'),
        default => __('account_orders_ui.proof.updated'),
      }
    : __('account_orders_ui.confirmation.none');
@endphp

<nav class="bkb-breadcrumbs">
  <a href="{{ route('account.dashboard') }}">{{ __('account_orders_ui.account') }}</a><span>/</span>
  <a href="{{ route('account.orders.index') }}">{{ __('account_orders_ui.title') }}</a><span>/</span>
  <span>{{ $order->order_number }}</span>
</nav>

<div class="bkb-page-header fade-up">
  <div>
    <h1 class="bkb-page-title">{{ $order->order_number }}</h1>
    <p class="bkb-page-sub">{{ $order->scenario?->title ?? $order->service_scenario_key }}</p>
  </div>
  <span class="chip {{ $cc }}" style="font-size:.85rem;padding:.3rem .85rem">
    {{ $statusLabel ?? __('account_orders_ui.statuses.updated') }}
  </span>
</div>

{{-- CUSTOMER ORDER COMMAND PANEL --}}
@include('account.orders.partials.order-command-panel')

{{-- TRACKING CARD MOVED INTO ORDER COMMAND PANEL: no duplicate empty block --}}

@include('account.orders.quote', ['order' => $order])

{{-- PROOF --}}
@if($completionProof && in_array($completionProof->status, ['submitted','accepted','disputed']))
<div class="bkb-proof-card fade-up" style="margin-bottom:1rem">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.65rem;flex-wrap:wrap;gap:.5rem">
    <div>
      <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--amber);margin-bottom:.2rem">{{ __('account_orders_ui.proof.eyebrow') }}</div>
      <div style="font-weight:700;font-size:.95rem">{{ __('account_orders_ui.proof_title') }}</div>
    </div>
    @if($completionProof->status==='submitted') <span class="chip chip-amber">{{ __('account_orders_ui.proof.submitted') }}</span>
    @elseif($completionProof->status==='accepted') <span class="chip chip-blue">{{ __('account_orders_ui.proof.accepted') }}</span>
    @else <span class="chip chip-danger">{{ __('account_orders_ui.proof.disputed') }}</span>
    @endif
  </div>
  <p style="margin:0 0 .85rem;background:rgba(0,0,0,.25);border-radius:8px;padding:.65rem .85rem;font-size:.85rem;border-left:3px solid var(--amber)">{{ __('account_orders_ui.proof_received') }}</p>
  @if($completionProof->status==='submitted')
    @if($sv === 'completed')
      <div style="padding:.75rem;border:1px solid var(--green-border);background:var(--green-dim);border-radius:10px;margin-bottom:.75rem;font-size:.82rem">
        {{ __('account_orders_ui.proof.review_truth') }}
      </div>
      <form method="POST" action="{{ route('account.completion-proofs.accept', $completionProof) }}" onsubmit="return confirm(@js(__('account_orders_ui.proof.confirm_prompt')));" style="margin-bottom:.75rem">
        @csrf
        <label for="completion-note" style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem">{{ __('account_orders_ui.proof.note_label') }}</label>
        <textarea id="completion-note" name="note" maxlength="2000" rows="3" class="bkb-input" style="width:100%;box-sizing:border-box;margin-bottom:.5rem" placeholder="{{ __('account_orders_ui.proof.note_placeholder') }}"></textarea>
        <button type="submit" class="btn-primary btn-sm">{{ __('account_orders_ui.proof.accept_action') }}</button>
      </form>
    @else
      <div style="padding:.75rem;border:1px solid var(--line);background:var(--bg3);border-radius:10px;margin-bottom:.75rem;font-size:.82rem;color:var(--muted)">
        {{ __('account_orders_ui.proof.wait_completed') }}
      </div>
    @endif
    <details style="border-top:1px solid var(--line);padding-top:.75rem">
      <summary style="cursor:pointer;color:var(--danger);font-weight:700;font-size:.82rem">{{ __('account_orders_ui.proof.report_problem') }}</summary>
      <form method="POST" action="{{ route('account.completion-proofs.dispute', $completionProof) }}" style="margin-top:.75rem">
        @csrf
        <label for="completion-dispute-reason" style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem">{{ __('account_orders_ui.proof.problem_label') }} <span aria-hidden="true">*</span></label>
        <textarea id="completion-dispute-reason" name="reason" required maxlength="5000" rows="4" class="bkb-input" style="width:100%;box-sizing:border-box;margin-bottom:.5rem" placeholder="{{ __('account_orders_ui.proof.problem_placeholder') }}">{{ old('reason') }}</textarea>
        <p style="color:var(--muted);font-size:.74rem;margin:0 0 .55rem">{{ __('account_orders_ui.proof.dispute_truth') }}</p>
        <button type="submit" class="btn-danger btn-sm">{{ __('account_orders_ui.proof.dispute_action') }}</button>
      </form>
    </details>
  @endif
</div>
@endif

{{-- DETAILS + ACTIONS --}}
<div class="bkb-grid bkb-grid-2 fade-up fade-up-2" style="margin-bottom:1rem;align-items:start">
  <div class="bkb-card">
    <div class="bkb-section-title" style="margin-bottom:.75rem">{{ __('account_orders_ui.detail.title') }}</div>
    <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_orders_ui.detail.service') }}</span><span class="bkb-kv-val">{{ $order->scenario?->title ?? $order->service_scenario_key }}</span></div>
    <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_orders_ui.detail.number') }}</span><span class="bkb-kv-val">{{ $order->order_number }}</span></div>
    <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_orders_ui.detail.created') }}</span><span class="bkb-kv-val">{{ $order->created_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</span></div>
    <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_orders_ui.detail.price') }}</span><span class="bkb-kv-val">{{ $latestQuote?->total ? Illuminate\Support\Number::currency((float)$latestQuote->total, in: 'NOK', locale: app()->getLocale()) : __('account_orders_ui.detail.price_pending') }}</span></div>
    <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_orders_ui.detail.payment') }}</span><span class="bkb-kv-val" style="color:{{ $paymentValue === 'reserved' ? 'var(--green)' : 'var(--muted)' }}">{{ $paymentValue === 'reserved' ? __('account_orders_ui.payment.reserved') : __('account_orders_ui.payment.'.(in_array($paymentValue,['pending','reserved','captured','refunded','refund_pending'],true)?$paymentValue:'unknown')) }}</span></div>
    @if($paymentValue === 'reserved')
    <div style="margin:-.35rem 0 .45rem;color:var(--muted);font-size:.74rem">{{ __('account_orders_ui.payment.reserved_truth') }}</div>
    @endif
    @if($invoice)
    <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_orders_ui.detail.document') }}</span><span class="bkb-kv-val"><a href="{{ route('account.billing.documents.show', $invoice) }}" style="color:var(--green)">{{ $invoice->document_number }}</a></span></div>
    @endif
  </div>
  <div class="bkb-card">
    <div class="bkb-section-title" style="margin-bottom:.75rem">{{ __('account_orders_ui.actions.title') }}</div>
    <div style="display:grid;gap:.4rem">
      <a href="{{ route('public.orders.status', $order->order_number) }}" class="btn-secondary btn-sm" target="_blank">{{ __('account_orders_ui.actions.public_status') }}</a>
      <a href="{{ route('account.support.create', ['order_id'=>$order->id]) }}" class="btn-secondary btn-sm">{{ __('account_orders_ui.actions.support') }}</a>
      @if($invoice)<a href="{{ route('account.billing.documents.show', $invoice) }}" class="btn-secondary btn-sm">{{ __('account_orders_ui.actions.document') }}</a>@endif
      <a href="{{ route('account.orders.index') }}" class="btn-secondary btn-sm">{{ __('account_orders_ui.actions.all_orders') }}</a>
    </div>
  </div>
</div>

@if($sv === 'cancelled')
@php
  $cancellationReason = data_get($order->metadata, 'cancellation.reason')
      ?? data_get($order->metadata, 'cancellation_reason');
@endphp
<section class="bkb-card fade-up fade-up-3" aria-labelledby="cancellation-heading" style="margin-bottom:1rem;border-color:rgba(255,90,112,.24)">
  <div class="bkb-section-title" id="cancellation-heading" style="margin-bottom:.75rem">{{ __('account_order.cancellation.title') }}</div>
  <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_order.cancellation.reason') }}</span><span class="bkb-kv-val">{{ $cancellationReason ?: __('account_order.cancellation.reason_missing') }}</span></div>
  <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_order.cancellation.cancelled_at') }}</span><span class="bkb-kv-val">{{ $order->cancelled_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '—' }}</span></div>
  <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_order.cancellation.payment_consequence') }}</span><span class="bkb-kv-val">{{ __('account_orders_ui.payment.'.(in_array($paymentValue,['pending','reserved','captured','refunded','refund_pending'],true)?$paymentValue:'unknown')) }}</span></div>
  <p style="margin:.65rem 0 0;color:var(--muted);font-size:.76rem">{{ __('account_order.cancellation.provider_note') }}</p>
  <p style="margin:.35rem 0 0;color:var(--muted);font-size:.76rem">{{ __('account_orders_ui.payment_cancelled') }}</p>
</section>
@endif

@if($order->supportTickets->isNotEmpty())
<div class="bkb-card fade-up fade-up-3">
  <div class="bkb-section-header">
    <span class="bkb-section-title">{{ __('account_orders_ui.support_tickets') }}</span>
    <a href="{{ route('account.support.create', ['order_id'=>$order->id]) }}" class="bkb-section-link">{{ __('account_orders_ui.new_support_ticket') }}</a>
  </div>
  @foreach($order->supportTickets as $ticket)
  <a href="{{ route('account.support.show', $ticket) }}" class="bkb-order-row">
    <div class="bkb-order-icon">🎫</div>
    <div class="bkb-order-info">
      <div class="bkb-order-num">{{ $ticket->ticket_number }}</div>
      <div class="bkb-order-desc">{{ str($ticket->subject)->limit(56) }}</div>
    </div>
    <span class="chip chip-muted">{{ __('account_ui.support.status.'.(is_object($ticket->status) ? $ticket->status->value : $ticket->status)) }}</span>
  </a>
  @endforeach
</div>
@endif

@push('scripts')
@if($hasGps)
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function() {
  const API_URL = '{{ route('account.orders.location', $order) }}';

  const TILE_URL = 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png';
  const TILE_ATTR = '&copy; <a href="https://carto.com/">CARTO</a>';
  let map = null, courierMarker = null, accuracyCircle = null;
  function setText(id, text, color) { const el = document.getElementById(id); if (!el) return; el.textContent = text; if (color) el.style.color = color; }
  function initBaseMap(center, zoom = 15) {
    const el = document.getElementById('bkb-command-map');
    if (!el || map || typeof L === 'undefined') return;
    map = L.map(el, { center, zoom, zoomControl: true, attributionControl: false, scrollWheelZoom: false });
    L.tileLayer(TILE_URL, { attribution: TILE_ATTR, maxZoom: 19 }).addTo(map);

    setTimeout(() => map.invalidateSize(true), 100); setTimeout(() => map.invalidateSize(true), 500);
  }
  function ensureCourierMarker(lat, lng, accuracy) {
    const icon = L.divIcon({ className: '', html: `<div class="bkb-courier-map-dot"></div>`, iconSize: [20, 20], iconAnchor: [10, 10] });
    if (!courierMarker) {
      courierMarker = L.marker([lat, lng], { icon }).addTo(map).bindPopup('{{ __('account_order.map.courier_popup') }}');
      accuracyCircle = L.circle([lat, lng], { radius: accuracy || 50, color: '#c8ff00', fillColor: '#c8ff00', fillOpacity: 0.08, weight: 1, opacity: 0.35 }).addTo(map); return;
    }
    courierMarker.setLatLng([lat, lng]); accuracyCircle.setLatLng([lat, lng]); accuracyCircle.setRadius(accuracy || 50);
  }
  function updateMap(lat, lng, accuracy, ageSeconds) {
    initBaseMap([lat, lng], 15); map.panTo([lat, lng], { animate: true, duration: 1 }); ensureCourierMarker(lat, lng, accuracy);
    const loader = document.getElementById('command-map-loading'); if (loader) loader.remove();
    if (ageSeconds < 30) setText('gps-age', '{{ __('account_order.map.updated_now') }}', 'var(--green)');
    else if (ageSeconds < 60) setText('gps-age', '{{ __('account_order.map.updated_seconds') }}'.replace(':seconds', ageSeconds), 'var(--green)');
    else if (ageSeconds < 120) setText('gps-age', '{{ __('account_order.map.updated_minutes') }}'.replace(':minutes', Math.floor(ageSeconds/60)), 'var(--green)');
    else setText('gps-age', '{{ __('account_order.map.stale') }}', 'var(--amber)');
  }
  async function poll() {
    try { const res = await fetch(API_URL, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } }); if (!res.ok) return; const data = await res.json();
      if (data.available && data.latitude && data.longitude) { updateMap(data.latitude, data.longitude, data.accuracy, data.age_seconds ?? 999); return; }
      const loader = document.getElementById('command-map-loading'); if (loader) { const label = loader.querySelector('span:last-child'); if (label) label.textContent = data.reason || '{{ __('account_order.map.no_fake_marker') }}'; }
      setText('gps-age', data.reason || '{{ __('account_order.map.no_fake_marker') }}', 'var(--muted)');
    } catch(e) { console.warn('BiKuBe customer map poll error:', e); }
  }
  poll(); const interval = setInterval(poll, 10000); document.addEventListener('visibilitychange', () => { if (document.hidden) clearInterval(interval); });
})();
</script>
@endif
@endpush
@endsection

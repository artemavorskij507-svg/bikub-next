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
  $msgs = [
    'submitted'   => 'Ваш заказ получен и обрабатывается диспетчером BiKuBe.',
    'accepted'    => 'Заказ принят в работу. Проверяйте подтверждённое назначение ниже.',
    'in_progress' => 'Курьер выполняет ваш заказ.',
    'completed'   => 'Заказ выполнен! Спасибо за использование BiKuBe!',
    'cancelled'   => 'Этот заказ был отменён.',
  ];
  $tlSteps = [
    ['key'=>'submitted',   'label'=>'Принят',    'desc'=>'Заказ получен'],
    ['key'=>'accepted',    'label'=>'Назначен',   'desc'=>'Курьер назначен'],
    ['key'=>'in_progress', 'label'=>'В пути',    'desc'=>'Выполняется'],
    ['key'=>'completed',   'label'=>'Завершён',  'desc'=>'Операционно выполнено'],
  ];
  $hasGps = in_array($sv, ['accepted','in_progress'], true);
  $latestPing = $aa?->assigned_user_id
    ? $order->workerLocationPings()->where('user_id', $aa->assigned_user_id)->latest('created_at')->first()
    : null;
  $pingAge = $latestPing?->created_at ? now()->diffInSeconds($latestPing->created_at) : null;
  $pingFresh = $pingAge !== null && $pingAge < 120;
  $hasGps = $hasGps && $aa && $latestPing && $pingFresh;
  $paymentValue = $order->payment_status?->value ?? $order->payment_status;
  $statusLabel = match($sv) {
    'submitted' => 'Ожидает диспетчера',
    'accepted' => 'Принят в работу',
    'in_progress' => 'Выполняется',
    'completed' => 'Выполнен',
    'cancelled' => 'Отменён',
    default => str($sv)->replace('_',' ')->title(),
  };
  $proofLabel = $completionProof
    ? match($completionProof->status) {
        'submitted' => 'Ожидает подтверждения',
        'accepted' => 'Принято',
        'disputed' => 'Оспорено',
        default => str($completionProof->status)->replace('_',' ')->title(),
      }
    : null;
  $workerTruth = match (true) {
    $sv === 'submitted' && ! $aa => 'Курьер ещё не назначен',
    in_array($sv, ['accepted', 'in_progress'], true) && $aa => $aa->status === 'accepted' ? 'Курьер принял заказ' : 'Курьер назначен',
    in_array($sv, ['accepted', 'in_progress'], true) => 'Курьер ещё не назначен',
    $sv === 'completed' && $proofWorkerId => 'Курьерская часть завершена — proof принят от назначенного курьера',
    $sv === 'completed' => 'Работа завершена — активное назначение закрыто',
    $sv === 'cancelled' => 'Заказ отменён — активного назначения нет',
    $lastAssignment => 'Назначение закрыто — статус '.$lastAssignment->status,
    default => 'Активное назначение отсутствует',
  };
  $trackingTruth = match (true) {
    ! $hasGps => $sv === 'completed' ? 'Трекинг закрыт — заказ выполнен' : 'Трекинг недоступен — ждём назначения/старта',
    ! $aa => 'Трекинг недоступен — нет активного назначения',
    ! $latestPing => 'Трекинг недоступен — нет реального GPS ping',
    $pingFresh => 'Локация курьера доступна — свежий GPS ping назначенного курьера',
    default => 'Последняя локация устарела — показан только последний реальный ping',
  };
  $proofTruth = $completionProof
    ? str($completionProof->status)->replace('_',' ')->title()
    : ($sv === 'completed' ? 'Proof не найден в аккаунте' : 'Proof ожидается после выполнения');
  $confirmationTruth = $completionProof
    ? match($completionProof->status) {
        'submitted' => 'Требуется подтверждение или dispute',
        'accepted' => 'Клиентское подтверждение принято',
        'disputed' => 'Открыт спор / support flow',
        default => str($completionProof->status)->replace('_',' ')->title(),
      }
    : 'Действие клиента пока не требуется';
@endphp

<nav class="bkb-breadcrumbs">
  <a href="{{ route('account.dashboard') }}">Аккаунт</a><span>/</span>
  <a href="{{ route('account.orders.index') }}">Заказы</a><span>/</span>
  <span>{{ $order->order_number }}</span>
</nav>

<div class="bkb-page-header fade-up">
  <div>
    <h1 class="bkb-page-title">{{ $order->order_number }}</h1>
    <p class="bkb-page-sub">{{ $order->scenario?->title ?? $order->service_scenario_key }}</p>
  </div>
  <span class="chip {{ $cc }}" style="font-size:.85rem;padding:.3rem .85rem">
    {{ $statusLabel ?? str($sv)->replace('_',' ')->title() }}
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
      <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--amber);margin-bottom:.2rem">Подтверждение доставки</div>
      <div style="font-weight:700;font-size:.95rem">Proof-запись получена</div>
    </div>
    @if($completionProof->status==='submitted') <span class="chip chip-amber">Ожидает проверки</span>
    @elseif($completionProof->status==='accepted') <span class="chip chip-blue">Подтверждено ✓</span>
    @else <span class="chip chip-danger">Оспорено</span>
    @endif
  </div>
  <p style="margin:0 0 .85rem;background:rgba(0,0,0,.25);border-radius:8px;padding:.65rem .85rem;font-size:.85rem;border-left:3px solid var(--amber)">Подтверждение сохранено в заказе. Внутренние worker/audit данные не показываются в клиентском ЛК.</p>
  @if($completionProof->status==='submitted')
    @if($sv === 'completed')
      <div style="padding:.75rem;border:1px solid var(--green-border);background:var(--green-dim);border-radius:10px;margin-bottom:.75rem;font-size:.82rem">
        Исполнитель отметил работу завершённой. Проверьте результат перед подтверждением. Подтверждение не означает автоматическое списание, возврат или выплату.
      </div>
      <form method="POST" action="{{ route('account.completion-proofs.accept', $completionProof) }}" onsubmit="return confirm('Подтвердить, что работа действительно выполнена? Это действие будет записано в истории заказа.');" style="margin-bottom:.75rem">
        @csrf
        <label for="completion-note" style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem">Комментарий к подтверждению (необязательно)</label>
        <textarea id="completion-note" name="note" maxlength="2000" rows="3" class="bkb-input" style="width:100%;box-sizing:border-box;margin-bottom:.5rem" placeholder="Добавьте комментарий, если нужно"></textarea>
        <button type="submit" class="btn-primary btn-sm">✓ Подтвердить выполнение</button>
      </form>
    @else
      <div style="padding:.75rem;border:1px solid var(--line);background:var(--bg3);border-radius:10px;margin-bottom:.75rem;font-size:.82rem;color:var(--muted)">
        Proof получен. Подтверждение станет доступно после того, как исполнитель или оператор завершит operational stage заказа.
      </div>
    @endif
    <details style="border-top:1px solid var(--line);padding-top:.75rem">
      <summary style="cursor:pointer;color:var(--danger);font-weight:700;font-size:.82rem">Сообщить о проблеме с выполнением</summary>
      <form method="POST" action="{{ route('account.completion-proofs.dispute', $completionProof) }}" style="margin-top:.75rem">
        @csrf
        <label for="completion-dispute-reason" style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem">Что произошло? <span aria-hidden="true">*</span></label>
        <textarea id="completion-dispute-reason" name="reason" required maxlength="5000" rows="4" class="bkb-input" style="width:100%;box-sizing:border-box;margin-bottom:.5rem" placeholder="Опишите проблему, чтобы поддержка могла проверить заказ">{{ old('reason') }}</textarea>
        <p style="color:var(--muted);font-size:.74rem;margin:0 0 .55rem">Будет создано обращение в поддержку. Возврат или изменение оплаты не выполняются автоматически.</p>
        <button type="submit" class="btn-danger btn-sm">⚠ Открыть спор</button>
      </form>
    </details>
  @endif
</div>
@endif

{{-- DETAILS + ACTIONS --}}
<div class="bkb-grid bkb-grid-2 fade-up fade-up-2" style="margin-bottom:1rem;align-items:start">
  <div class="bkb-card">
    <div class="bkb-section-title" style="margin-bottom:.75rem">Детали заказа</div>
    <div class="bkb-kv"><span class="bkb-kv-key">Услуга</span><span class="bkb-kv-val">{{ $order->scenario?->title ?? $order->service_scenario_key }}</span></div>
    <div class="bkb-kv"><span class="bkb-kv-key">Номер</span><span class="bkb-kv-val">{{ $order->order_number }}</span></div>
    <div class="bkb-kv"><span class="bkb-kv-key">Создан</span><span class="bkb-kv-val">{{ $order->created_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</span></div>
    <div class="bkb-kv"><span class="bkb-kv-key">Стоимость</span><span class="bkb-kv-val">{{ $latestQuote?->total ? Illuminate\Support\Number::currency((float)$latestQuote->total, in: 'NOK', locale: app()->getLocale()) : 'По согласованию' }}</span></div>
    <div class="bkb-kv"><span class="bkb-kv-key">Оплата</span><span class="bkb-kv-val" style="color:{{ $paymentValue === 'reserved' ? 'var(--green)' : 'var(--muted)' }}">{{ $paymentValue === 'reserved' ? '✓ Зарезервировано — списание только после проверки' : str($paymentValue ?? 'В ожидании')->replace('_',' ')->title() }}</span></div>
    @if($paymentValue === 'reserved')
    <div style="margin:-.35rem 0 .45rem;color:var(--muted);font-size:.74rem">Средства только зарезервированы, не списаны. Списание выполняется отдельно после проверки BiKuBe.</div>
    @endif
    @if($invoice)
    <div class="bkb-kv"><span class="bkb-kv-key">Счёт</span><span class="bkb-kv-val"><a href="{{ route('account.billing.documents.show', $invoice) }}" style="color:var(--green)">{{ $invoice->document_number }}</a></span></div>
    @endif
  </div>
  <div class="bkb-card">
    <div class="bkb-section-title" style="margin-bottom:.75rem">Действия</div>
    <div style="display:grid;gap:.4rem">
      <a href="{{ route('public.orders.status', $order->order_number) }}" class="btn-secondary btn-sm" target="_blank">🔗 Публичный статус</a>
      <a href="{{ route('account.support.create', ['order_id'=>$order->id]) }}" class="btn-secondary btn-sm">🛟 Написать в поддержку</a>
      @if($invoice)<a href="{{ route('account.billing.documents.show', $invoice) }}" class="btn-secondary btn-sm">📄 Посмотреть счёт</a>@endif
      <a href="{{ route('account.orders.index') }}" class="btn-secondary btn-sm">← Все заказы</a>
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
  <div class="bkb-kv"><span class="bkb-kv-key">{{ __('account_order.cancellation.payment_consequence') }}</span><span class="bkb-kv-val">{{ str($paymentValue ?? 'pending')->replace('_',' ')->title() }}</span></div>
  <p style="margin:.65rem 0 0;color:var(--muted);font-size:.76rem">{{ __('account_order.cancellation.provider_note') }}</p>
</section>
@endif

@if($order->supportTickets->isNotEmpty())
<div class="bkb-card fade-up fade-up-3">
  <div class="bkb-section-header">
    <span class="bkb-section-title">Тикеты поддержки</span>
    <a href="{{ route('account.support.create', ['order_id'=>$order->id]) }}" class="bkb-section-link">+ Новый тикет</a>
  </div>
  @foreach($order->supportTickets as $ticket)
  <a href="{{ route('account.support.show', $ticket) }}" class="bkb-order-row">
    <div class="bkb-order-icon">🎫</div>
    <div class="bkb-order-info">
      <div class="bkb-order-num">{{ $ticket->ticket_number }}</div>
      <div class="bkb-order-desc">{{ str($ticket->subject)->limit(56) }}</div>
    </div>
    <span class="chip chip-muted">{{ str($ticket->status)->replace('_',' ')->title() }}</span>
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
  const fallbackCenter = [68.4385, 17.4273];
  const TILE_URL = 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png';
  const TILE_ATTR = '&copy; <a href="https://carto.com/">CARTO</a>';
  let map = null, courierMarker = null, accuracyCircle = null;
  function setText(id, text, color) { const el = document.getElementById(id); if (!el) return; el.textContent = text; if (color) el.style.color = color; }
  function initBaseMap(center = fallbackCenter, zoom = 13) {
    const el = document.getElementById('bkb-command-map');
    if (!el || map || typeof L === 'undefined') return;
    map = L.map(el, { center, zoom, zoomControl: true, attributionControl: false, scrollWheelZoom: false });
    L.tileLayer(TILE_URL, { attribution: TILE_ATTR, maxZoom: 19 }).addTo(map);
    L.circleMarker(fallbackCenter, { radius: 8, color: '#c8ff00', fillColor: '#c8ff00', fillOpacity: 0.18, weight: 2 }).addTo(map).bindPopup('{{ __('account_order.map.city_anchor') }}');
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
    initBaseMap();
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

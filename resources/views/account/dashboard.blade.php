@extends('layouts.account-shell')
@section('title', 'Обзор')
@section('content')
@php
  $userName       = auth()->user()?->name ?? 'Пользователь';
  $firstName      = explode(' ', $userName)[0];
  $activeOrder    = $orders->firstWhere(fn($o) => !in_array($o->status->value, ['completed','cancelled']));
  $proof          = $activeOrder?->completionProofs->first();
  $activeCount    = $orders->filter(fn($o) => !in_array($o->status->value, ['completed','cancelled']))->count();
  $completedCount = $orders->filter(fn($o) => $o->status->value === 'completed')->count();
  $openTickets    = $tickets->whereNotIn('status', ['resolved','closed'])->count();
  $issuedDocs     = $documents->where('status','issued');
  $totalNOK       = number_format((float)$issuedDocs->sum('total_amount'), 0);
  $statusSteps    = ['submitted'=>0,'accepted'=>1,'in_progress'=>2,'completed'=>3];
  $currentStep    = $activeOrder ? ($statusSteps[$activeOrder->status->value] ?? 0) : -1;
  $activeVal      = $activeOrder?->status->value ?? '';
  $chipClass = match($activeVal) {
    'in_progress' => 'chip-green',
    'accepted'    => 'chip-blue',
    'completed'   => 'chip-blue',
    'cancelled'   => 'chip-danger',
    default       => 'chip-amber'
  };
@endphp

{{-- PROOF BANNER --}}
@if($proof && $proof->status === 'submitted')
<div class="bkb-card fade-up" style="border-color:rgba(245,189,84,.4);background:rgba(245,189,84,.06);margin-bottom:1rem;display:flex;align-items:center;gap:.85rem;flex-wrap:wrap">
  <span style="font-size:1.2rem">⚠️</span>
  <div style="flex:1">
    <div style="font-weight:700;font-size:.9rem">Требуется действие — Курьер отправил подтверждение доставки</div>
    <div style="color:var(--muted);font-size:.78rem;margin-top:.15rem">Просмотрите и подтвердите или оспорьте выполнение.</div>
  </div>
  <a href="{{ route('account.orders.show', $activeOrder) }}" class="btn-primary btn-sm">Проверить →</a>
</div>
@endif

{{-- HERO BANNER --}}
<div class="bkb-hero bkb-hero-compact fade-up" style="margin-bottom:1.25rem">
  <div class="bkb-hero-bg" style="background-image:url('{{ asset('images/lk/hero-narvik.jpg') }}');background-size:cover;background-position:center 40%;"></div>
  <div class="bkb-hero-aurora"></div>
  {{-- Real Narvik photo + CSS aurora only. No decorative fake SVG scenery. --}}
  {{-- Water reflection --}}
  <div style="position:absolute;bottom:0;left:0;right:0;height:35px;background:linear-gradient(to top,rgba(0,40,80,.8),transparent);z-index:1;filter:blur(1px)"></div>
  <div class="bkb-hero-content">
    <h1 class="bkb-hero-greeting">Здравствуйте, {{ $firstName }}!</h1>
    <p class="bkb-hero-sub">Ваши заказы, документы и поддержка — в одном месте. Адрес в Narvik kommune не означает автоматическую доступность услуги: каждый запрос проверяется отдельно.</p>
    <div class="bkb-hero-actions">
      <a href="/" class="btn-primary">+ Новый заказ</a>
      @if($activeOrder)
        <a href="{{ route('account.orders.show', $activeOrder) }}" class="btn-secondary">Отследить заказ →</a>
      @else
        <a href="{{ route('account.orders.index') }}" class="btn-secondary">Мои заказы →</a>
      @endif
      <a href="{{ route('account.support.create') }}" class="btn-secondary">Поддержка</a>
    </div>
  </div>
</div>

{{-- MAIN CONTENT GRID: left wide + right narrow --}}
<div style="display:grid;grid-template-columns:1fr 320px;gap:1rem;align-items:start" class="fade-up fade-up-1">

  {{-- LEFT COLUMN --}}
  <div style="display:grid;gap:1rem">

    {{-- ACTIVE ORDER CARD --}}
    @if($activeOrder)
    <div class="bkb-card bkb-card-green">
      <div class="bkb-section-header" style="margin-bottom:.6rem">
        <span class="bkb-section-title">Активный заказ</span>
        <span class="chip {{ $chipClass }}">
          <span class="chip-dot"></span>
          {{ str($activeVal)->replace('_',' ')->title() }}
        </span>
      </div>
      <div style="font-size:1.05rem;font-weight:700;margin-bottom:.2rem">{{ $activeOrder->scenario?->title ?? 'Заказ' }}</div>
      <div style="color:var(--muted);font-size:.82rem;margin-bottom:1rem">{{ $activeOrder->order_number }}</div>

      {{-- Honest tracking readiness: no fake map, ETA, route, or movement on dashboard --}}
      <div class="bkb-map-placeholder" style="min-height:128px;margin-bottom:1rem;display:grid;place-items:center;padding:1rem;text-align:center">
        <div>
          <div style="font-size:1.5rem;margin-bottom:.35rem">🛰️</div>
          <div style="font-weight:800;margin-bottom:.2rem">Tracking truth</div>
          <div style="color:var(--muted);font-size:.8rem;max-width:420px">
            Live worker GPS appears only on the order detail page after a real assigned-worker ping. No fake route, ETA, or movement is shown here.
          </div>
        </div>
      </div>

      {{-- Timeline --}}
      <div class="bkb-timeline" style="margin-bottom:1rem">
        @php
          $tlSteps = [
            ['key'=>'submitted',   'label'=>'Принят',    'time'=>$activeOrder->created_at?->format('H:i')],
            ['key'=>'accepted',    'label'=>'Сбор',      'time'=>null],
            ['key'=>'in_progress', 'label'=>'В пути',    'time'=>null],
            ['key'=>'completed',   'label'=>'На месте',  'time'=>null],
          ];
        @endphp
        @foreach($tlSteps as $i => $tlStep)
          @php
            $sn = $statusSteps[$tlStep['key']] ?? 99;
            $sc = $sn < $currentStep ? 'done' : ($sn === $currentStep ? 'active' : 'pending');
          @endphp
          <div class="bkb-tl-step {{ $sc }}">
            <div class="bkb-tl-dot">{{ $sc === 'done' ? '✓' : ($sc === 'active' ? '●' : ($i+1)) }}</div>
            <div class="bkb-tl-label">{{ $tlStep['label'] }}</div>
            @if($tlStep['time'])<div class="bkb-tl-time">{{ $tlStep['time'] }}</div>@endif
          </div>
        @endforeach
      </div>

      <div style="display:flex;gap:.5rem;flex-wrap:wrap">
        <a href="{{ route('account.orders.show', $activeOrder) }}" class="btn-primary btn-sm">Открыть детали</a>
        <a href="{{ route('public.orders.status', $activeOrder->order_number) }}" class="btn-secondary btn-sm" target="_blank">Публичный статус</a>
      </div>
    </div>
    @else
    <div class="bkb-card" style="text-align:center;padding:2rem">
      <img src="{{ asset('images/lk/empty-orders.jpg') }}" alt="" style="width:80px;height:80px;object-fit:cover;border-radius:var(--radius-sm);margin-bottom:.75rem;opacity:.7">
      <div style="font-weight:700;margin-bottom:.35rem">Нет активных заказов</div>
      <div style="color:var(--muted);font-size:.85rem;margin-bottom:1rem">Закажите доставку или услугу прямо сейчас.</div>
      <a href="/" class="btn-primary">+ Новый заказ</a>
    </div>
    @endif

    {{-- STATS ROW --}}
    <div class="bkb-grid bkb-grid-3">
      <div class="bkb-stat">
        <div class="bkb-stat-icon bkb-stat-icon-green"><svg viewBox="0 0 24 24" width="20" height="20"><use href="#i-truck"/></svg></div>
        <div>
          <div class="bkb-stat-value" data-count="{{ $activeCount }}">{{ $activeCount }}</div>
          <div class="bkb-stat-label">Активные заказы</div>
          <div class="bkb-stat-sub">В работе сейчас</div>
        </div>
      </div>
      <div class="bkb-stat">
        <div class="bkb-stat-icon bkb-stat-icon-blue"><svg viewBox="0 0 24 24" width="20" height="20"><use href="#i-orders"/></svg></div>
        <div>
          <div class="bkb-stat-value" data-count="{{ $completedCount }}">{{ $completedCount }}</div>
          <div class="bkb-stat-label">Завершённые</div>
          <div class="bkb-stat-sub">За всё время</div>
        </div>
      </div>
      <div class="bkb-stat">
        <div class="bkb-stat-icon bkb-stat-icon-amber"><svg viewBox="0 0 24 24" width="20" height="20"><use href="#i-home"/></svg></div>
        <div>
          <div class="bkb-stat-value" data-count="{{ $orders->count() }}">{{ $orders->count() }}</div>
          <div class="bkb-stat-label">Всего заказов</div>
          <div class="bkb-stat-sub">За всё время</div>
        </div>
      </div>
    </div>

    {{-- BOTTOM 2-COL: Recent Orders + Notifications --}}
    <div class="bkb-grid bkb-grid-2">

      {{-- Recent Orders --}}
      <div class="bkb-card">
        <div class="bkb-section-header">
          <span class="bkb-section-title">Недавние заказы</span>
          <a href="{{ route('account.orders.index') }}" class="bkb-section-link">Все заказы →</a>
        </div>
        @forelse($orders->take(4) as $o)
          @php
            $sv = $o->status->value;
            $cc = match($sv) { 'completed'=>'chip-blue','cancelled'=>'chip-danger','in_progress'=>'chip-green',default=>'chip-amber' };
            $ico = match(true) { str_contains($o->service_scenario_key??'','food') => '🍔', str_contains($o->service_scenario_key??'','move') => '📦', str_contains($o->service_scenario_key??'','errand') => '🤝', default => '🚚' };
          @endphp
          <a href="{{ route('account.orders.show', $o) }}" class="bkb-order-row">
            <div class="bkb-order-icon">{{ $ico }}</div>
            <div class="bkb-order-info">
              <div class="bkb-order-num">{{ $o->order_number }}</div>
              <div class="bkb-order-desc">{{ $o->scenario?->title ?? $o->service_scenario_key }}</div>
            </div>
            <div class="bkb-order-meta">
              <span class="chip {{ $cc }}">{{ str($sv)->replace('_',' ')->title() }}</span>
              <div class="bkb-order-time">{{ $o->created_at?->diffForHumans() }}</div>
            </div>
          </a>
        @empty
          <p style="color:var(--muted);font-size:.82rem;margin:0">Нет заказов.</p>
        @endforelse
      </div>

      {{-- Notifications --}}
      <div class="bkb-card">
        <div class="bkb-section-header">
          <span class="bkb-section-title">Уведомления</span>
          <a href="{{ route('account.support.index') }}" class="bkb-section-link">Показать все</a>
        </div>
        @if($activeOrder)
        <div class="bkb-notif-row">
          <div class="bkb-notif-dot"></div>
          <div>
            <p class="bkb-notif-title">Заказ {{ $activeOrder->order_number }} в работе 🚗</p>
            <p class="bkb-notif-body">Статус: {{ str($activeVal)->replace('_',' ')->title() }}</p>
            <div class="bkb-notif-time">{{ $activeOrder->updated_at?->diffForHumans() }}</div>
          </div>
        </div>
        @endif
        @foreach($tickets->take(3) as $ticket)
        <div class="bkb-notif-row">
          <div class="bkb-notif-dot {{ $ticket->status === 'resolved' ? 'read' : '' }}"></div>
          <div>
            <p class="bkb-notif-title">{{ $ticket->ticket_number }}: {{ str($ticket->subject)->limit(40) }}</p>
            <p class="bkb-notif-body">{{ str($ticket->status)->replace('_',' ')->title() }}</p>
            <div class="bkb-notif-time">{{ $ticket->last_message_at?->diffForHumans() }}</div>
          </div>
        </div>
        @endforeach
        @if($tickets->isEmpty() && !$activeOrder)
        <p style="color:var(--muted);font-size:.82rem;margin:0">Нет уведомлений.</p>
        @endif
      </div>

    </div>{{-- /2col --}}

    {{-- Payments + Premium --}}
    <div class="bkb-grid bkb-grid-2">

      {{-- Recent Payments --}}
      <div class="bkb-card">
        <div class="bkb-section-header">
          <span class="bkb-section-title">Последние платежи</span>
          <a href="{{ route('account.billing.index') }}" class="bkb-section-link">История платежей</a>
        </div>
        @forelse($documents->take(3) as $d)
        <div class="bkb-pay-row">
          <div>
            <div style="font-weight:600;font-size:.82rem">{{ $d->document_number }}</div>
            <div class="bkb-pay-sub">{{ $d->order?->order_number ?? 'Без заказа' }}</div>
          </div>
          <div style="text-align:right">
            <div class="bkb-pay-amount" style="color:var(--green)">~{{ number_format((float)$d->total_amount, 0) }} kr</div>
            <div class="bkb-pay-sub">{{ $d->issued_at?->format('d M') }}</div>
          </div>
        </div>
        @empty
        <p style="color:var(--muted);font-size:.82rem;margin:0">Платежей пока нет.</p>
        @endforelse
      </div>

      {{-- Service quality banner — real product promise, no fake Premium plan --}}
      <div class="bkb-premium bkb-service-promise">
        <div class="bkb-premium-icon">✦</div>
        <div style="flex:1">
          <div class="bkb-premium-title">BiKuBe Client OS</div>
          <div class="bkb-premium-text">Заказ, подтверждение выполнения и поддержка — в одном защищённом кабинете.</div>
        </div>
        <a href="{{ route('account.orders.index') }}" class="btn-primary btn-sm">Открыть OS</a>
      </div>

    </div>

  </div>{{-- /left column --}}

  {{-- RIGHT COLUMN --}}
  <div style="display:grid;gap:1rem">

    {{-- Order Tracking / Quick Info --}}
    @if($activeOrder)
    <div class="bkb-card bkb-card-green">
      <div class="bkb-section-title" style="margin-bottom:.75rem">Отслеживание заказа</div>
      <div style="display:grid;gap:.5rem;margin-bottom:.75rem">
        <div style="padding:.7rem;background:var(--bg3);border-radius:var(--radius-sm)">
          <div style="font-size:.78rem;font-weight:800;color:var(--green);margin-bottom:.2rem">No fake ETA / route</div>
          <div style="font-size:.75rem;color:var(--muted)">Open order details to see whether real worker GPS is available, stale, or unavailable.</div>
        </div>
      </div>
      <a href="{{ route('account.orders.show', $activeOrder) }}" class="btn-secondary btn-sm" style="width:100%;justify-content:center">Открыть детали →</a>
    </div>
    @endif

    {{-- Quick Actions — only launch-safe customer flows, no fake connected services --}}
    <div class="bkb-card bkb-action-dock">
      <div class="bkb-section-title" style="margin-bottom:.75rem">Быстрый доступ</div>
      <div class="bkb-quick-grid">
        <a href="/services/delivery/request" class="bkb-quick-item"><span class="bkb-quick-icon"><svg viewBox="0 0 24 24" width="20" height="20"><use href="#i-truck"/></svg></span>Доставка</a>
        <a href="{{ route('account.orders.index') }}" class="bkb-quick-item"><span class="bkb-quick-icon"><svg viewBox="0 0 24 24" width="20" height="20"><use href="#i-orders"/></svg></span>Мои заказы</a>
        <a href="{{ route('account.billing.index') }}" class="bkb-quick-item"><span class="bkb-quick-icon"><svg viewBox="0 0 24 24" width="20" height="20"><use href="#i-card"/></svg></span>Платежи</a>
        <a href="{{ route('account.support.create') }}" class="bkb-quick-item"><span class="bkb-quick-icon"><svg viewBox="0 0 24 24" width="20" height="20"><use href="#i-support"/></svg></span>Проблема</a>
        <a href="{{ route('account.support.index') }}" class="bkb-quick-item"><span class="bkb-quick-icon"><svg viewBox="0 0 24 24" width="20" height="20"><use href="#i-bell"/></svg></span>Поддержка</a>
        <a href="{{ route('account.dashboard') }}" class="bkb-quick-item"><span class="bkb-quick-icon"><svg viewBox="0 0 24 24" width="20" height="20"><use href="#i-lock"/></svg></span>Аккаунт</a>
      </div>
    </div>

    {{-- Account trust state — no demo saved addresses --}}
    <div class="bkb-card bkb-trust-card">
      <div class="bkb-section-header">
        <span class="bkb-section-title">Защита аккаунта</span>
        <span class="chip chip-green"><span class="chip-dot"></span> Auth required</span>
      </div>
      <div class="bkb-truth-row"><span>🔐</span><div><b>Личный кабинет закрыт авторизацией</b><small>Заказы и GPS доступны только владельцу заказа.</small></div></div>
      <div class="bkb-truth-row"><span>🛰️</span><div><b>No fake tracking</b><small>Live GPS появляется только из реального WorkerLocationPing.</small></div></div>
      <div class="bkb-truth-row"><span>💳</span><div><b>Оплата резервируется, не списывается сразу</b><small>Списание выполняется отдельно после проверки BiKuBe.</small></div></div>
    </div>

    {{-- Support — real account support actions only --}}
    <div class="bkb-card bkb-support-widget">
      <div class="bkb-section-title" style="margin-bottom:.75rem">Поддержка</div>
      <div class="bkb-truth-row" style="padding-top:0">
        <span>🛟</span>
        <div>
          <b>Report problem</b>
          <small>Создайте тикет по заказу или аккаунту. BiKuBe покажет статус обращения в кабинете.</small>
        </div>
      </div>
      <div style="display:grid;gap:.5rem;margin-top:.75rem">
        <a href="{{ route('account.support.create') }}" class="btn-secondary btn-sm" style="justify-content:center;gap:.5rem">Создать обращение</a>
        <a href="{{ route('account.support.index') }}" class="btn-secondary btn-sm" style="justify-content:center;gap:.5rem">Мои обращения</a>
      </div>
    </div>

  </div>{{-- /right column --}}

</div>{{-- /main grid --}}

@push('scripts')
<script>
document.querySelectorAll('[data-count]').forEach(el => {
  const t = parseInt(el.dataset.count); if (!t) return;
  let c = 0, s = Math.ceil(t/20);
  const timer = setInterval(() => { c = Math.min(c+s,t); el.textContent=c; if(c>=t) clearInterval(timer); }, 40);
});
</script>
@endpush
@endsection

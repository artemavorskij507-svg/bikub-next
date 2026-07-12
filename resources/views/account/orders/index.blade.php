@extends('layouts.account-shell')
@section('title', __('account_orders_ui.title'))
@section('content')

<nav class="bkb-breadcrumbs">
  <a href="{{ route('account.dashboard') }}">Аккаунт</a>
  <span>/</span><span>Заказы</span>
</nav>

<div class="bkb-page-header">
  <div>
    <h1 class="bkb-page-title">{{ __('account_orders_ui.title') }}</h1>
    <p class="bkb-page-sub">{{ __('account_orders_ui.subtitle') }}</p>
  </div>
  <a href="/" class="btn-primary">➕ Новый заказ</a>
</div>

<div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.25rem;flex-wrap:wrap">
  <div class="bkb-filter-tabs" role="group" aria-label="Фильтр заказов">
    <button type="button" class="bkb-filter-tab active" data-filter="all" aria-pressed="true">Все</button>
    <button type="button" class="bkb-filter-tab" data-filter="active" aria-pressed="false">Активные</button>
    <button type="button" class="bkb-filter-tab" data-filter="completed" aria-pressed="false">Выполненные</button>
    <button type="button" class="bkb-filter-tab" data-filter="cancelled" aria-pressed="false">Отменённые</button>
    <button type="button" class="bkb-filter-tab" data-filter="disputed" aria-pressed="false">Оспоренные</button>
  </div>
  <div class="bkb-search" style="margin-left:auto;max-width:260px">
    <span class="bkb-search-icon" style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:var(--muted)">🔍</span>
    <label for="order-search" class="sr-only">Поиск по заказам</label>
    <input id="order-search" class="bkb-input bkb-search-field" type="search" placeholder="Номер или услуга…" style="padding-left:2.1rem">
  </div>
</div>

<div id="orders-list" style="display:grid;gap:.65rem">
@forelse($orders as $order)
  @php
    $sv = $order->status->value;
    $isActive = !in_array($sv, ['completed','cancelled']);
    $isDisputed = $order->completionProofs->contains(fn ($proof) => $proof->status === 'disputed');
    $fg = $isDisputed ? 'disputed' : ($isActive ? 'active' : $sv);
    $cc = match($sv) { 'completed'=>'chip-blue','cancelled'=>'chip-danger','in_progress'=>'chip-green',default=>'chip-amber' };
    $sp = ['submitted'=>0,'accepted'=>1,'in_progress'=>2,'completed'=>3];
    $cs = $sp[$sv] ?? 0;
    $pct = min(100, ($cs/3)*100);
    $assignment = $order->dispatchAssignments->whereIn('status',['assigned','accepted'])->first();
    $manualQuote = $order->latestPriceQuote();
    $evTypes = $order->dispatchEvents->pluck('event_type')->all();
    $opsCopy = in_array('worker.started',$evTypes) ? 'Выполняется' : ($assignment ? ($assignment->status==='accepted' ? 'Исполнитель принял назначение' : 'Исполнитель назначен') : 'Назначение ожидается');
    $statusCopy = match($sv) { 'submitted'=>'Ожидает проверки','accepted'=>'Принят в работу','in_progress'=>'Выполняется','completed'=>'Выполнен','cancelled'=>'Отменён',default=>'Статус обновляется' };
    $nextAction = match(true) { $isDisputed=>'Следите за обращением в поддержку', $sv==='submitted'=>'Ожидайте проверки запроса', $sv==='accepted'=>'Проверяйте назначение и подтверждённые обновления', $sv==='in_progress'=>'Следите за подтверждённым ходом выполнения', $sv==='completed'=>'Проверьте подтверждение и результат', $sv==='cancelled'=>'Проверьте причину и последствия для оплаты', default=>'Откройте заказ' };
    $ico = match(true) { str_contains($order->service_scenario_key??'','food')=>'🍔', str_contains($order->service_scenario_key??'','move')=>'📦', str_contains($order->service_scenario_key??'','errand')=>'🤝', default=>'🚚' };
  @endphp
  <article class="bkb-card order-card" data-filter-group="{{ $fg }}"
           style="position:relative;overflow:hidden;padding:1rem">
    @if($isActive)
    <div style="position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--green),var(--blue))"></div>
    @endif
    <a href="{{ route('account.orders.show', $order) }}" style="text-decoration:none;color:inherit;display:block">
      <div style="display:flex;align-items:center;gap:.85rem;flex-wrap:wrap">
        <div style="width:44px;height:44px;border-radius:12px;background:var(--bg3);border:1px solid var(--line);display:grid;place-items:center;font-size:1.2rem;flex-shrink:0">{{ $ico }}</div>
        <div style="flex:1;min-width:180px">
          <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.2rem">
            <strong style="font-size:.95rem">{{ $order->order_number }}</strong>
            <span class="chip {{ $isDisputed ? 'chip-danger' : $cc }}">{{ $isDisputed ? 'Оспорен' : $statusCopy }}</span>
          </div>
          <div style="color:var(--muted);font-size:.8rem">{{ $order->scenario?->title ?? $order->service_scenario_key }} · {{ $order->created_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}</div>
          @if($isActive)<div style="color:var(--green);font-size:.75rem;font-weight:600;margin-top:.15rem">{{ $opsCopy }}</div>@endif
          <div style="color:var(--muted);font-size:.72rem;margin-top:.18rem"><strong>{{ __('account_orders_ui.next_action') }}:</strong> {{ $nextAction }}</div>
          @if($order->supportTickets->isNotEmpty())
          <div style="color:var(--blue);font-size:.72rem;margin-top:.18rem">{{ __('account_orders_ui.support') }}: {{ $order->supportTickets->count() }}</div>
          @endif
          @if($manualQuote?->status === 'quote_prepared')
          <div style="color:var(--amber);font-size:.74rem;font-weight:700;margin-top:.18rem">{{ __('account_ui.orders.quote_ready', ['amount' => number_format((float) $manualQuote->total, 2), 'currency' => $manualQuote->currency]) }}</div>
          @elseif($manualQuote?->status === 'quote_accepted')
          <div style="color:var(--blue);font-size:.74rem;font-weight:700;margin-top:.18rem">{{ __('account_ui.orders.quote_accepted') }}</div>
          @elseif($manualQuote?->status === 'quote_declined')
          <div style="color:var(--danger);font-size:.74rem;font-weight:700;margin-top:.18rem">{{ __('account_ui.orders.quote_declined') }}</div>
          @endif
        </div>
        <div style="text-align:right;flex-shrink:0">
          <div style="font-weight:700;font-size:.88rem">{{ $order->priceQuotes->first() ? number_format((float)$order->priceQuotes->first()->total_nok,0).' kr' : '—' }}</div>
          <div style="font-size:.75rem;color:var(--muted);margin-top:.2rem">{{ $order->created_at?->locale(app()->getLocale())->diffForHumans() }}</div>
        </div>
        <span style="color:var(--muted);font-size:1.1rem;flex-shrink:0">›</span>
      </div>
      @if($isActive)
      <div style="margin-top:.75rem">
        <div style="height:3px;background:var(--line);border-radius:999px;overflow:hidden">
          <div style="height:100%;width:{{ $pct }}%;background:linear-gradient(90deg,var(--green),var(--blue));border-radius:999px"></div>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:.25rem">
          @foreach(['Принят','Назначен','В пути','Выполнен'] as $i=>$lbl)
          <span style="font-size:.58rem;color:{{ $i<=$cs?'var(--green)':'var(--muted2)' }};font-weight:700">{{ $lbl }}</span>
          @endforeach
        </div>
      </div>
      @endif
    </a>
  </article>
@empty
  <div class="bkb-empty bkb-card">
    <div class="bkb-empty-icon">📦</div>
    <h2>Заказов пока нет</h2>
    <p>Закажите доставку или услугу через BiKuBe.</p>
    <a href="/" class="btn-primary">Выбрать услугу</a>
  </div>
@endforelse
</div>

<div id="orders-empty" style="display:none" class="bkb-empty bkb-card">
  <div class="bkb-empty-icon">🔍</div>
  <h2>Заказы не найдены</h2>
  <p>Попробуйте другой фильтр или поисковый запрос.</p>
</div>

@push('scripts')
<script>
document.querySelectorAll('.bkb-filter-tab').forEach(tab=>{
  tab.addEventListener('click',()=>{
    document.querySelectorAll('.bkb-filter-tab').forEach(t=>{t.classList.remove('active');t.setAttribute('aria-pressed','false')});
    tab.classList.add('active'); tab.setAttribute('aria-pressed','true'); filterOrders();
  });
});
document.querySelector('.bkb-search-field')?.addEventListener('input',filterOrders);
function filterOrders(){
  const f=document.querySelector('.bkb-filter-tab.active')?.dataset.filter||'all';
  const s=document.querySelector('.bkb-search-field')?.value.toLowerCase()||'';
  let vis=0;
  document.querySelectorAll('.order-card').forEach(c=>{
    const mf=f==='all'||c.dataset.filterGroup===f;
    const ms=!s||c.textContent.toLowerCase().includes(s);
    c.style.display=(mf&&ms)?'':'none'; if(mf&&ms)vis++;
  });
  document.getElementById('orders-empty').style.display=vis===0?'':'none';
}
</script>
@endpush
@endsection

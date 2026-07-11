@extends('layouts.account-shell')
@section('title', 'Награды')
@section('content')
<div style="max-width:1100px;margin:0 auto;display:grid;gap:1rem">
  <header class="bkb-card">
    <span style="color:var(--green);font-weight:800;font-size:.78rem;text-transform:uppercase;letter-spacing:.08em">BiKuBe Rewards</span>
    <h1 style="margin:.35rem 0">Награды и преимущества</h1>
    <p style="color:var(--muted);margin:0">Баллы BiKuBe — это преимущества программы лояльности, а не деньги или платёжный баланс.</p>
  </header>

  <section class="bkb-grid bkb-grid-3" aria-label="Баллы">
    <div class="bkb-stat"><div><div class="bkb-stat-label">Всего баллов</div><div class="bkb-stat-value">{{ number_format($total) }}</div><div class="bkb-stat-sub">Доступные + зарезервированные</div></div></div>
    <div class="bkb-stat"><div><div class="bkb-stat-label">Доступно</div><div class="bkb-stat-value">{{ number_format($available) }}</div><div class="bkb-stat-sub">Можно использовать после запуска функции</div></div></div>
    <div class="bkb-stat"><div><div class="bkb-stat-label">Зарезервировано</div><div class="bkb-stat-value">{{ number_format($reserved) }}</div><div class="bkb-stat-sub">Связано с текущими заказами</div></div></div>
  </section>

  @unless($redemptionAvailable)
    <div class="bkb-card" style="border-color:rgba(245,189,84,.35)">
      <strong>Использование наград пока недоступно.</strong>
      <p style="color:var(--muted);margin:.35rem 0 0">Мы готовим эту возможность. Ваши реальные данные и история остаются доступны для просмотра.</p>
    </div>
  @endunless

  <section class="bkb-grid bkb-grid-2">
    <a class="bkb-card" href="{{ route('account.rewards.referrals') }}" style="text-decoration:none;color:inherit"><h2 style="margin-top:0">Пригласить друзей</h2><p style="color:var(--muted)">{{ $code ? 'Ваш код: '.$code->code : 'Приглашения пока недоступны.' }}</p><span class="btn-secondary btn-sm">Открыть приглашения →</span></a>
    <a class="bkb-card" href="{{ route('account.rewards.coupons') }}" style="text-decoration:none;color:inherit"><h2 style="margin-top:0">Купоны</h2><p style="color:var(--muted)">{{ $coupons->isEmpty() ? 'У вас нет активных купонов.' : 'Купонов в истории: '.$coupons->count() }}</p><span class="btn-secondary btn-sm">Открыть купоны →</span></a>
  </section>

  <section class="bkb-card"><div class="bkb-section-header"><h2 class="bkb-section-title">Каталог преимуществ</h2><a class="bkb-section-link" href="{{ route('account.rewards.benefits') }}">Подробнее →</a></div>
    <div class="bkb-grid bkb-grid-3">@foreach($catalog as $policy)<div style="padding:1rem;border:1px solid rgba(255,255,255,.08);border-radius:14px"><strong>{{ $policy['name'] }}</strong><p style="color:var(--muted);margin:.4rem 0 0">{{ number_format($policy['points_cost']) }} баллов · до {{ number_format($policy['cap_ore']/100,0) }} NOK</p></div>@endforeach</div>
  </section>

  <section class="bkb-card"><div class="bkb-section-header"><h2 class="bkb-section-title">История баллов</h2><a class="bkb-section-link" href="{{ route('account.rewards.loyalty') }}">Вся история →</a></div>
    @forelse($history as $row)<div class="bkb-order-row"><div class="bkb-order-info"><div class="bkb-order-num">{{ str($row->entry_type)->replace('_',' ')->title() }}</div><div class="bkb-order-desc">{{ $row->reason ?: 'Изменение баллов BiKuBe' }}</div></div><strong style="color:{{ $row->points_delta >= 0 ? 'var(--green)' : '#ef4444' }}">{{ $row->points_delta >= 0 ? '+' : '' }}{{ $row->points_delta }}</strong></div>@empty<p style="color:var(--muted)">Истории баллов пока нет.</p>@endforelse
  </section>
</div>
@endsection

@extends('layouts.account-shell')
@section('title', 'Биллинг')
@section('content')

<nav class="bkb-breadcrumbs">
  <a href="{{ route('account.dashboard') }}">Аккаунт</a><span>/</span><span>Биллинг</span>
</nav>

<div class="bkb-page-header fade-up">
  <div>
    <h1 class="bkb-page-title">Биллинг</h1>
    <p class="bkb-page-sub">Счета и платёжные документы вашего аккаунта</p>
  </div>
</div>

<div class="bkb-grid bkb-grid-4 fade-up fade-up-1" style="margin-bottom:1.25rem">
  <div class="bkb-stat"><div class="bkb-stat-icon bkb-stat-icon-blue">📄</div><div><div class="bkb-stat-value">{{ $documents->where('status','issued')->count() }}</div><div class="bkb-stat-label">Счетов</div><div class="bkb-stat-sub">Выставлено</div></div></div>
  <div class="bkb-stat"><div class="bkb-stat-icon bkb-stat-icon-green">💰</div><div><div class="bkb-stat-value" style="font-size:1.5rem">{{ number_format((float)$issuedAmount,0) }}</div><div class="bkb-stat-label">NOK</div><div class="bkb-stat-sub">Всего выставлено</div></div></div>
  <div class="bkb-stat"><div class="bkb-stat-icon bkb-stat-icon-amber">✅</div><div><div class="bkb-stat-value" style="font-size:1.5rem">{{ number_format((float)$paidAmount,0) }}</div><div class="bkb-stat-label">NOK</div><div class="bkb-stat-sub">Оплачено</div></div></div>
  <div class="bkb-stat"><div class="bkb-stat-icon bkb-stat-icon-amber">💳</div><div><div class="bkb-stat-value" style="font-size:1rem;color:var(--amber)">Vipps</div><div class="bkb-stat-label">Оплата</div><div class="bkb-stat-sub">Скоро</div></div></div>
</div>

<div class="bkb-card fade-up" style="border-color:rgba(245,189,84,.25);background:rgba(245,189,84,.05);margin-bottom:1.25rem;display:flex;gap:.75rem;align-items:center">
  <span style="font-size:1.1rem">💳</span>
  <div><div style="font-weight:700;font-size:.88rem">Оплата после quote</div><div style="color:var(--muted);font-size:.78rem;margin-top:.1rem">Оплата включается только после принятия quote и owner-approved payment step. Сейчас счета отображаются без автоматического списания.</div></div>
</div>

<div class="fade-up fade-up-2">
  <div class="bkb-section-header" style="margin-bottom:.75rem">
    <span class="bkb-section-title">Все документы</span>
  </div>
  @forelse($documents as $document)
  <a href="{{ route('account.billing.documents.show', $document) }}" style="display:block;text-decoration:none;color:inherit;margin-bottom:.5rem">
    <div class="bkb-card" style="display:flex;align-items:center;gap:.85rem;flex-wrap:wrap;padding:.9rem 1.1rem">
      <div style="width:40px;height:40px;border-radius:10px;background:rgba(57,204,255,.1);border:1px solid rgba(57,204,255,.2);display:grid;place-items:center;font-size:1rem;flex-shrink:0">📄</div>
      <div style="flex:1;min-width:150px">
        <div style="font-weight:700;font-size:.9rem">{{ $document->document_number }}</div>
        <div style="color:var(--muted);font-size:.75rem;margin-top:.1rem">
          @if($document->order)Заказ {{ $document->order->order_number }} · @endif
          {{ $document->issued_at?->format('d M Y') ?? 'Не выставлен' }}
        </div>
      </div>
      <div style="text-align:right;flex-shrink:0">
        <div style="font-weight:900;font-size:1rem">{{ number_format((float)$document->total_amount,2) }} <span style="font-size:.72rem;color:var(--muted)">{{ $document->currency }}</span></div>
        @php $dc=match($document->status){'paid'=>'chip-blue','issued'=>'chip-amber','refunded'=>'chip-muted',default=>'chip-muted'}; @endphp
        <span class="chip {{ $dc }}">{{ str($document->status)->title() }}</span>
      </div>
      <span style="color:var(--muted);font-size:1.1rem">›</span>
    </div>
  </a>
  @empty
  <div class="bkb-empty bkb-card">
    <div class="bkb-empty-icon">📄</div>
    <h2>Документов нет</h2>
    <p>Счета появятся после обработки ваших заказов.</p>
  </div>
  @endforelse
</div>

@endsection

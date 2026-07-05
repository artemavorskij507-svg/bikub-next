@extends('layouts.account-shell')
@section('title', 'Уведомления')
@section('content')

<nav class="bkb-breadcrumbs">
  <a href="{{ route('account.dashboard') }}">Аккаунт</a><span>/</span><span>Уведомления</span>
</nav>

<div class="bkb-page-header fade-up">
  <div>
    <h1 class="bkb-page-title">Уведомления</h1>
    <p class="bkb-page-sub">Обновления по вашим заказам и обращениям</p>
  </div>
</div>

<div class="fade-up fade-up-1">
@forelse($notifications as $n)
  <div class="bkb-notif-row" style="{{ $n->read_at ? '' : 'background:rgba(200,255,0,.04)' }}">
    @if(!$n->read_at)<span class="bkb-notif-dot"></span>@endif
    <div class="bkb-notif-body">
      <div class="bkb-notif-title">{{ $n->data['title'] ?? 'Уведомление' }}</div>
      <div style="color:var(--muted);font-size:.8rem">{{ $n->data['message'] ?? '' }}</div>
      <div class="bkb-notif-time">{{ $n->created_at->diffForHumans() }}</div>
    </div>
    @if(!$n->read_at)
    <form method="POST" action="{{ route('account.notifications.read', $n->id) }}">
      @csrf
      <button type="submit" class="btn-secondary" style="font-size:.72rem;padding:.35rem .6rem">Прочитано</button>
    </form>
    @endif
  </div>
@empty
  <div class="bkb-empty bkb-card">
    <div class="bkb-empty-icon">🔔</div>
    <h2>Уведомлений пока нет</h2>
    <p>Здесь появятся обновления по вашим заказам, оплатам и обращениям в поддержку.</p>
  </div>
@endforelse
</div>

@if($notifications->hasPages())
<div style="margin-top:1rem">{{ $notifications->links() }}</div>
@endif

@endsection

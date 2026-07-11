@extends('layouts.account-shell')
@section('title', 'Настройки')
@section('content')

<nav class="bkb-breadcrumbs">
  <a href="{{ route('account.dashboard') }}">Аккаунт</a><span>/</span><span>Настройки</span>
</nav>

<div class="bkb-page-header fade-up">
  <div>
    <h1 class="bkb-page-title">Настройки</h1>
    <p class="bkb-page-sub">Язык интерфейса и коммуникации</p>
  </div>
</div>

@if(session('status'))
<div class="bkb-flash bkb-flash-success">✓ {{ session('status') }}</div>
@endif

<div class="bkb-card fade-up fade-up-1" style="max-width:560px">
  <div class="bkb-section-header" style="margin-bottom:.75rem">
    <span class="bkb-section-title">Язык интерфейса</span>
  </div>
  <form method="POST" action="{{ route('locale.update') }}" class="bkb-form">
    @csrf
    <select name="locale" class="bkb-select" onchange="this.form.submit()">
      @foreach($locales as $code => $label)
        <option value="{{ $code }}" @selected($currentLocale === $code)>{{ $label }}</option>
      @endforeach
    </select>
  </form>
</div>

<div class="bkb-card fade-up fade-up-2" style="margin-top:1rem;max-width:560px;display:flex;gap:.75rem;align-items:center">
  <span style="font-size:1.1rem">🔔</span>
  <div>
    <div style="font-weight:700;font-size:.88rem">Уведомления</div>
    <div style="color:var(--muted);font-size:.78rem;margin-top:.1rem">Самостоятельные настройки email/SMS ещё не реализованы. Проверяйте фактические обновления в разделе «Уведомления»; доставка по внешним каналам зависит от настроенного backend-канала.</div>
  </div>
</div>

@endsection

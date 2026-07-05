@extends('layouts.account-shell')
@section('title', 'Безопасность')
@section('content')

<nav class="bkb-breadcrumbs">
  <a href="{{ route('account.dashboard') }}">Аккаунт</a><span>/</span><span>Безопасность</span>
</nav>

<div class="bkb-page-header fade-up">
  <div>
    <h1 class="bkb-page-title">Безопасность</h1>
    <p class="bkb-page-sub">Защита вашего аккаунта</p>
  </div>
</div>

<div class="bkb-card fade-up fade-up-1" style="max-width:560px">
  <div class="bkb-kv"><span class="bkb-kv-key">Email</span><span class="bkb-kv-val">{{ $user->email }}</span></div>
  <div class="bkb-kv"><span class="bkb-kv-key">Пароль</span><span class="bkb-kv-val" style="color:var(--muted)">Установлен</span></div>
  <div class="bkb-kv"><span class="bkb-kv-key">Двухфакторная аутентификация</span><span class="bkb-kv-val"><span class="chip chip-muted">Пока недоступна</span></span></div>
</div>

<div class="bkb-card fade-up fade-up-2" style="margin-top:1rem;max-width:560px;display:flex;gap:.75rem;align-items:center">
  <span style="font-size:1.1rem">🔒</span>
  <div>
    <div style="font-weight:700;font-size:.88rem">Смена пароля и 2FA</div>
    <div style="color:var(--muted);font-size:.78rem;margin-top:.1rem">
      Самостоятельная смена пароля и двухфакторная аутентификация ещё готовятся. Если вы подозреваете, что аккаунт скомпрометирован —
      <a href="{{ route('account.support.create') }}" style="color:var(--blue)">срочно создайте обращение в поддержку</a>.
    </div>
  </div>
</div>

@endsection

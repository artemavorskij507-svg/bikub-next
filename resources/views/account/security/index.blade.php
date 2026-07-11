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

@if(session('status'))
  <div class="bkb-flash bkb-flash-success" role="status">✓ {{ session('status') }}</div>
@endif
@if($errors->any())
  <div class="bkb-flash" role="alert" style="border-color:rgba(251,113,133,.35);background:rgba(251,113,133,.08);color:#fecdd3">
    <strong>Пароль не изменён.</strong>
    <ul style="margin:.35rem 0 0;padding-left:1.1rem">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
  </div>
@endif

<div class="bkb-card fade-up fade-up-1" style="max-width:560px">
  <div class="bkb-kv"><span class="bkb-kv-key">Email</span><span class="bkb-kv-val">{{ $user->email }}</span></div>
  <div class="bkb-kv"><span class="bkb-kv-key">Пароль</span><span class="bkb-kv-val">Можно изменить ниже</span></div>
  <div class="bkb-kv"><span class="bkb-kv-key">Двухфакторная аутентификация</span><span class="bkb-kv-val"><span class="chip chip-muted">Не реализована</span></span></div>
</div>

<div class="bkb-card fade-up fade-up-2" style="margin-top:1rem;max-width:560px">
  <div style="font-weight:800;font-size:.92rem;margin-bottom:.75rem">Сменить пароль</div>
  <form method="POST" action="{{ route('account.security.password.update') }}" class="bkb-form">
    @csrf
    @method('PUT')
    <label for="current-password">Текущий пароль</label>
    <input id="current-password" name="current_password" type="password" required autocomplete="current-password" class="bkb-input">
    <label for="new-password">Новый пароль</label>
    <input id="new-password" name="password" type="password" required minlength="12" autocomplete="new-password" class="bkb-input">
    <label for="new-password-confirmation">Повторите новый пароль</label>
    <input id="new-password-confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password" class="bkb-input">
    <button type="submit" class="btn-primary btn-sm" style="margin-top:.75rem">Обновить пароль</button>
  </form>
  <p style="color:var(--muted);font-size:.75rem;margin:.75rem 0 0">Смена пароля не завершает другие активные сессии автоматически.</p>
</div>

<div class="bkb-card fade-up fade-up-3" style="margin-top:1rem;max-width:560px;display:flex;gap:.75rem;align-items:flex-start">
  <span style="font-size:1.1rem">🔒</span>
  <div>
    <div style="font-weight:700;font-size:.88rem">2FA, сессии и privacy requests</div>
    <div style="color:var(--muted);font-size:.78rem;margin-top:.1rem">
      Управление устройствами, 2FA, автоматический export и удаление аккаунта пока не реализованы. Для security incident или запроса по персональным данным
      <a href="{{ route('account.support.create') }}" style="color:var(--blue)">создайте обращение</a>. Также доступна
      <a href="{{ route('public.legal.privacy') }}" style="color:var(--blue)">политика конфиденциальности</a>.
    </div>
  </div>
</div>

@endsection

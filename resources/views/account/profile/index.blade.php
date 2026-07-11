@extends('layouts.account-shell')
@section('title', 'Профиль')
@section('content')

<nav class="bkb-breadcrumbs">
  <a href="{{ route('account.dashboard') }}">Аккаунт</a><span>/</span><span>Профиль</span>
</nav>

<div class="bkb-page-header fade-up">
  <div>
    <h1 class="bkb-page-title">Профиль</h1>
    <p class="bkb-page-sub">Ваши личные данные в BiKuBe</p>
  </div>
</div>

<div class="bkb-card fade-up fade-up-1" style="max-width:560px">
  <form method="POST" action="{{ route('account.profile.update') }}" class="bkb-form">
    @csrf
    @method('PATCH')
    <label for="profile-name" style="display:block;font-weight:700;font-size:.82rem;margin-bottom:.35rem">Имя</label>
    <input id="profile-name" name="name" class="bkb-input" required maxlength="120" value="{{ old('name', $user->name) }}" style="width:100%;box-sizing:border-box;margin-bottom:.85rem">
    <button type="submit" class="btn-primary btn-sm">Сохранить имя</button>
  </form>
  <div style="border-top:1px solid var(--line);margin:1rem 0"></div>
  <div class="bkb-kv"><span class="bkb-kv-key">Email</span><span class="bkb-kv-val">{{ $user->email }}</span></div>
  <div class="bkb-kv"><span class="bkb-kv-key">Телефон</span><span class="bkb-kv-val" style="color:var(--muted)">Поле телефона пока не поддерживается</span></div>
  <div class="bkb-kv"><span class="bkb-kv-key">Язык</span><span class="bkb-kv-val">{{ config('bikube_locales.supported')[app()->getLocale()] ?? app()->getLocale() }}</span></div>
</div>

<div class="bkb-card fade-up fade-up-2" style="margin-top:1rem;max-width:560px;display:flex;gap:.75rem;align-items:center">
  <span style="font-size:1.1rem">✉️</span>
  <div>
    <div style="font-weight:700;font-size:.88rem">Email и контактные данные</div>
    <div style="color:var(--muted);font-size:.78rem;margin-top:.1rem">
      Самостоятельная смена email и телефона не включена: для проверки личности
      <a href="{{ route('account.support.create') }}" style="color:var(--blue)">создайте обращение в поддержку</a>.
    </div>
  </div>
</div>

@endsection

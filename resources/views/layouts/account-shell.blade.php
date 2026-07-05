@php($brand = rescue(fn () => app(\App\Settings\PlatformSettings::class)->public_brand_name, 'BiKuBe', report: false))
@php($user = auth()->user())
@php($userName = $user?->name ?? 'User')
@php($userInitial = strtoupper(substr($userName, 0, 1)))
@php($currentRoute = request()->route()?->getName() ?? '')
@php($currentPath = request()->path())
@php($unreadNotifications = rescue(fn () => $user?->unreadNotifications()->count() ?? 0, 0, report: false))
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#040e1a">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Аккаунт') · {{ $brand }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,900;1,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/account-public-shell.css') }}?v=5">
  @stack('styles')
</head>
<body class="bkb-body">

<div class="bkb-layout">

  {{-- SIDEBAR --}}
  <aside class="bkb-sidebar" id="bkb-sidebar">
    {{-- Logo --}}
    <div class="bkb-sidebar-logo">
      <a href="{{ route('account.dashboard') }}" class="bkb-logo-link">
        <div class="bkb-logo-icon">B</div>
        <span class="bkb-logo-name">{{ $brand }}</span>
      </a>
    </div>

    {{-- Navigation --}}
    <nav class="bkb-sidebar-nav">

      {{-- ОСНОВНОЕ --}}
      <div class="bkb-nav-section">
        <span class="bkb-nav-label">Основное</span>
        <a href="{{ route('account.dashboard') }}" class="bkb-nav-item {{ $currentRoute === 'account.dashboard' ? 'active' : '' }}">
          <span class="bkb-nav-icon">🏠</span>
          <span class="bkb-nav-text">Обзор</span>
        </a>
      </div>

      {{-- ЗАКАЗЫ --}}
      <div class="bkb-nav-section">
        <span class="bkb-nav-label">Заказы</span>
        <a href="{{ route('account.orders.index') }}" class="bkb-nav-item {{ str_starts_with($currentRoute, 'account.orders') ? 'active' : '' }}">
          <span class="bkb-nav-icon">📋</span>
          <span class="bkb-nav-text">Мои заказы</span>
        </a>
        <a href="/" class="bkb-nav-item">
          <span class="bkb-nav-icon">➕</span>
          <span class="bkb-nav-text">Новый заказ</span>
        </a>
        <a href="/services/delivery/request" class="bkb-nav-item">
          <span class="bkb-nav-icon">🚚</span>
          <span class="bkb-nav-text">Доставка</span>
        </a>
        <a href="{{ route('account.billing.index') }}" class="bkb-nav-item {{ str_starts_with($currentRoute, 'account.billing') ? 'active' : '' }}">
          <span class="bkb-nav-icon">💳</span>
          <span class="bkb-nav-text">Платежи</span>
        </a>
      </div>

      {{-- КОММУНИКАЦИИ --}}
      <div class="bkb-nav-section">
        <span class="bkb-nav-label">Коммуникации</span>
        <a href="{{ route('account.notifications.index') }}" class="bkb-nav-item {{ str_starts_with($currentRoute, 'account.notifications') ? 'active' : '' }}">
          <span class="bkb-nav-icon">🔔</span>
          <span class="bkb-nav-text">Уведомления</span>
          @if($unreadNotifications > 0)<span class="bkb-nav-badge">{{ $unreadNotifications }}</span>@endif
        </a>
        <a href="{{ route('account.support.index') }}" class="bkb-nav-item {{ str_starts_with($currentRoute, 'account.support') ? 'active' : '' }}">
          <span class="bkb-nav-icon">📢</span>
          <span class="bkb-nav-text">Служба поддержки</span>
        </a>
      </div>

      {{-- ПРОФИЛЬ --}}
      <div class="bkb-nav-section">
        <span class="bkb-nav-label">Профиль</span>
        <a href="{{ route('account.profile.index') }}" class="bkb-nav-item {{ $currentRoute === 'account.profile.index' ? 'active' : '' }}">
          <span class="bkb-nav-icon">👤</span>
          <span class="bkb-nav-text">Профиль</span>
        </a>
        <a href="{{ route('account.settings.index') }}" class="bkb-nav-item {{ $currentRoute === 'account.settings.index' ? 'active' : '' }}">
          <span class="bkb-nav-icon">⚙️</span>
          <span class="bkb-nav-text">Настройки</span>
        </a>
        <a href="{{ route('account.security.index') }}" class="bkb-nav-item {{ $currentRoute === 'account.security.index' ? 'active' : '' }}">
          <span class="bkb-nav-icon">🔒</span>
          <span class="bkb-nav-text">Безопасность</span>
        </a>
      </div>

    </nav>

    {{-- User profile at bottom --}}
    <div class="bkb-sidebar-user">
      <div class="bkb-sidebar-avatar">{{ $userInitial }}</div>
      <div class="bkb-sidebar-user-info">
        <div class="bkb-sidebar-user-name">{{ $userName }}</div>
        <div class="bkb-sidebar-user-location">📍 Narvik, Norway</div>
      </div>
      <form method="POST" action="{{ route('logout') }}" style="margin:0">
        @csrf
        <button type="submit" class="bkb-signout-btn" title="Выйти">↩</button>
      </form>
    </div>
  </aside>

  {{-- MAIN AREA --}}
  <div class="bkb-main-area">

    {{-- TOP BAR --}}
    <header class="bkb-topbar">
      <button class="bkb-sidebar-toggle" id="sidebar-toggle" aria-label="Toggle sidebar">
        <span></span><span></span><span></span>
      </button>
      <div class="bkb-topbar-right">
        <div class="bkb-location-pill">
          <span>📍</span>
          <span>Narvik, Norway</span>
          <span style="opacity:.5">▾</span>
        </div>
        <a href="{{ route('account.notifications.index') }}" class="bkb-bell" aria-label="Уведомления">
          🔔
          @if($unreadNotifications > 0)<span class="bkb-bell-badge">{{ $unreadNotifications }}</span>@endif
        </a>
        <div class="bkb-topbar-avatar">{{ $userInitial }}</div>
      </div>
    </header>

    {{-- FLASH --}}
    @if(session('status'))
    <div class="bkb-flash bkb-flash-success">✓ {{ session('status') }}</div>
    @endif
    @if($errors->any())
    <div class="bkb-flash bkb-flash-error">! {{ collect($errors->all())->join(' · ') }}</div>
    @endif

    {{-- PAGE CONTENT --}}
    <main class="bkb-page-content">
      @yield('content')
    </main>

    {{-- FOOTER --}}
    <footer class="bkb-footer">
      <span>© 2025 {{ $brand }} AS. Все права защищены.</span>
      <nav>
        <a href="{{ route('public.legal.terms') }}">Условия использования</a>
        <a href="{{ route('public.legal.privacy') }}">Политика конфиденциальности</a>
      </nav>
    </footer>

  </div>{{-- /main-area --}}
</div>{{-- /layout --}}

{{-- Mobile overlay --}}
<div class="bkb-overlay" id="sidebar-overlay"></div>

{{-- Mobile bottom nav --}}
<nav class="bkb-mobile-nav" aria-label="Mobile navigation">
  <a href="{{ route('account.dashboard') }}" class="bkb-mnav-item {{ $currentRoute === 'account.dashboard' ? 'active' : '' }}">
    <span class="bkb-mnav-icon">🏠</span><span>Главная</span>
  </a>
  <a href="{{ route('account.orders.index') }}" class="bkb-mnav-item {{ str_starts_with($currentRoute, 'account.orders') ? 'active' : '' }}">
    <span class="bkb-mnav-icon">📋</span><span>Заказы</span>
  </a>
  <a href="{{ route('account.support.index') }}" class="bkb-mnav-item {{ str_starts_with($currentRoute, 'account.support') ? 'active' : '' }}">
    <span class="bkb-mnav-icon">📢</span><span>Поддержка</span>
  </a>
  <a href="{{ route('account.billing.index') }}" class="bkb-mnav-item {{ str_starts_with($currentRoute, 'account.billing') ? 'active' : '' }}">
    <span class="bkb-mnav-icon">💳</span><span>Платежи</span>
  </a>
  <button type="button" class="bkb-mnav-item" id="bkb-mnav-more">
    <span class="bkb-mnav-icon">☰</span><span>Ещё</span>
  </button>
</nav>

@stack('scripts')
<script>
// Sidebar toggle for mobile
const toggle = document.getElementById('sidebar-toggle');
const sidebar = document.getElementById('bkb-sidebar');
const overlay = document.getElementById('sidebar-overlay');
if(toggle && sidebar) {
  toggle.addEventListener('click', () => {
    sidebar.classList.toggle('open');
    overlay.classList.toggle('show');
  });
  overlay.addEventListener('click', () => {
    sidebar.classList.remove('open');
    overlay.classList.remove('show');
  });
}
const mnavMore = document.getElementById('bkb-mnav-more');
if(mnavMore && sidebar && overlay) {
  mnavMore.addEventListener('click', () => {
    sidebar.classList.add('open');
    overlay.classList.add('show');
  });
}
</script>
</body>
</html>

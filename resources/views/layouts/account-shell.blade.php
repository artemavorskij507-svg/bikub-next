@php($brand = rescue(fn () => app(\App\Settings\PlatformSettings::class)->public_brand_name, 'BiKuBe', report: false))
@php($user = auth()->user())
@php($userName = $user?->name ?? 'User')
@php($userInitial = strtoupper(substr($userName, 0, 1)))
@php($currentRoute = request()->route()?->getName() ?? '')
@php($currentPath = request()->path())
@php($unreadNotifications = rescue(fn () => $user?->unreadNotifications()->count() ?? 0, 0, report: false))
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#040e1a">
  <link rel="manifest" href="{{ asset('account-manifest.json') }}">
  <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/app/account-icon-192.png') }}">
  <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('images/app/account-icon-192.png') }}">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', __('account_shell.title')) · {{ $brand }}</title>
  <link rel="stylesheet" href="{{ asset('css/account-public-shell.css') }}?v=15">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,900;1,400&display=swap" rel="stylesheet">
  @stack('styles')
</head>
<body class="bkb-body">
<a class="bkb-skip-link" href="#account-main">{{ __('account_shell.skip_to_content') }}</a>

{{-- Inline SVG icon sprite: crisp stroke icons, no emoji/font dependency --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <defs>
    <g id="i-home"><path d="M3 10.5 12 3l9 7.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 9.5V21h5v-6h4v6h5V9.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
    <g id="i-orders"><rect x="4" y="3" width="16" height="18" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8.5 8.5h7M8.5 12h7M8.5 15.5h4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
    <g id="i-plus"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 8.2v7.6M8.2 12h7.6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
    <g id="i-truck"><path d="M2.5 6h11v10h-11zM13.5 9.5H18l3.5 3.5v3h-8z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="7" cy="18.4" r="1.9" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.2" cy="18.4" r="1.9" fill="none" stroke="currentColor" stroke-width="2"/></g>
    <g id="i-card"><rect x="2.5" y="5" width="19" height="14" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M2.5 9.6h19" stroke="currentColor" stroke-width="2"/><path d="M6 14.6h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
    <g id="i-bell"><path d="M6 9.6a6 6 0 0 1 12 0c0 4.2 1.6 5.6 2.3 6.3H3.7C4.4 15.2 6 13.8 6 9.6Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M9.8 19.5a2.4 2.4 0 0 0 4.4 0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
    <g id="i-support"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M9.2 9.4a2.9 2.9 0 0 1 5.6 1c0 1.8-2.4 2.1-2.4 3.6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="12.2" cy="17.2" r=".4" fill="currentColor" stroke="currentColor" stroke-width="1.4"/></g>
    <g id="i-user"><circle cx="12" cy="8.2" r="3.7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4.8 20.2c.8-3.6 3.7-5.5 7.2-5.5s6.4 1.9 7.2 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
    <g id="i-gear"><circle cx="12" cy="12" r="3.2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 2.8v3M12 18.2v3M2.8 12h3M18.2 12h3M5.5 5.5l2.1 2.1M16.4 16.4l2.1 2.1M18.5 5.5l-2.1 2.1M7.6 16.4l-2.1 2.1" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
    <g id="i-lock"><rect x="5" y="10.5" width="14" height="10" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 10.5V7.8a4 4 0 0 1 8 0v2.7" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="15.5" r="1.3" fill="currentColor"/></g>
    <g id="i-pin"><path d="M12 21s-6.8-5.8-6.8-11A6.8 6.8 0 0 1 12 3.2 6.8 6.8 0 0 1 18.8 10c0 5.2-6.8 11-6.8 11Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="10" r="2.4" fill="none" stroke="currentColor" stroke-width="2"/></g>
    <g id="i-menu"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
    <g id="i-out"><path d="M14.5 3.5H19a1.5 1.5 0 0 1 1.5 1.5v14a1.5 1.5 0 0 1-1.5 1.5h-4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M10 8l-4 4 4 4M6.5 12H15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
  </defs>
</svg>

<div class="bkb-layout">

  {{-- SIDEBAR --}}
  <aside class="bkb-sidebar" id="bkb-sidebar">
    <div class="bkb-sidebar-logo">
      <a href="{{ route('account.dashboard') }}" class="bkb-logo-link">
        <div class="bkb-logo-icon">B</div>
        <span class="bkb-logo-name">{{ $brand }}</span>
      </a>
    </div>

    <nav class="bkb-sidebar-nav" aria-label="{{ __('account_shell.sidebar_nav') }}">

      <div class="bkb-nav-section">
        <span class="bkb-nav-label">{{ __('account_shell.sections.main') }}</span>
        <a href="{{ route('account.dashboard') }}" class="bkb-nav-item {{ $currentRoute === 'account.dashboard' ? 'active' : '' }}">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-home"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.overview') }}</span>
        </a>
      </div>

      <div class="bkb-nav-section">
        <span class="bkb-nav-label">{{ __('account_shell.sections.orders') }}</span>
        <a href="{{ route('account.orders.index') }}" class="bkb-nav-item {{ str_starts_with($currentRoute, 'account.orders') ? 'active' : '' }}">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-orders"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.orders') }}</span>
        </a>
        <a href="{{ route('account.rewards.index') }}" class="bkb-nav-item {{ str_starts_with($currentRoute, 'account.rewards') ? 'active' : '' }}">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.rewards') }}</span>
        </a>
        <a href="/" class="bkb-nav-item">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-plus"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.new_order') }}</span>
        </a>
        <a href="/services/delivery-bulky/request" class="bkb-nav-item">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-truck"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.delivery') }}</span>
        </a>
        <a href="{{ route('account.billing.index') }}" class="bkb-nav-item {{ str_starts_with($currentRoute, 'account.billing') ? 'active' : '' }}">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-card"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.payments') }}</span>
        </a>
      </div>

      <div class="bkb-nav-section">
        <span class="bkb-nav-label">{{ __('account_shell.sections.communications') }}</span>
        <a href="{{ route('account.notifications.index') }}" class="bkb-nav-item {{ str_starts_with($currentRoute, 'account.notifications') ? 'active' : '' }}">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-bell"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.notifications') }}</span>
          @if($unreadNotifications > 0)<span class="bkb-nav-badge">{{ $unreadNotifications }}</span>@endif
        </a>
        <a href="{{ route('account.support.index') }}" class="bkb-nav-item {{ str_starts_with($currentRoute, 'account.support') ? 'active' : '' }}">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-support"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.support') }}</span>
        </a>
      </div>

      <div class="bkb-nav-section">
        <span class="bkb-nav-label">{{ __('account_shell.sections.profile') }}</span>
        <a href="{{ route('account.profile.index') }}" class="bkb-nav-item {{ $currentRoute === 'account.profile.index' ? 'active' : '' }}">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-user"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.sections.profile') }}</span>
        </a>
        <a href="{{ route('account.settings.index') }}" class="bkb-nav-item {{ $currentRoute === 'account.settings.index' ? 'active' : '' }}">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-gear"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.settings') }}</span>
        </a>
        <a href="{{ route('account.security.index') }}" class="bkb-nav-item {{ $currentRoute === 'account.security.index' ? 'active' : '' }}">
          <span class="bkb-nav-icon"><svg viewBox="0 0 24 24"><use href="#i-lock"/></svg></span>
          <span class="bkb-nav-text">{{ __('account_shell.nav.security') }}</span>
        </a>
      </div>

    </nav>

    <div class="bkb-sidebar-user">
      <div class="bkb-sidebar-avatar">{{ $userInitial }}</div>
      <div class="bkb-sidebar-user-info">
        <div class="bkb-sidebar-user-name">{{ $userName }}</div>
        <div class="bkb-sidebar-user-location">{{ __('account_shell.launch_area') }}</div>
      </div>
      <form method="POST" action="{{ route('logout') }}" style="margin:0">
        @csrf
        <button type="submit" class="bkb-signout-btn" title="{{ __('account_shell.sign_out') }}" aria-label="{{ __('account_shell.sign_out') }}">
          <svg viewBox="0 0 24 24" width="15" height="15"><use href="#i-out"/></svg>
        </button>
      </form>
    </div>
  </aside>

  {{-- MAIN AREA --}}
  <div class="bkb-main-area">

    <header class="bkb-topbar">
      <button class="bkb-sidebar-toggle" id="sidebar-toggle" aria-controls="bkb-sidebar" aria-expanded="false" aria-label="{{ __('account_shell.open_menu') }}">
        <span></span><span></span><span></span>
      </button>
      <div class="bkb-topbar-right">
        <div class="bkb-location-pill">
          <svg viewBox="0 0 24 24" width="13" height="13"><use href="#i-pin"/></svg>
          <span>{{ __('account_shell.launch_area') }}</span>
        </div>
        <a href="{{ route('account.notifications.index') }}" class="bkb-bell" aria-label="{{ __('account_shell.nav.notifications') }}">
          <svg viewBox="0 0 24 24" width="16" height="16"><use href="#i-bell"/></svg>
          @if($unreadNotifications > 0)<span class="bkb-bell-badge">{{ $unreadNotifications }}</span>@endif
        </a>
        <div class="bkb-topbar-avatar">{{ $userInitial }}</div>
      </div>
    </header>

    @if(session('status'))
    <div class="bkb-flash bkb-flash-success">✓ {{ session('status') }}</div>
    @endif
    @if($errors->any())
    <div class="bkb-flash bkb-flash-error">! {{ collect($errors->all())->join(' · ') }}</div>
    @endif

    <main class="bkb-page-content" id="account-main" tabindex="-1">
      @yield('content')
    </main>

    <footer class="bkb-footer">
      <span>© 2025 {{ $brand }} AS. {{ __('account_shell.footer.rights') }}</span>
      <nav>
      <a href="{{ route('public.legal.terms') }}">{{ __('account_shell.footer.terms') }}</a>
      <a href="{{ route('public.legal.privacy') }}">{{ __('account_shell.footer.privacy') }}</a>
      <a href="{{ route('public.legal.cookies') }}">{{ __('account_shell.footer.cookies') }}</a>
      </nav>
      </footer>

  </div>
</div>

<div class="bkb-overlay" id="sidebar-overlay"></div>

{{-- Mobile bottom nav --}}
<nav class="bkb-mobile-nav" aria-label="{{ __('account_shell.mobile_nav') }}">
  <a href="{{ route('account.dashboard') }}" class="bkb-mnav-item {{ $currentRoute === 'account.dashboard' ? 'active' : '' }}" @if($currentRoute === 'account.dashboard') aria-current="page" @endif>
    <span class="bkb-mnav-icon"><svg viewBox="0 0 24 24"><use href="#i-home"/></svg></span><span>{{ __('account_shell.nav.home') }}</span>
  </a>
  <a href="{{ route('account.orders.index') }}" class="bkb-mnav-item {{ str_starts_with($currentRoute, 'account.orders') ? 'active' : '' }}" @if(str_starts_with($currentRoute, 'account.orders')) aria-current="page" @endif>
    <span class="bkb-mnav-icon"><svg viewBox="0 0 24 24"><use href="#i-orders"/></svg></span><span>{{ __('account_shell.sections.orders') }}</span>
  </a>
  <a href="{{ route('account.support.index') }}" class="bkb-mnav-item {{ str_starts_with($currentRoute, 'account.support') ? 'active' : '' }}" @if(str_starts_with($currentRoute, 'account.support')) aria-current="page" @endif>
    <span class="bkb-mnav-icon"><svg viewBox="0 0 24 24"><use href="#i-support"/></svg></span><span>{{ __('account_shell.nav.support') }}</span>
  </a>
  <a href="{{ route('account.notifications.index') }}" class="bkb-mnav-item {{ str_starts_with($currentRoute, 'account.notifications') ? 'active' : '' }}" @if(str_starts_with($currentRoute, 'account.notifications')) aria-current="page" @endif>
    <span class="bkb-mnav-icon"><svg viewBox="0 0 24 24"><use href="#i-bell"/></svg></span><span>{{ __('account_shell.nav.notifications') }}</span>
    @if($unreadNotifications > 0)<span class="bkb-mnav-badge" aria-label="{{ __('account_shell.unread_count', ['count' => $unreadNotifications]) }}">{{ $unreadNotifications }}</span>@endif
  </a>
  <button type="button" class="bkb-mnav-item" id="bkb-mnav-more">
    <span class="bkb-mnav-icon"><svg viewBox="0 0 24 24"><use href="#i-menu"/></svg></span><span>{{ __('account_shell.nav.more') }}</span>
  </button>
</nav>

@stack('scripts')
@include('components.cookie-consent')
<script>
const toggle = document.getElementById('sidebar-toggle');
const sidebar = document.getElementById('bkb-sidebar');
const overlay = document.getElementById('sidebar-overlay');
if(toggle && sidebar) {
  toggle.addEventListener('click', () => {
    const open = sidebar.classList.toggle('open');
    overlay.classList.toggle('show', open);
    toggle.setAttribute('aria-expanded', String(open));
  });
  overlay.addEventListener('click', () => {
    sidebar.classList.remove('open');
    overlay.classList.remove('show');
    toggle?.setAttribute('aria-expanded', 'false');
  });
}
const mnavMore = document.getElementById('bkb-mnav-more');
if(mnavMore && sidebar && overlay) {
  mnavMore.addEventListener('click', () => {
    sidebar.classList.add('open');
    overlay.classList.add('show');
  });
}
if ('serviceWorker' in navigator && window.isSecureContext) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('{{ asset('account-sw.js') }}', { scope: '/account/' })
      .catch(() => { /* Network-only enhancement; account remains fully usable. */ });
  });
}
</script>
</body>
</html>

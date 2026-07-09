@php($brand = rescue(fn () => app(\App\Settings\PlatformSettings::class)->public_brand_name, 'BiKuBe', report: false))
<!doctype html><html lang="{{ str_replace('_','-',app()->getLocale()) }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', $brand)</title><link rel="stylesheet" href="{{ asset('css/theme-palette.css') }}"><link rel="stylesheet" href="{{ asset('css/account-public-shell.css') }}"><script>window.BKB_THEME_SURFACE='public'</script><script src="{{ asset('js/theme-palette.js') }}" defer></script></head>
<body class="shell-body"><header class="shell-header"><a class="shell-brand" href="/">{{ $brand }}<span>.</span></a><nav aria-label="Public"><a href="/#services">Services</a>@auth<a href="{{ route('account.orders.index') }}">My account</a><x-theme-palette.picker surface="public" />@else<a href="{{ route('login') }}">Sign in</a>@endauth</nav></header><main class="shell-main">@yield('content')</main><footer class="shell-footer">{{ $brand }} · Local services operating system for Norway
    · <a href="{{ route('public.legal.terms') }}" style="color:inherit;opacity:.7">Terms</a>
    · <a href="{{ route('public.legal.privacy') }}" style="color:inherit;opacity:.7">Privacy</a>
    · <a href="{{ route('public.legal.cookies') }}" style="color:inherit;opacity:.7">Cookie settings</a>
    · <a href="mailto:support@bikube.no" style="color:inherit;opacity:.7">support@bikube.no</a>
    </footer>@include('components.cookie-consent')</body></html>

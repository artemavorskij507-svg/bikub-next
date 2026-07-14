<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#06111e">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ asset('account-manifest.json') }}">
    <link rel="stylesheet" href="{{ asset('css/theme-palette.css') }}">
    <script>window.BKB_THEME_SURFACE='account'</script>
    <script src="{{ asset('js/theme-palette.js') }}?v={{ filemtime(public_path('js/theme-palette.js')) }}" defer></script>
    <title>{{ __('account_shell.title') }} · BiKuBe</title>
    @vite(['resources/css/customer-os.css', 'resources/js/customer-os/main.tsx'])
</head>
<body class="customer-os-body">
    <div id="customer-os-root"></div>
    <aside class="customer-os-palette" aria-label="Theme palette" hidden>
        <x-theme-palette.picker surface="account" />
    </aside>
</body>
</html>

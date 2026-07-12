@extends('layouts.account-shell')
@section('title', __('account_utility.settings'))
@section('content')
<nav class="bkb-breadcrumbs"><a href="{{ route('account.dashboard') }}">{{ __('account_utility.account') }}</a><span>/</span><span>{{ __('account_utility.settings') }}</span></nav>
<div class="bkb-page-header"><div><h1 class="bkb-page-title">{{ __('account_utility.settings') }}</h1><p class="bkb-page-sub">{{ __('account_utility.settings_sub') }}</p></div></div>
<div class="bkb-card" style="max-width:560px"><h2 class="bkb-section-title">{{ __('account_utility.interface_language') }}</h2><form method="POST" action="{{ route('locale.update') }}">@csrf<label for="settings-locale">{{ __('account_utility.interface_language') }}</label><select id="settings-locale" name="locale" class="bkb-select" onchange="this.form.submit()">@foreach($locales as $code => $label)<option value="{{ $code }}" @selected($currentLocale === $code)>{{ $label }}</option>@endforeach</select></form></div>
<div class="bkb-card" style="margin-top:1rem;max-width:560px"><strong>{{ __('account_utility.notifications') }}</strong><p style="color:var(--muted)">{{ __('account_utility.notification_settings_help') }}</p></div>
@endsection

@extends('layouts.account-shell')
@section('title', __('account_utility.profile'))
@section('content')
@php
    $initial = strtoupper(mb_substr($user->name ?: __('account_utility.customer'), 0, 1));
    $localeName = config('bikube_locales.supported')[app()->getLocale()] ?? strtoupper(app()->getLocale());
@endphp

<nav class="bkb-breadcrumbs" aria-label="{{ __('account_utility.breadcrumbs') }}">
    <a href="{{ route('account.dashboard') }}">{{ __('account_utility.account') }}</a><span aria-hidden="true">/</span><span>{{ __('account_utility.profile') }}</span>
</nav>

<header class="bkb-page-header bkb-profile-heading fade-up">
    <div>
        <div class="bkb-section-title">{{ __('account_utility.account_center') }}</div>
        <h1 class="bkb-page-title">{{ __('account_utility.profile') }}</h1>
        <p class="bkb-page-sub">{{ __('account_utility.profile_sub') }}</p>
    </div>
    <a class="btn-secondary btn-sm" href="{{ route('account.security.index') }}">{{ __('account_utility.review_security') }}</a>
</header>

<div class="bkb-profile-layout">
    <section class="bkb-card bkb-profile-identity fade-up fade-up-1" aria-labelledby="identity-title">
        <div class="bkb-profile-cover" aria-hidden="true"></div>
        <div class="bkb-profile-identity-body">
            <div class="bkb-profile-avatar" aria-hidden="true">{{ $initial }}</div>
            <div class="bkb-profile-summary">
                <div class="bkb-section-title">{{ __('account_utility.identity') }}</div>
                <h2 id="identity-title">{{ $user->name }}</h2>
                <p>{{ $user->email }}</p>
                <div class="bkb-profile-meta">
                    <span class="chip">{{ __('account_utility.interface_language_value', ['language' => $localeName]) }}</span>
                    <span class="chip">{{ __('account_utility.member_since', ['date' => optional($user->created_at)->format('d.m.Y')]) }}</span>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('account.profile.update') }}" class="bkb-profile-name-form">
            @csrf
            @method('PATCH')
            <div class="bkb-field-grow">
                <label for="profile-name">{{ __('account_utility.display_name') }}</label>
                <input id="profile-name" name="name" class="bkb-input" required maxlength="120" autocomplete="name" value="{{ old('name', $user->name) }}">
                <p class="bkb-field-help">{{ __('account_utility.display_name_help') }}</p>
            </div>
            <button type="submit" class="btn-primary">{{ __('account_utility.save_changes') }}</button>
        </form>
    </section>

    <aside class="bkb-card bkb-account-tools fade-up fade-up-2" aria-labelledby="tools-title">
        <div class="bkb-section-header">
            <div><div class="bkb-section-title">{{ __('account_utility.account') }}</div><h2 id="tools-title">{{ __('account_utility.manage_account') }}</h2></div>
        </div>
        <a class="bkb-account-tool" href="{{ route('account.settings.index') }}">
            <span class="bkb-account-tool-icon" aria-hidden="true">Aa</span>
            <span><strong>{{ __('account_utility.settings') }}</strong><small>{{ __('account_utility.settings_tool_text') }}</small></span><span aria-hidden="true">→</span>
        </a>
        <a class="bkb-account-tool" href="{{ route('account.security.index') }}">
            <span class="bkb-account-tool-icon" aria-hidden="true">⌁</span>
            <span><strong>{{ __('account_utility.security') }}</strong><small>{{ __('account_utility.security_tool_text') }}</small></span><span aria-hidden="true">→</span>
        </a>
        <a class="bkb-account-tool" href="{{ route('account.notifications.index') }}">
            <span class="bkb-account-tool-icon" aria-hidden="true">●</span>
            <span><strong>{{ __('account_utility.notifications') }}</strong><small>{{ __('account_utility.notifications_tool_text') }}</small></span><span aria-hidden="true">→</span>
        </a>
    </aside>

    <section class="bkb-card bkb-profile-contact fade-up fade-up-2" aria-labelledby="contact-title">
        <div class="bkb-section-header">
            <div><div class="bkb-section-title">{{ __('account_utility.contact_details') }}</div><h2 id="contact-title">{{ __('account_utility.contact_title') }}</h2></div>
            <a class="bkb-section-link" href="{{ route('account.support.create') }}">{{ __('account_utility.contact_support') }}</a>
        </div>
        <div class="bkb-profile-contact-grid">
            <div class="bkb-profile-readonly"><span>{{ __('account_utility.email') }}</span><strong>{{ $user->email }}</strong><small>{{ $user->email_verified_at ? __('account_utility.email_verified') : __('account_utility.email_not_verified') }}</small></div>
            <div class="bkb-profile-readonly"><span>{{ __('account_utility.phone') }}</span><strong>{{ __('account_utility.not_added') }}</strong><small>{{ __('account_utility.phone_unavailable') }}</small></div>
            <div class="bkb-profile-readonly"><span>{{ __('account_utility.language') }}</span><strong>{{ $localeName }}</strong><small><a href="{{ route('account.settings.index') }}">{{ __('account_utility.change_in_settings') }}</a></small></div>
        </div>
        <p class="bkb-profile-truth-note">{{ __('account_utility.contact_help') }}</p>
    </section>

    <section class="bkb-card bkb-profile-assistance fade-up fade-up-3" aria-labelledby="assistance-title">
        <div>
            <div class="bkb-section-title">{{ __('account_utility.privacy_and_help') }}</div>
            <h2 id="assistance-title">{{ __('account_utility.account_requests') }}</h2>
            <p>{{ __('account_utility.account_requests_help') }}</p>
        </div>
        <div class="bkb-profile-actions">
            <a class="btn-secondary" href="{{ route('account.support.create') }}">{{ __('account_utility.create_request') }}</a>
            <a class="btn-secondary" href="{{ route('public.legal.privacy') }}">{{ __('account_utility.privacy') }}</a>
        </div>
    </section>
</div>
@endsection

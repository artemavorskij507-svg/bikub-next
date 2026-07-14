@extends('layouts.public-shell')
@section('title', 'Sign in')
@section('content')
<section class="shell-auth">
    <span class="shell-eyebrow">Secure account access</span>
    <h1>Sign in to BiKuBe</h1>
    <p>Continue to your account or worker cockpit. Admin users can use the Admin OS login.</p>
    <form method="POST" action="{{ route('login.store') }}" class="shell-form">
        @csrf
        <label>Email<input name="email" type="email" value="{{ old('email') }}" required autocomplete="email webauthn" autofocus></label>
        <label>Password
            <span class="shell-pw">
                <input name="password" type="password" required autocomplete="current-password" id="login-password">
                <button type="button" class="shell-pw-toggle" data-toggle-password="login-password" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </span>
        </label>
        <label class="shell-check"><input name="remember" type="checkbox"> Keep me signed in</label>
        @if($errors->any())<p class="shell-error" role="alert">{{ $errors->first() }}</p>@endif
        <button type="submit">Sign in</button>
        <button type="button" class="shell-secondary" data-passkey-login hidden>Sign in with a passkey</button>
        <p class="shell-error" role="alert" data-passkey-error></p>
    </form>
    <a class="shell-secondary" href="{{ route('filament.admin.auth.login') }}">Admin OS sign in</a>
</section>
@include('auth.partials.password-toggle-script')
@push('scripts')
    @vite('resources/js/passkey-login.ts')
@endpush
@endsection

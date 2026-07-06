@extends('layouts.public-shell')
@section('title', 'Create account')
@section('content')
<section class="shell-auth">
    <span class="shell-eyebrow">Customer access</span>
    <h1>Create your BiKuBe account</h1>
    <p>Create an account to access your orders, support conversations and documents. Existing guest orders must be linked by operations before they appear.</p>

    <form method="POST" action="{{ route('register.store') }}" class="shell-form">
        @csrf
        <label>Name<input name="name" type="text" value="{{ old('name') }}" required autocomplete="name" autofocus></label>
        <label>Email<input name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <label>Password
            <span class="shell-pw">
                <input name="password" type="password" required autocomplete="new-password" id="register-password">
                <button type="button" class="shell-pw-toggle" data-toggle-password="register-password" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </span>
        </label>
        <label>Confirm password
            <span class="shell-pw">
                <input name="password_confirmation" type="password" required autocomplete="new-password" id="register-password-confirmation">
                <button type="button" class="shell-pw-toggle" data-toggle-password="register-password-confirmation" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </span>
        </label>

        <p style="margin:.15rem 0 .35rem;color:var(--shell-muted);font-size:.82rem;line-height:1.5">
            By creating an account, you agree to use BiKuBe only for real service requests. Payment, BankID and automated order linking are not enabled on this page.
        </p>

        @if($errors->any())<p class="shell-error" role="alert">{{ $errors->first() }}</p>@endif
        <button type="submit">Create account</button>
    </form>

    <a class="shell-secondary" href="{{ route('login') }}">Already have an account? Sign in</a>
</section>
@include('auth.partials.password-toggle-script')
@endsection

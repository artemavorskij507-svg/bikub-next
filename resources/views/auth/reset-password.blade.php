@extends('layouts.public-shell')
@section('title', 'Reset password')
@section('content')
<section class="shell-auth">
    <span class="shell-eyebrow">Secure account recovery</span>
    <h1>Reset your password</h1>
    <p>Choose a strong, unique password for your BiKuBe account.</p>

    <form method="POST" action="{{ route('password.update') }}" class="shell-form">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <label>Email
            <input name="email" type="email" value="{{ old('email', $request->email) }}" required autocomplete="email" readonly>
        </label>
        <label>New password
            <input name="password" type="password" required autocomplete="new-password" autofocus>
        </label>
        <label>Confirm new password
            <input name="password_confirmation" type="password" required autocomplete="new-password">
        </label>

        @if($errors->any())<p class="shell-error" role="alert">{{ $errors->first() }}</p>@endif
        <button type="submit">Reset password</button>
    </form>

    <a class="shell-secondary" href="{{ route('login') }}">Back to sign in</a>
</section>
@endsection
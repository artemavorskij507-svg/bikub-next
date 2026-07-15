@extends('layouts.public-shell')
@section('title', 'Two-factor verification')
@section('content')
<section class="shell-auth">
    <span class="shell-eyebrow">Secure account access</span>
    <h1>Two-factor verification</h1>
    <p>Enter the authentication code from your authenticator app, or use one of your recovery codes.</p>
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="shell-form">
        @csrf
        <div data-code-field>
            <label>Authentication code<input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus></label>
        </div>
        <div data-recovery-field hidden>
            <label>Recovery code<input name="recovery_code" type="text" autocomplete="off"></label>
        </div>
        @if($errors->any())<p class="shell-error" role="alert">{{ $errors->first() }}</p>@endif
        <button type="submit">Verify</button>
        <button type="button" class="shell-secondary" data-toggle-recovery>Use a recovery code instead</button>
    </form>
</section>
<script>
(function () {
    var toggle = document.querySelector('[data-toggle-recovery]');
    var codeField = document.querySelector('[data-code-field]');
    var recoveryField = document.querySelector('[data-recovery-field]');
    if (!toggle || !codeField || !recoveryField) return;
    toggle.addEventListener('click', function () {
        var usingRecovery = !recoveryField.hidden;
        recoveryField.hidden = usingRecovery;
        codeField.hidden = !usingRecovery;
        toggle.textContent = usingRecovery ? 'Use a recovery code instead' : 'Use an authentication code instead';
    });
})();
</script>
@endsection

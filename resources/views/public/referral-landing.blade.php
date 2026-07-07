@extends('layouts.public-shell')
@section('title', 'Referral')
@section('content')
<div class="bikube-card">
    <h1>BiKuBe referral</h1>

    @if(!$enabled)
        <p class="bikube-notice">Referral program is not active in this pilot yet.</p>
    @elseif(!$valid)
        <p class="bikube-notice">This referral code is invalid or no longer active.</p>
    @else
        <p>You were invited with code <strong>{{ $code }}</strong>. Create an account to continue.</p>
        <a href="{{ route('register') }}" class="bikube-btn">Create account</a>
    @endif

    <p class="bikube-disclaimer">{{ $disclaimer }}</p>
</div>
@endsection

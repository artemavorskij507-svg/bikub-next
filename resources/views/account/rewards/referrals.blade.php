@extends('layouts.account-shell')
@section('title', 'Referrals')
@section('content')
<div class="bikube-card">
    <h1>Referral program</h1>

    @if(!$enabled)
        <p class="bikube-notice">
            Referral rewards are prepared but not active in this pilot yet.
            This page is disabled behind a feature flag.
        </p>
    @else
        <p>Your invite code: <strong>{{ $code->code }}</strong></p>
        <p>Invite link: <a href="{{ $referralLink }}">{{ $referralLink }}</a></p>

        <h2>Referred users</h2>
        @if($referrals->isEmpty())
            <p>No referrals yet.</p>
        @else
            <ul>
                @foreach($referrals as $r)
                    <li>
                        {{ $r->referred_user_id ?? 'pending' }}
                        — <span class="bikube-badge">{{ $r->status }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif

    <p class="bikube-disclaimer">{{ $disclaimer }}</p>
</div>
@endsection

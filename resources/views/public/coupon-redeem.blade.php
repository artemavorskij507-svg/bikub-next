@extends('layouts.public-shell')
@section('title', 'Coupon')
@section('content')
@php
    // Dark BiKuBe palette (mirrors css/theme-palette.css + account-public-shell.css)
    $bg = '#0b1c2e';
    $surface = '#0d263d';
    $card = '#0a1b2c';
    $line = '#1c3a52';
    $text = '#e8f1fb';
    $muted = '#8fa7c0';
    $accent = '#9cff3f';
    $accent2 = '#65b61d';
    $green = '#22c55e';
    $amber = '#f5bd54';
    $red = '#ef4444';
@endphp

<div style="max-width:560px;margin:0 auto;padding:1rem 1rem 7rem;color:{{ $text }};font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif">

    @if(!$enabled)
        <div style="background:{{ $card }};border:1px solid {{ $line }};border-radius:18px;padding:2.5rem 1.5rem;text-align:center">
            <div style="width:64px;height:64px;border-radius:18px;display:grid;place-items:center;margin:0 auto 1.2rem;background:rgba(245,189,84,.12);color:{{ $amber }}">
                <svg width="30" height="30"><use href="#i-lock"></use></svg>
            </div>
            <h1 style="font-size:1.5rem;margin:0 0 .5rem">Coupon program</h1>
            <p style="color:{{ $muted }};margin:0">Coupon program is not active in this pilot yet.</p>
        </div>
    @elseif(!$coupon)
        <div style="background:{{ $card }};border:1px solid {{ $line }};border-radius:18px;padding:2.5rem 1.5rem;text-align:center">
            <div style="width:64px;height:64px;border-radius:18px;display:grid;place-items:center;margin:0 auto 1.2rem;background:rgba(239,68,68,.12);color:{{ $red }}">
                <svg width="30" height="30"><use href="#i-support"></use></svg>
            </div>
            <h1 style="font-size:1.5rem;margin:0 0 .5rem">Coupon not found</h1>
            <p style="color:{{ $muted }};margin:0 0 1.5rem">This coupon code is invalid or no longer exists.</p>
            <a href="{{ url('/') }}" class="btn-primary" style="display:inline-block;text-decoration:none;padding:.7rem 1.2rem;border-radius:12px">Go to BiKuBe</a>
        </div>
    @else
        <div style="background:{{ $card }};border:1px solid {{ $line }};border-radius:18px;overflow:hidden">
            <div style="padding:1.5rem 1.25rem;background:radial-gradient(circle at top,rgba(156,255,63,.10),transparent 55%)">
                <span style="display:inline-block;font-size:.72rem;letter-spacing:.08em;text-transform:uppercase;color:{{ $accent }};background:rgba(156,255,63,.12);border:1px solid rgba(156,255,63,.3);padding:.3rem .6rem;border-radius:999px;margin-bottom:.75rem">BiKuBe coupon</span>
                <h1 style="font-size:1.6rem;line-height:1.2;margin:0 0 .5rem">{{ $coupon->title }}</h1>
                @if($coupon->description)
                    <p style="color:{{ $muted }};margin:0 0 1rem;font-size:.95rem">{{ $coupon->description }}</p>
                @endif

                @if($qrSvg)
                    <div style="background:#fff;border-radius:14px;padding:12px;display:inline-block;margin-bottom:1rem">
                        {!! $qrSvg !!}
                    </div>
                @endif

                <div style="margin-bottom:.25rem">
                    <code style="display:block;font-size:1.05rem;letter-spacing:.06em;padding:.7rem .9rem;border-radius:12px;background:{{ $bg }};border:1px solid {{ $line }};text-align:center">{{ $coupon->code }}</code>
                </div>
            </div>

            <div style="padding:0 1.25rem 1.5rem">
                @if($reason === 'valid')
                    <div style="display:inline-flex;align-items:center;gap:.4rem;font-size:.85rem;color:{{ $green }};background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.35);padding:.4rem .7rem;border-radius:999px;margin-bottom:1rem">
                        <span style="width:8px;height:8px;border-radius:50%;background:{{ $green }}"></span> Valid — ready to redeem
                    </div>

                    @if($redeem_success ?? false)
                        <div style="background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.4);border-radius:14px;padding:1rem;margin-bottom:1rem">
                            <div style="font-size:1.05rem;color:{{ $green }};font-weight:600;margin-bottom:.35rem">Coupon redeemed. Thank you!</div>
                            @if(!empty($redeem_success_data['redeemed_at']))
                                <div style="font-size:.82rem;color:{{ $muted }}">Redeemed at: {{ \Illuminate\Support\Carbon::parse($redeem_success_data['redeemed_at'])->format('d.m.Y H:i') }}</div>
                            @endif
                            @if(!empty($redeem_success_data['redemption_id']))
                                <div style="font-size:.82rem;color:{{ $muted }}">Reference: #{{ $redeem_success_data['redemption_id'] }}</div>
                            @endif
                        </div>
                    @endif

                    @if($errors->any())
                        <div style="background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);border-radius:12px;padding:.75rem 1rem;margin-bottom:1rem;color:#fca5a5;font-size:.9rem">
                            {{ $errors->first('coupon') }}
                        </div>
                    @endif

                    @auth
                        @if($canRedeem)
                            <div style="background:rgba(245,189,84,.08);border:1px solid rgba(245,189,84,.3);border-radius:12px;padding:.75rem .9rem;margin-bottom:1rem;font-size:.82rem;color:{{ $amber }}">
                                Confirm you are redeeming this coupon at the register for the customer. This action is recorded.
                            </div>
                            <form method="POST" action="{{ route('coupon.redeem.post', ['code' => $coupon->code]) }}">
                                @csrf
                                <button type="submit" class="btn-primary" style="width:100%;padding:1rem;font-size:1.05rem;font-weight:600;border-radius:14px;cursor:pointer">Redeem coupon</button>
                            </form>
                        @else
                            <div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.3);border-radius:12px;padding:.9rem 1rem;margin-bottom:1rem;font-size:.88rem;color:#fca5a5">
                                You are signed in, but not linked to this store partner. Only an authorized partner operator can redeem this coupon.
                            </div>
                        @endauth
                    @else
                        <div style="background:{{ $bg }};border:1px solid {{ $line }};border-radius:12px;padding:.9rem 1rem;margin-bottom:1rem;font-size:.88rem;color:{{ $muted }}">
                            <a href="{{ route('login') }}" style="color:{{ $accent }};text-decoration:none;font-weight:600">Sign in</a> as an authorized partner to redeem this coupon.
                        </div>
                    @endauth
                @else
                    @php
                        $reasonLabel = match($reason) {
                            'revoked' => 'This coupon is revoked.',
                            'expired' => 'This coupon is expired.',
                            'already_redeemed' => 'This coupon was already redeemed.',
                            'max_uses_reached' => 'This coupon has reached its usage limit.',
                            default => 'This coupon is not active.',
                        };
                    @endphp
                    <div style="background:rgba(245,189,84,.1);border:1px solid rgba(245,189,84,.35);border-radius:12px;padding:.9rem 1rem;margin-bottom:1rem;font-size:.9rem;color:{{ $amber }}">
                        {{ $reasonLabel }}
                    </div>
                @endif

                @if($coupon->terms)
                    <p style="font-size:.8rem;color:{{ $muted }};margin:1rem 0 0;line-height:1.5">{{ $coupon->terms }}</p>
                @endif
            </div>
        </div>
    @endif

    <p style="text-align:center;color:{{ $muted }};font-size:.75rem;margin:1.25rem .5rem 0">{{ $disclaimer }}</p>
</div>
@endsection

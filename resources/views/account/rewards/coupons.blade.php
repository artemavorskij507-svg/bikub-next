@extends('layouts.account')

@section('title', 'My coupons')

@section('account_content')
@php
    $card = 'background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:20px;padding:1.2rem;box-shadow:0 18px 50px rgba(0,0,0,.18)';
    $muted = 'rgba(229,231,235,.68)';
@endphp

<div style="display:grid;gap:1rem">
    <section style="{{ $card }}">
        <div style="display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;flex-wrap:wrap">
            <div>
                <p style="font-size:.78rem;letter-spacing:.08em;text-transform:uppercase;color:#9cff3f;margin:0 0 .45rem">BiKuBe Rewards</p>
                <h1 style="font-size:1.65rem;margin:0 0 .45rem;color:#fff">My coupons</h1>
                <p style="margin:0;color:{{ $muted }};font-size:.95rem;line-height:1.5">Coupons assigned to your account. QR codes contain only opaque coupon identifiers — no customer id, email, or phone.</p>
            </div>
            <div style="display:flex;gap:.6rem;flex-wrap:wrap">
                <a href="{{ route('account.rewards.referrals') }}" style="color:#9cff3f;text-decoration:none;font-weight:600">Referrals</a>
                <a href="{{ route('account.rewards.loyalty') }}" style="color:#9cff3f;text-decoration:none;font-weight:600">Loyalty</a>
            </div>
        </div>
    </section>

    @forelse($coupons as $coupon)
        <article style="{{ $card }}">
            <div style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:1rem;align-items:start">
                <div>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin-bottom:.55rem">
                        <span style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;color:#9cff3f;background:rgba(156,255,63,.12);border:1px solid rgba(156,255,63,.28);border-radius:999px;padding:.25rem .55rem">{{ $coupon->status }}</span>
                        @if($coupon->storePartner)
                            <span style="font-size:.8rem;color:{{ $muted }}">{{ $coupon->storePartner->name }}</span>
                        @endif
                    </div>
                    <h2 style="font-size:1.15rem;color:#fff;margin:0 0 .4rem">{{ $coupon->title }}</h2>
                    @if($coupon->description)
                        <p style="color:{{ $muted }};font-size:.9rem;line-height:1.5;margin:0 0 .75rem">{{ $coupon->description }}</p>
                    @endif
                    <code style="display:inline-block;font-size:1rem;letter-spacing:.06em;padding:.6rem .8rem;border-radius:12px;background:rgba(0,0,0,.28);border:1px solid rgba(255,255,255,.08);color:#fff">{{ $coupon->code }}</code>
                    <div style="display:grid;gap:.25rem;margin-top:.75rem;color:{{ $muted }};font-size:.85rem">
                        <span>Uses: {{ $coupon->uses_count }} / {{ $coupon->max_uses }}</span>
                        @if($coupon->expires_at)
                            <span>Expires: {{ $coupon->expires_at->format('d.m.Y H:i') }}</span>
                        @endif
                    </div>
                    @if($coupon->terms)
                        <p style="font-size:.8rem;color:{{ $muted }};line-height:1.5;margin:.8rem 0 0">Terms apply in BiKuBe Rewards.</p>
                    @endif
                </div>
                @if(!empty($qrSvgByCoupon[$coupon->uuid]))
                    <div style="background:#fff;border-radius:16px;padding:.75rem;line-height:0;max-width:150px">
                        {!! $qrSvgByCoupon[$coupon->uuid] !!}
                    </div>
                @endif
            </div>
        </article>
    @empty
        <section style="{{ $card }};text-align:center">
            <h2 style="font-size:1.15rem;color:#fff;margin:0 0 .4rem">No assigned coupons yet</h2>
            <p style="margin:0;color:{{ $muted }};font-size:.92rem">When BiKuBe assigns a coupon to your account, it will appear here. No fake coupons or fake counts are shown.</p>
        </section>
    @endforelse
</div>
@endsection

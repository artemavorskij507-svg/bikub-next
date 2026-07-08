@extends('layouts.public-shell')
@section('title', 'Coupon')
@section('content')
<div class="bikube-card" style="max-width:560px;margin:2.5rem auto;padding:0;overflow:hidden">

    @if(!$enabled)
        <div style="padding:2.5rem 2rem;text-align:center">
            <div style="width:64px;height:64px;border-radius:18px;display:grid;place-items:center;margin:0 auto 1.2rem;background:rgba(245,189,84,.12);color:var(--amber,#f5bd54)">
                <svg width="30" height="30"><use href="#i-lock"></use></svg>
            </div>
            <h1 style="font-size:1.5rem;margin:0 0 .5rem">Coupon program</h1>
            <p style="color:var(--muted);margin:0">Coupon program is not active in this pilot yet.</p>
        </div>
    @elseif(!$coupon)
        <div style="padding:2.5rem 2rem;text-align:center">
            <div style="width:64px;height:64px;border-radius:18px;display:grid;place-items:center;margin:0 auto 1.2rem;background:rgba(239,68,68,.12);color:#ef4444">
                <svg width="30" height="30"><use href="#i-support"></use></svg>
            </div>
            <h1 style="font-size:1.5rem;margin:0 0 .5rem">Coupon not found</h1>
            <p style="color:var(--muted);margin:0 0 1.5rem">This coupon code is invalid or no longer exists.</p>
            <a href="{{ url('/') }}" class="btn-primary">Go to BiKuBe</a>
        </div>
    @else
        <div class="bkb-hero bkb-hero-compact" style="border-radius:0;margin:0">
            <div class="bkb-hero-aurora"></div>
            <div class="bkb-hero-content" style="align-items:flex-start;text-align:left">
                <span class="chip-blue" style="margin-bottom:.75rem">BiKuBe coupon</span>
                <h1 class="bkb-hero-greeting" style="font-size:1.7rem">{{ $coupon->title }}</h1>
                @if($coupon->description)
                    <p class="bkb-hero-sub" style="margin-bottom:1rem">{{ $coupon->description }}</p>
                @endif

                @if($qrSvg)
                    <div style="background:#fff;border-radius:14px;padding:10px;display:inline-block;margin-bottom:1rem">
                        {!! $qrSvg !!}
                    </div>
                @endif

                <div style="margin-bottom:1rem">
                    <code style="font-size:1.05rem;letter-spacing:.06em;padding:.6rem .9rem;border-radius:12px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1)">{{ $coupon->code }}</code>
                </div>

                @if($reason === 'valid')
                    <div class="chip-green" style="margin-bottom:1rem">Valid — ready to redeem at partner</div>
                    <p style="color:var(--muted);font-size:.85rem;margin:0">
                        Redemption is prepared but disabled in this pilot step (partner sign-in not ready).
                    </p>
                @else
                    <div class="chip-amber" style="margin-bottom:1rem">
                        @switch($reason)
                            @case('revoked') Revoked @break
                            @case('expired') Expired @break
                            @case('already_redeemed') Already redeemed @break
                            @case('max_uses_reached') Used up @break
                            @default Not active @endswitch
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div style="padding:.25rem 2rem 2rem">
        <p class="bikube-disclaimer" style="margin:.5rem 0 0;text-align:center">{{ $disclaimer }}</p>
    </div>
</div>
@endsection

@extends('layouts.account-shell')
@section('title', __('account_rewards_ui.coupon_title'))
@section('content')
<div class="bkb-rewards-page"><nav class="bkb-breadcrumbs"><a href="{{ route('account.rewards.index') }}">{{ __('account_rewards_ui.back') }}</a><span>/</span><span>{{ __('account_rewards_ui.coupon_title') }}</span></nav>
<header class="bkb-page-header"><div><h1>{{ __('account_rewards_ui.coupon_title') }}</h1><p>{{ __('account_rewards_ui.coupon_intro') }}</p></div></header>
@forelse($coupons as $coupon)
@php($statusKey=in_array($coupon->status,['issued','paid','refunded'],true)?$coupon->status:'status_recorded')
<article class="bkb-card bkb-coupon"><div><span class="chip chip-muted">{{ __('account_rewards_ui.'.$statusKey) }}</span><h2>{{ $coupon->title }}</h2>@if($coupon->description)<p>{{ $coupon->description }}</p>@endif<code>{{ $coupon->code }}</code><div class="bkb-coupon-meta"><span>{{ __('account_rewards_ui.uses') }}: {{ $coupon->uses_count }} / {{ $coupon->max_uses }}</span>@if($coupon->expires_at)<span>{{ __('account_rewards_ui.expires_at') }}: {{ $coupon->expires_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</span>@endif</div>@if($coupon->terms)<p>{{ __('account_rewards_ui.terms') }}</p>@endif</div>@if(!empty($qrSvgByCoupon[$coupon->uuid]))<div class="bkb-coupon-qr">{!! $qrSvgByCoupon[$coupon->uuid] !!}</div>@endif</article>
@empty<section class="bkb-card"><p class="bkb-muted">{{ __('account_rewards_ui.no_coupons') }}</p></section>@endforelse
</div>
@push('styles')<style>.bkb-rewards-page{max-width:1100px;margin:auto;display:grid;gap:1rem;min-width:0}.bkb-page-header h1,.bkb-coupon h2{margin:.3rem 0}.bkb-page-header p,.bkb-coupon p{color:var(--muted);line-height:1.5}.bkb-coupon{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:1rem}.bkb-coupon code{display:inline-block;max-width:100%;overflow-wrap:anywhere;padding:.6rem .8rem;border-radius:10px;background:rgba(0,0,0,.25)}.bkb-coupon-meta{display:flex;gap:1rem;flex-wrap:wrap;color:var(--muted);font-size:.84rem;margin-top:.75rem}.bkb-coupon-qr{background:#fff;border-radius:14px;padding:.6rem;align-self:start;max-width:150px;overflow:hidden}.bkb-coupon-qr svg{display:block;max-width:100%;height:auto}.bkb-muted{color:var(--muted)}@media(max-width:540px){.bkb-coupon{grid-template-columns:minmax(0,1fr)}.bkb-coupon-qr{max-width:120px}}</style>@endpush
@endsection

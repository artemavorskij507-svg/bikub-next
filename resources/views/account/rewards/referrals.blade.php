@extends('layouts.account-shell')
@section('title', __('account_rewards_ui.ref_title'))
@section('content')
<div class="bkb-rewards-page">
<nav class="bkb-breadcrumbs"><a href="{{ route('account.rewards.index') }}">{{ __('account_rewards_ui.back') }}</a><span>/</span><span>{{ __('account_rewards_ui.ref_title') }}</span></nav>
<header class="bkb-page-header"><div><h1>{{ __('account_rewards_ui.ref_title') }}</h1><p>{{ __('account_rewards_ui.ref_intro') }}</p></div></header>
@if(!($enabled ?? false))
<section class="bkb-card bkb-reward-paused"><h2>{{ __('account_rewards_ui.paused_title') }}</h2><p>{{ __('account_rewards_ui.ref_unavailable') }}</p></section>
@else
<section class="bkb-card bkb-ref-code"><div><label>{{ __('account_rewards_ui.code') }}</label><code>{{ $code->code }}</code></div><div class="bkb-ref-link"><label>{{ __('account_rewards_ui.link') }}</label><code>{{ $referralLink }}</code></div><button type="button" class="btn-primary" data-copy="{{ $referralLink }}">{{ __('account_rewards_ui.copy') }}</button></section>
<section class="bkb-card"><h2>{{ __('account_rewards_ui.recorded_referrals') }}</h2>
@forelse($referrals as $referral)
@php($statusKey=in_array($referral->status,['registered','qualified','in_review'],true)?$referral->status:'unknown')
<div class="bkb-reward-row"><div><strong>{{ __('account_rewards_ui.privacy_ref') }} #{{ $loop->iteration }}</strong><p>{{ $referral->created_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}</p></div><span class="chip chip-muted">{{ __('account_rewards_ui.'.$statusKey) }}</span></div>
@empty<p class="bkb-muted">{{ __('account_rewards_ui.no_referrals') }}</p>@endforelse
</section>
@endif
</div>
@push('styles')<style>
.bkb-rewards-page{max-width:1100px;margin:auto;display:grid;gap:1rem;min-width:0}.bkb-page-header h1,.bkb-rewards-page h2{margin:.25rem 0}.bkb-page-header p,.bkb-rewards-page p{color:var(--muted);line-height:1.55}.bkb-reward-paused{border-color:rgba(245,189,84,.35)}.bkb-ref-code{display:grid;grid-template-columns:minmax(0,.65fr) minmax(0,1.35fr) auto;gap:1rem;align-items:end;min-width:0}.bkb-ref-code label{display:block;color:var(--muted);font-size:.78rem;margin-bottom:.35rem}.bkb-ref-code code{display:block;padding:.7rem;border-radius:10px;background:rgba(255,255,255,.05);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}.bkb-ref-link{min-width:0}.bkb-reward-row{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.85rem 0;border-top:1px solid var(--line)}.bkb-reward-row p{margin:.2rem 0 0;font-size:.82rem}.bkb-muted{color:var(--muted)}@media(max-width:700px){.bkb-ref-code{grid-template-columns:minmax(0,1fr)}.bkb-ref-code .btn-primary{width:100%}}
</style>@endpush
@push('scripts')<script>document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',()=>navigator.clipboard?.writeText(button.dataset.copy)));</script>@endpush
@endsection

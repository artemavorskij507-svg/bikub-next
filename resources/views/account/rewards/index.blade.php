@extends('layouts.account-shell')
@section('title', __('account_rewards_ui.title'))
@section('content')
<div class="bkb-rewards-page">
  <header class="bkb-page-header">
    <div><span class="shell-eyebrow">{{ __('account_rewards_ui.eyebrow') }}</span><h1>{{ __('account_rewards_ui.title') }}</h1><p>{{ __('account_rewards_ui.intro') }}</p></div>
  </header>
  <section class="bkb-card bkb-reward-paused" aria-labelledby="reward-state-title">
    <h2 id="reward-state-title">{{ __('account_rewards_ui.paused_title') }}</h2><p>{{ __('account_rewards_ui.paused_body') }}</p>
  </section>
  <section class="bkb-reward-links" aria-label="{{ __('account_rewards_ui.title') }}">
    @foreach([
      ['route'=>'account.rewards.referrals','title'=>'referrals','desc'=>'referrals_desc'],
      ['route'=>'account.rewards.coupons','title'=>'coupons','desc'=>'coupons_desc'],
      ['route'=>'account.rewards.benefits','title'=>'benefits','desc'=>'benefits_desc'],
      ['route'=>'account.rewards.loyalty','title'=>'loyalty','desc'=>'loyalty_desc'],
    ] as $item)
      <a class="bkb-card bkb-reward-link" href="{{ route($item['route']) }}"><div><h2>{{ __('account_rewards_ui.'.$item['title']) }}</h2><p>{{ __('account_rewards_ui.'.$item['desc']) }}</p></div><span class="btn-secondary">{{ __('account_rewards_ui.open') }}</span></a>
    @endforeach
  </section>
  <section class="bkb-card"><h2>{{ __('account_rewards_ui.history') }}</h2>
    @forelse($history as $row)<div class="bkb-reward-row"><div><strong>{{ __('account_rewards_ui.entry_change') }}</strong><p>{{ $row->created_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</p></div><span>{{ $row->points_delta >= 0 ? '+' : '' }}{{ $row->points_delta }}</span></div>@empty<p class="bkb-muted">{{ __('account_rewards_ui.empty_history') }}</p>@endforelse
  </section>
</div>
@push('styles')<style>
.bkb-rewards-page{max-width:1100px;margin:auto;display:grid;gap:1rem}.bkb-page-header h1,.bkb-rewards-page h2{margin:.25rem 0}.bkb-page-header p,.bkb-rewards-page p{color:var(--muted);line-height:1.55}.bkb-reward-paused{border-color:rgba(245,189,84,.35)}.bkb-reward-links{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}.bkb-reward-link{color:inherit;text-decoration:none;display:flex;align-items:center;justify-content:space-between;gap:1rem;min-width:0}.bkb-reward-link p{margin:.35rem 0 0}.bkb-reward-row{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.85rem 0;border-top:1px solid var(--line)}.bkb-reward-row p{margin:.2rem 0 0;font-size:.82rem}.bkb-muted{color:var(--muted)}@media(max-width:700px){.bkb-reward-links{grid-template-columns:1fr}.bkb-reward-link{align-items:flex-start;flex-direction:column}.bkb-reward-link .btn-secondary{width:100%;justify-content:center}}
</style>@endpush
@endsection

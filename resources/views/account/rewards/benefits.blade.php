@extends('layouts.account-shell')

@section('title', 'Rewards benefits')

@section('content')
<section class="shell-card">
    <span class="shell-eyebrow">BiKuBe Rewards</span>
    <h1>Benefits</h1>
    <p>Points are internal benefit units. They cannot be withdrawn as cash, transferred, paid to workers, or used through /wallet.</p>
    @unless($activated)
        <p><strong>Implemented, not activated.</strong> Catalog benefits are visible for review, but production redemption remains blocked until final owner activation.</p>
    @endunless
    <p>Available points: <strong>{{ number_format((int) optional($balance)->points_balance) }}</strong> · Reserved: <strong>{{ number_format((int) optional($balance)->points_pending) }}</strong></p>
</section>

<section class="shell-card">
    <h2>Benefit catalog</h2>
    <dl class="request-summary">
        @foreach($catalog as $policy)
            <div>
                <dt>{{ $policy['name'] }}</dt>
                <dd>{{ $policy['points_cost'] }} points · maximum {{ number_format($policy['cap_ore'] / 100, 2) }} NOK</dd>
            </div>
        @endforeach
    </dl>

    @if($activated && $orders->isNotEmpty())
        <form method="post" action="{{ route('account.rewards.benefits.reserve') }}">
            @csrf
            <label for="benefit-order">Order</label>
            <select id="benefit-order" name="order_id" required>
                @foreach($orders as $order)
                    <option value="{{ $order->id }}">{{ $order->order_number }}</option>
                @endforeach
            </select>

            <label for="benefit-key">Benefit</label>
            <select id="benefit-key" name="benefit_key" required>
                @foreach($catalog as $key => $policy)
                    <option value="{{ $key }}">{{ $policy['name'] }} — {{ $policy['points_cost'] }} points</option>
                @endforeach
            </select>
            <button type="submit">Apply benefit</button>
        </form>
    @endif
</section>

<section class="shell-card">
    <h2>Referral first-order benefits</h2>
    @forelse($entitlements as $item)
        <p>
            <strong>{{ str($item->status)->title() }}</strong>
            · expires {{ optional($item->expires_at)->format('Y-m-d H:i') }}
            @if($item->discount_ore)
                · snapshot {{ number_format($item->discount_ore / 100, 2) }} NOK
            @endif
        </p>
    @empty
        <p>No referral first-order benefit is currently attached to this account.</p>
    @endforelse
</section>

<section class="shell-card">
    <h2>Point benefit history</h2>
    @forelse($redemptions as $item)
        <p>{{ data_get($item->policy_snapshot, 'name', $item->benefit_key) }} · {{ $item->points_cost }} points · <strong>{{ str($item->status)->title() }}</strong></p>
    @empty
        <p>No point benefits have been reserved or used.</p>
    @endforelse
</section>
@endsection

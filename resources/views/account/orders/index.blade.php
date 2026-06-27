@extends('layouts.account-shell')

@section('title', 'My orders')

@section('content')

<header style="margin-bottom:1.5rem">
    <span class="shell-eyebrow">Customer account</span>
    <h1 style="margin:.35rem 0 .4rem;font-size:clamp(1.6rem,4vw,2.4rem);font-weight:950">My orders</h1>
    <p style="margin:0;color:var(--shell-muted)">Orders linked to your verified account.</p>
</header>

@forelse($orders as $order)
    <article class="shell-card" style="display:grid;grid-template-columns:1fr auto;gap:.85rem;align-items:center;margin-bottom:.65rem">
        <a href="{{ route('account.orders.show', $order) }}"
           style="display:block;text-decoration:none;color:inherit">
            <div>
                <strong>{{ $order->order_number }}</strong>
                @php
                    $latestPayment = $order->paymentRecords->sortByDesc('created_at')->first();
                    $assignment = $order->dispatchAssignments->whereIn('status', ['assigned','accepted'])->first();
                    $eventTypes = $order->dispatchEvents->pluck('event_type')->all();
                    $proof = $order->completionProofs->sortByDesc('created_at')->first();
                    $proofStatus = (string) ($proof?->status ?? '');
                    $proofSubmitted = in_array($proofStatus, ['submitted', 'accepted', 'disputed'], true);
                    $paymentCopy = (($order->payment_status?->value ?? $order->payment_status) === 'reserved' || (string)($latestPayment?->status) === 'reserved')
                        ? 'Payment reserved — charged after completed delivery'
                        : 'Payment not reserved yet';
                    $opsCopy = $proofSubmitted
                        ? ($proofStatus === 'accepted' ? 'Delivery confirmed' : ($proofStatus === 'disputed' ? 'Problem reported — support review' : 'Proof submitted — customer review pending'))
                        : ((in_array('worker.started', $eventTypes, true) || (($order->status?->value ?? $order->status) === 'in_progress'))
                            ? 'Shopping in progress'
                            : ($assignment ? ($assignment->status === 'accepted' ? 'Worker accepted' : 'Worker assigned — waiting for acceptance') : 'Waiting for dispatch'));
                @endphp
                <p style="margin:.2rem 0 0;color:var(--shell-muted);font-size:.85rem">
                    {{ $order->scenario?->title ?? $order->service_scenario_key }}
                    - {{ $order->created_at?->format('d M Y') }}
                </p>
                <p style="margin:.25rem 0 0;color:var(--shell-muted);font-size:.8rem">{{ $paymentCopy }} - {{ $opsCopy }}</p>
            </div>
        </a>
        <div style="display:grid;gap:.45rem;justify-items:end">
            <span style="display:inline-flex;border:1px solid rgba(37,220,145,.28);border-radius:999px;background:rgba(37,220,145,.08);padding:.22rem .6rem;color:var(--bkb-accent,#25dc91);font-size:.72rem;font-weight:900;text-transform:uppercase;white-space:nowrap">
                {{ str($order->status->value)->replace('_', ' ')->title() }}
            </span>
            <a href="{{ route('public.orders.status', $order->order_number) }}"
               style="font-size:.78rem;color:var(--bkb-accent,#25dc91);text-decoration:none;white-space:nowrap">
                Public status ->
            </a>
        </div>
    </article>
@empty
    <article class="shell-card" style="text-align:center;padding:3rem 1.5rem">
        <p style="margin:0;color:var(--shell-muted)">No orders are linked to this account.</p>
        <a href="/" style="display:inline-flex;margin-top:1rem;padding:.65rem 1.1rem;border-radius:6px;text-decoration:none;border:1px solid var(--shell-line);color:var(--shell-text)">Browse services</a>
    </article>
@endforelse

@endsection

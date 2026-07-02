@extends('layouts.account-shell')
@section('title', 'Manual quote payment reservation')
@section('content')
@php
    $displayPayment = $payment ?? ($latestPayment ?? null);
    $testModeRealCustomerBlocked = ($stripeIsTestMode ?? false) && !($isUatOrder ?? false);
    $effectiveBlockers = $blockers;
    if ($testModeRealCustomerBlocked) {
        $effectiveBlockers[] = 'Real customer card reservation is blocked while Stripe is in test mode. Use only approved UAT orders until owner approves Stripe live mode.';
    }
    $clientSecret = $payment?->metadata['stripe_client_secret'] ?? null;
    $canConfirm = $payment && $payment->status === 'intent_created' && $clientSecret && empty($effectiveBlockers) && ! $testModeRealCustomerBlocked;
    $cleanupNote = $displayPayment?->metadata['uat_cleanup'] ?? false;
@endphp
<section class="shell-stack">
    <article class="shell-card">
        <span class="shell-eyebrow">Manual quote payment</span>
        <h1>Card reservation for quote {{ $quote?->quote_number }}</h1>
        <p>This page can reserve an accepted quote by card only when the order is approved for payment reservation. Reservation is not capture: no money is captured here, no invoice is created, and no worker is dispatched from this payment step.</p>
        @if(session('status'))<p><strong>{{ session('status') }}</strong></p>@endif
        @if($errors->any())<div class="shell-alert"><strong>Blocked:</strong> {{ $errors->first() }}</div>@endif
        <dl class="request-summary">
            <div><dt>Order</dt><dd>{{ $order->order_number }}</dd></div>
            <div><dt>Quote status</dt><dd>{{ str($quote?->status ?? 'missing')->replace('_',' ')->title() }}</dd></div>
            <div><dt>Amount to reserve</dt><dd>{{ number_format((float) ($quote?->total ?? 0), 2) }} {{ $quote?->currency ?? $order->currency }}</dd></div>
            <div><dt>Order payment status</dt><dd>{{ $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : $order->payment_status }}</dd></div>
            <div><dt>Card reservation status</dt><dd>{{ $displayPayment?->status ? str($displayPayment->status)->replace('_',' ')->title() : 'Not started' }}</dd></div>
        </dl>
    </article>
    <article class="shell-card">
        <h2>Readiness</h2>
        @if($cleanupNote)
            <div class="shell-alert"><strong>Test reservation canceled.</strong> This UAT card reservation was canceled after rehearsal and is not capturable. No payment can be taken from this test order.</div>
        @endif
        @if($effectiveBlockers)<ul>@foreach($effectiveBlockers as $blocker)<li>{{ $blocker }}</li>@endforeach</ul>@else<p>Ready to start card reservation. Confirmation uses manual capture. No capture happens on this page.</p>@endif
        @if(!$payment && empty($effectiveBlockers))
            <form method="post" action="{{ route('account.orders.manual-quote.payment.reserve', $order) }}">@csrf<button type="submit">Start card reservation</button><p>No capture, dispatch, invoice, payout or settlement happens here.</p></form>
        @elseif($payment && $payment->status === 'reserved')
            <p><strong>Card reservation confirmed.</strong> No money has been captured yet. Dispatch is a separate operational step.</p>
        @elseif($canConfirm)
            <div id="payment-element"></div><button type="button" id="confirm-card-reservation">Confirm card reservation</button><p id="payment-message">Confirm the card reservation. No capture will happen here.</p>
        @elseif($payment)
            <p>Card reservation exists but is not ready for confirmation. Current status: {{ $payment->status }}.</p>
        @elseif($displayPayment && $displayPayment->status === 'failed')
            <p><strong>Card reservation canceled or failed.</strong> This order is not capturable. Contact BiKuBe support if this was not expected.</p>
        @endif
    </article>
    <p><a href="{{ route('account.orders.show', $order) }}">Back to order</a></p>
</section>
@if($canConfirm)
<script src="https://js.stripe.com/v3/"></script>
<script>
(() => {
    const stripe = Stripe(@json($stripePublishableKey));
    const elements = stripe.elements({ clientSecret: @json($clientSecret) });
    const paymentElement = elements.create('payment');
    paymentElement.mount('#payment-element');
    const button = document.getElementById('confirm-card-reservation');
    const message = document.getElementById('payment-message');
    button.addEventListener('click', async () => {
        button.disabled = true; message.textContent = 'Confirming card reservation...';
        const returnUrl = new URL(window.location.href); returnUrl.searchParams.set('stripe_return', '1');
        const result = await stripe.confirmPayment({ elements, confirmParams: { return_url: returnUrl.toString() }, redirect: 'if_required' });
        if (result.error) { message.textContent = result.error.message || 'Card confirmation failed.'; button.disabled = false; return; }
        const intentId = result.paymentIntent && result.paymentIntent.id;
        if (! intentId) { message.textContent = 'Card confirmation did not return a verifiable reservation.'; button.disabled = false; return; }
        const verify = await fetch(@json(route('account.orders.manual-quote.payment.verify', $order)), { method: 'POST', headers: {'Content-Type': 'application/json','X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token()),'Accept': 'application/json'}, body: JSON.stringify({ payment_intent: intentId }) });
        const data = await verify.json();
        if (! verify.ok || ! data.ok) { message.textContent = data.message || 'Reservation verification failed.'; button.disabled = false; return; }
        message.textContent = data.message || 'Card reservation confirmed. No money has been captured.'; window.location.reload();
    });
})();
</script>
@endif
@endsection

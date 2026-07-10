@php
    $quote = $order->priceQuotes()->latest('id')->first();
    $isManualQuote = $quote && in_array($quote->status, ['quote_prepared', 'quote_sent', 'quote_accepted', 'quote_declined'], true);
    $canDecideQuote = $quote && in_array($quote->status, ['quote_prepared', 'quote_sent'], true)
        && ! $quote->accepted_at
        && ! $quote->expires_at?->isPast()
        && $order->payment_status === \App\Enums\PaymentStatus::NotRequired
        && ! in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Completed], true);
    $inputs = $quote?->calculation_inputs ?? [];
    $intake = $order->metadata['intake'] ?? [];
    $duplicatePaymentExists = $order->paymentRecords()->whereIn('status', ['intent_created', 'pending', 'reserved', 'paid', 'captured'])->exists();
    $stripeConfigured = filled(config('services.stripe.secret')) && filled(config('services.stripe.key'));
    $vippsSettings = rescue(fn () => app(\App\Settings\OperationsSettings::class), null, report: false);
    $vippsMerchantSetupMissing = ! $vippsSettings
        || $vippsSettings->payment_provider_key !== 'vipps_mobilepay_sandbox'
        || blank($vippsSettings->vipps_mobilepay_merchant_serial_number)
        || blank($vippsSettings->vipps_mobilepay_return_url)
        || blank($vippsSettings->vipps_mobilepay_callback_url)
        || ! $vippsSettings->vipps_mobilepay_outbound_http_allowed;
    $paymentReadiness = [
        'quote accepted' => $quote?->status === 'quote_accepted',
        'accepted_at exists' => (bool) $quote?->accepted_at,
        'total > 0' => (float) ($quote?->total ?? 0) > 0,
        'payment_status = pending' => $order->payment_status === \App\Enums\PaymentStatus::Pending,
        'customer owns order' => auth()->check() && $order->customer_id === auth()->id(),
        'no duplicate card reservation' => ! $duplicatePaymentExists,
        'order not cancelled/completed' => ! in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Completed], true),
        'Stripe configured' => $stripeConfigured,
        'manual quote payment bridge approved' => true,
        'Vipps merchant setup complete' => ! $vippsMerchantSetupMissing,
    ];
@endphp

@if($isManualQuote)
<article class="shell-card" aria-labelledby="manual-quote-heading">
    <span class="shell-eyebrow">Manual quote</span>
    <h2 id="manual-quote-heading">Prepared quote</h2>

    @if(in_array($quote->status, ['quote_prepared', 'quote_sent'], true))
        <p>This quote is prepared for your review. It is not accepted yet, payment is not reserved yet, and no worker is dispatched from this quote display.</p>
    @elseif($quote->status === 'quote_accepted')
        <p><strong>Quote accepted.</strong> Next step is payment reservation. This page did not reserve payment and did not charge any money.</p>
    @elseif($quote->status === 'quote_declined')
        <p><strong>Quote declined.</strong> Dispatcher may contact you or cancel the request manually. No payment was reserved.</p>
    @endif

    <dl class="request-summary">
        <div><dt>Quote status</dt><dd>{{ str($quote->status)->replace('_',' ')->title() }}{{ in_array($quote->status, ['quote_prepared', 'quote_sent'], true) ? ' · waiting for customer review' : '' }}</dd></div>
        <div><dt>Quote number</dt><dd>{{ $quote->quote_number }}</dd></div>
        <div><dt>Subtotal</dt><dd>{{ number_format((float) $quote->subtotal, 2) }} {{ $quote->currency }}</dd></div>
        @if((float) $quote->discounts_total > 0)<div><dt>BiKuBe benefits</dt><dd>−{{ number_format((float) $quote->discounts_total, 2) }} {{ $quote->currency }}</dd></div>@endif
        <div><dt>Total amount</dt><dd><strong>{{ number_format((float) $quote->total, 2) }} {{ $quote->currency }}</strong></dd></div>
        @if($quote->expires_at)<div><dt>Expires at</dt><dd>{{ $quote->expires_at->format('Y-m-d H:i') }}</dd></div>@endif
        @if($quote->accepted_at)<div><dt>Accepted at</dt><dd>{{ $quote->accepted_at->format('Y-m-d H:i') }}</dd></div>@endif
    </dl>

    <h3>Quote note</h3>
    <p>{{ $inputs['customer_note'] ?? 'BiKuBe prepared this manual quote. Acceptance and payment are separate next steps.' }}</p>

    <dl class="request-summary">
        @if(!empty($inputs['included']))<div><dt>Included</dt><dd>{{ $inputs['included'] }}</dd></div>@endif
        @if(!empty($inputs['excluded']))<div><dt>Excluded / conditions</dt><dd>{{ $inputs['excluded'] }}</dd></div>@endif
        @if(!empty($inputs['customer_decline_reason']))<div><dt>Your decline reason</dt><dd>{{ $inputs['customer_decline_reason'] }}</dd></div>@endif
        <div><dt>Service summary</dt><dd>{{ $order->scenario?->title ?? $order->service_scenario_key }}</dd></div>
        @if(!empty($intake['task_description']) || !empty($intake['item_description']) || !empty($intake['inventory_notes']))
            <div><dt>Customer request</dt><dd>{{ $intake['task_description'] ?? $intake['item_description'] ?? $intake['inventory_notes'] }}</dd></div>
        @endif
        @if(!empty($intake['pickup_address']) || !empty($intake['task_location']))<div><dt>Pickup / from</dt><dd>{{ $intake['pickup_address'] ?? $intake['task_location'] }}</dd></div>@endif
        @if(!empty($intake['dropoff_address']))<div><dt>Drop-off / to</dt><dd>{{ $intake['dropoff_address'] }}</dd></div>@endif
    </dl>

    @if(!empty($quote->breakdown))
        <h3>Quote breakdown</h3>
        <dl class="request-summary">
            @foreach($quote->breakdown as $line)
                <div><dt>{{ $line['label'] ?? $line['code'] ?? 'Quote line' }}</dt><dd>{{ number_format((float) ($line['amount'] ?? 0), 2) }} {{ $quote->currency }}</dd></div>
            @endforeach
        </dl>
    @endif

    <div class="shell-card" style="margin-top:14px">
        <h3>Payment truth</h3>
        <ul>
            @if($quote->status === 'quote_accepted')
                <li>Quote accepted. Payment reservation is the next separate step.</li>
                <li>This is not paid yet and payment is not reserved yet.</li>
            @elseif($quote->status === 'quote_declined')
                <li>Quote declined. Payment remains not reserved.</li>
            @else
                <li>This is not paid yet.</li>
                <li>Payment is not reserved yet.</li>
                <li>Accepting the quote and payment reservation are separate next steps.</li>
            @endif
            <li>No worker is dispatched from this quote action.</li>
            <li>No charge is made at this stage.</li>
        </ul>

        @if($quote->status === 'quote_accepted')
            <div class="shell-card" style="margin-top:14px">
                <h3>Payment reservation readiness</h3>
                <p>No card reservation has been created yet. No payment has been started. Card and Vipps reservation options are shown below for your reference — payment reservation is blocked until owner approves the next step.</p>

                <dl class="request-summary">
                    <div>
                        <dt>Card reservation</dt>
                        <dd><strong>Ready after owner approval of Stripe reservation bridge</strong><br>Card payment can reserve the quoted amount first. The money is not taken until the service is completed and confirmed.</dd>
                    </div>
                    <div>
                        <dt>Vipps</dt>
                        <dd><strong>Not available yet — merchant setup required</strong><br>You may have Vipps on your phone, but BiKuBe must have Vipps merchant API keys, Merchant Serial Number, return URL, callback URL and verified webhook handling before Vipps can be used in the platform.</dd>
                    </div>
                </dl>

                <h4>Readiness checklist</h4>
                <dl class="request-summary">
                    @foreach($paymentReadiness as $label => $passed)
                        <div><dt>{{ str($label)->replace('_', ' ')->title() }}</dt><dd>{{ $passed ? 'Ready' : 'Blocked' }}</dd></div>
                    @endforeach
                </dl>

                @if(collect($paymentReadiness)->every(fn ($passed) => $passed))
                    <form method="post" action="{{ route('account.orders.manual-quote.payment.reserve', $order) }}">
                        @csrf
                        <button type="submit">Continue to card reservation</button>
                        <p>Card reservation places a hold only. No money is taken here.</p>
                    </form>
                @else
                    <a class="button" href="{{ route('account.orders.manual-quote.payment.show', $order) }}">View payment reservation readiness</a>
                    <p><strong>Disabled reason:</strong> Resolve the blocked checklist items first. Vipps requires merchant setup before it can be used.</p>
                @endif
            </div>
        @endif

        @if($canDecideQuote)
            <form method="post" action="{{ route('account.orders.manual-quote.accept', $order) }}">
                @csrf
                <button type="submit">Accept quote</button>
                <p>Accepting records your decision only. Payment reservation is still a separate next step.</p>
            </form>
            <form method="post" action="{{ route('account.orders.manual-quote.decline', $order) }}" style="margin-top:12px">
                @csrf
                <label for="manual-quote-decline-reason">Decline reason, optional</label>
                <textarea id="manual-quote-decline-reason" name="reason" maxlength="1000"></textarea>
                <button type="submit">Decline quote</button>
                <p>Declining does not cancel payment because no payment is reserved.</p>
            </form>
        @elseif(in_array($quote->status, ['quote_prepared', 'quote_sent'], true))
            <button type="button" disabled>Quote decision is temporarily unavailable. Payment is not reserved.</button>
        @endif
    </div>
</article>
@endif

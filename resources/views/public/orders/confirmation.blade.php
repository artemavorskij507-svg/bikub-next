@extends('public.layouts.app')
@section('content')
@php
    $intake = $order->metadata['intake'] ?? [];
    $quoteContext = $order->metadata['quote_context'] ?? [];
    $quote = $order->priceQuotes()->latest('id')->first();
@endphp
<article>
    <header class="content-hero">
        <p class="eyebrow">Manual quote request received</p>
        <h1>{{ $order->order_number }}</h1>
        <p class="subtitle">Your request is waiting for manual dispatcher review. This is not a paid booking yet, and payment is not reserved yet.</p>
    </header>
    <div class="content-body">
        <p><strong>Next step:</strong> {{ $quoteContext['next_step_copy'] ?? 'Dispatcher confirms price, availability and safety before execution or payment.' }}</p>
        <p><strong>Payment status:</strong> dispatcher must confirm the quote first. No card reservation has been created from this request, and no payment has been started.</p>
        <p><strong>Safety:</strong> blocked goods or unsafe/regulated requests may be rejected. If more information is needed, the customer will be contacted.</p>

        <dl class="request-summary">
            <div><dt>Service</dt><dd>{{ $quoteContext['service_label'] ?? ($order->scenario?->title ?? $order->service_scenario_key) }}</dd></div>
            <div><dt>Status</dt><dd>{{ ucfirst($order->status->value) }}</dd></div>
            <div><dt>Payment status</dt><dd>{{ str_replace('_', ' ', ucfirst($order->payment_status->value)) }}</dd></div>
            @if(!empty($intake['quote_type']))<div><dt>Quote type</dt><dd>{{ str($intake['quote_type'])->replace('_', ' ')->title() }}</dd></div>@endif
        </dl>

        @if(!empty($intake))
            <h2>Submitted details</h2>
            <dl class="request-summary">
                @foreach($intake as $key => $value)
                    @continue(in_array($key, ['manual_review_copy', 'next_step_copy'], true))
                    <div>
                        <dt>{{ $order->scenario?->fields->firstWhere('field_key', $key)?->label ?? str($key)->replace('_', ' ')->title() }}</dt>
                        <dd>{{ is_bool($value) ? ($value ? 'Yes' : 'No') : ($value === '1' ? 'Yes' : ($value === '0' ? 'No' : $value)) }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        @if($quote && $quote->status === 'quote_prepared')
            <h2>Manual quote prepared</h2>
            <p>A customer-facing manual quote has been prepared. For security, quote amount and quote details are visible only inside the authenticated customer account linked to this order.</p>
            <p><strong>Payment truth:</strong> this is still not paid, payment is not reserved, and no worker is dispatched from this public confirmation page.</p>
        @elseif($quote && $quote->status !== 'quote_prepared')
            <h2>Preliminary price signal</h2>
            <p><strong>Not final price:</strong> any number below is only a preliminary estimate from current rules. Dispatcher confirms the real quote before execution/payment.</p>
            <dl class="request-summary">
                <div><dt>Pricing status</dt><dd>{{ str_replace('_', ' ', ucfirst($quote->status)) }}</dd></div>
                @foreach($quote->breakdown ?? [] as $line)<div><dt>{{ $line['label'] }}</dt><dd>{{ number_format((float) $line['amount'], 2) }} {{ $quote->currency }}</dd></div>@endforeach
                <div><dt>Subtotal signal</dt><dd>{{ number_format((float) $quote->subtotal, 2) }} {{ $quote->currency }}</dd></div>
                <div><dt>Estimated total signal</dt><dd>{{ number_format((float) $quote->total, 2) }} {{ $quote->currency }}</dd></div>
            </dl>
        @endif
    </div>
</article>
@endsection

@extends('public.layouts.app')

@section('title', 'Betal bestilling ' . $order->order_number)

@push('head')
<script src="https://js.stripe.com/v3/"></script>
@endpush

@section('content')
<div class="bkb-payment-page">
<style>
.bkb-payment-page{max-width:540px;margin:2rem auto;padding:0 1rem 4rem}
.bkb-pay-header{margin-bottom:1.5rem}
.bkb-pay-header h1{font-size:1.4rem;font-weight:800;color:#f8fafc;margin:0 0 .25rem}
.bkb-pay-header p{color:#94a3b8;font-size:.875rem;margin:0}
.bkb-pay-card{background:#0d1b2a;border:1px solid rgba(148,163,184,.18);border-radius:16px;padding:1.25rem;margin-bottom:1rem}
.bkb-pay-card h2{font-size:.875rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin:0 0 .75rem}
.bkb-pay-item{display:flex;justify-content:space-between;align-items:baseline;padding:.35rem 0;border-bottom:1px solid rgba(148,163,184,.1);font-size:.875rem;color:#cbd5e1}
.bkb-pay-item:last-child{border:none}
.bkb-pay-item span{color:#94a3b8;font-size:.75rem;margin-left:.5rem}
.bkb-pay-total-row{display:flex;justify-content:space-between;align-items:baseline;padding:.5rem 0;font-size:1rem;font-weight:700;color:#f8fafc;border-top:1px solid rgba(148,163,184,.2);margin-top:.5rem}
.bkb-pay-total-row strong{color:#bef264;font-size:1.2rem}
#bkb-stripe-element{background:#060f1a;border:1px solid rgba(148,163,184,.3);border-radius:10px;padding:1rem;margin-bottom:1rem;min-height:48px}
.bkb-pay-btn{width:100%;padding:.875rem;background:linear-gradient(135deg,#84cc16,#65a30d);color:#07110a;font-size:1rem;font-weight:800;border:none;border-radius:12px;cursor:pointer;transition:opacity .15s}
.bkb-pay-btn:hover{opacity:.88}
.bkb-pay-btn:disabled{opacity:.5;cursor:not-allowed}
.bkb-pay-error{background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.3);border-radius:10px;padding:.75rem 1rem;color:#f87171;font-size:.875rem;margin-bottom:1rem;display:none}
.bkb-pay-error.visible{display:block}
.bkb-pay-success{background:rgba(132,204,22,.1);border:1px solid rgba(132,204,22,.3);border-radius:10px;padding:1rem;color:#bef264;font-size:.9rem;text-align:center;display:none}
.bkb-pay-success.visible{display:block}
.bkb-pay-note{font-size:.75rem;color:#64748b;text-align:center;margin-top:.75rem}
.bkb-verified-dot{display:inline-block;width:6px;height:6px;background:#22c55e;border-radius:50%;margin-right:4px;vertical-align:middle}
</style>

<div class="bkb-pay-header">
    <h1>💳 Betal bestilling</h1>
    <p>Bestilling <strong style="color:#f8fafc">{{ $order->order_number }}</strong></p>
</div>

{{-- Order summary --}}
<div class="bkb-pay-card">
    <h2>Bestillingsoversikt</h2>

    @foreach($items as $item)
    <div class="bkb-pay-item">
        <div>
            @if($item['verified'])<span class="bkb-verified-dot" title="Kassal-verifisert pris"></span>@endif
            {{ $item['name'] }}
            @if($item['store']) <span>{{ $item['store'] }}</span>@endif
        </div>
        <div>{{ $item['quantity'] }} × {{ number_format($item['unit_price'], 2) }} NOK</div>
    </div>
    @endforeach

    @if($items)
    <div class="bkb-pay-item" style="color:#64748b;font-size:.8rem">
        <div>Dagligvarer subtotal</div>
        <div>{{ number_format($summary['products_subtotal'] ?? 0, 2) }} NOK</div>
    </div>
    @if($summary['buffer_amount'])
    <div class="bkb-pay-item" style="color:#64748b;font-size:.8rem">
        <div>Sikkerhetsbuffer (variasjon ±5%)</div>
        <div>{{ number_format($summary['buffer_amount'], 2) }} NOK</div>
    </div>
    @endif
    <div class="bkb-pay-item" style="color:#64748b;font-size:.8rem">
        <div>Leveringsgebyr</div>
        <div>{{ number_format($summary['delivery_fee'] ?? 39, 2) }} NOK</div>
    </div>
    <div class="bkb-pay-total-row">
        <div>Autorisert totalbeløp</div>
        <strong>{{ number_format($summary['authorized_total'] ?? $order->estimated_total, 2) }} NOK</strong>
    </div>
    @endif

    @if($summary['delivery_address'])
    <p style="font-size:.75rem;color:#64748b;margin:.75rem 0 0">
        📍 {{ $summary['delivery_address'] }}
    </p>
    @endif
</div>

{{-- Payment form --}}
<div class="bkb-pay-card">
    <h2>Kortbetaling</h2>

    <div id="bkb-stripe-element">
        {{-- Stripe mounts here --}}
    </div>

    <div class="bkb-pay-error" id="bkb-error"></div>

    <button class="bkb-pay-btn" id="bkb-pay-btn" type="button">
        Betal {{ number_format($summary['authorized_total'] ?? $order->estimated_total, 2) }} NOK
    </button>

    <div class="bkb-pay-success" id="bkb-success">
        ✅ Betaling autorisert! Bestillingen din er bekreftet. Du videresendes...
    </div>

    <p class="bkb-pay-note">
        Betalingen <strong>reserveres</strong> nå og trekkes kun etter levering.<br>
        Ingen fakturering uten fullført levering.
    </p>
</div>

@if(!$clientSecret || !$stripePublishableKey)
<div class="bkb-pay-card" style="border-color:rgba(251,191,36,.3)">
    <p style="color:#fbbf24;font-size:.875rem;margin:0">
        ⚠️ Betalingskonfigurasjon ikke fullstendig.
        Bestilling <strong>{{ $order->order_number }}</strong> er opprettet og venter på betalingsoppsett.
    </p>
</div>
@endif

</div>

@if($clientSecret && $stripePublishableKey)
<script>
(function() {
    const PUBLISHABLE_KEY = {{ Js::from($stripePublishableKey) }};
    const CLIENT_SECRET   = {{ Js::from($clientSecret) }};
    const ORDER_NUMBER    = {{ Js::from($order->order_number) }};
    const STATUS_URL      = '/orders/' + ORDER_NUMBER + '/payment/status';
    const CSRF            = document.querySelector('meta[name="csrf-token"]')?.content || '';

    if (!PUBLISHABLE_KEY || !CLIENT_SECRET) {
        document.getElementById('bkb-error').textContent = 'Stripe konfigurasjon mangler.';
        document.getElementById('bkb-error').classList.add('visible');
        return;
    }

    const stripe = Stripe(PUBLISHABLE_KEY);
    const elements = stripe.elements({ clientSecret: CLIENT_SECRET });
    const paymentElement = elements.create('payment');
    paymentElement.mount('#bkb-stripe-element');

    const btn = document.getElementById('bkb-pay-btn');
    const errEl = document.getElementById('bkb-error');
    const successEl = document.getElementById('bkb-success');

    btn.addEventListener('click', async () => {
        btn.disabled = true;
        btn.textContent = 'Behandler...';
        errEl.classList.remove('visible');

        const { error, paymentIntent } = await stripe.confirmPayment({
            elements,
            redirect: 'if_required',
            confirmParams: {
                return_url: window.location.origin + '/orders/' + ORDER_NUMBER + '/payment',
            }
        });

        if (error) {
            errEl.textContent = error.message || 'Betalingsfeil. Prøv igjen.';
            errEl.classList.add('visible');
            btn.disabled = false;
            btn.textContent = 'Prøv igjen';
            return;
        }

        // Success — update backend (no capture, no dispatch)
        if (paymentIntent) {
            try {
                const res = await fetch(STATUS_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        payment_intent_id: paymentIntent.id,
                        payment_intent_status: paymentIntent.status,
                    })
                });
                await res.json();
            } catch(e) {
                // Non-critical — backend also receives Stripe webhook
                console.warn('Status update failed:', e.message);
            }
        }

        btn.style.display = 'none';
        successEl.classList.add('visible');
        // Redirect after short delay
        setTimeout(() => {
            window.location.href = '/order-requests/' + ORDER_NUMBER + '/received';
        }, 2000);
    });
})();
</script>
@endif
@endsection

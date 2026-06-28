@extends('public.layouts.app')

@php $seo = ['title' => 'Betal bestilling ' . $order->order_number]; @endphp

@section('content')
{{-- Stripe.js loaded directly here — layout has no @stack('head') --}}
@if($clientSecret && $stripePublishableKey)
<script src="https://js.stripe.com/v3/"></script>
@endif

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
.bkb-pay-total-row{display:flex;justify-content:space-between;padding:.5rem 0;font-size:1rem;font-weight:700;color:#f8fafc;border-top:1px solid rgba(148,163,184,.2);margin-top:.5rem}
.bkb-pay-total-row strong{color:#bef264;font-size:1.2rem}
#bkb-stripe-element{background:#060f1a;border:1px solid rgba(148,163,184,.3);border-radius:10px;padding:1rem;margin-bottom:1rem;min-height:56px}
.bkb-pay-btn{width:100%;padding:.875rem;background:linear-gradient(135deg,#84cc16,#65a30d);color:#07110a;font-size:1rem;font-weight:800;border:none;border-radius:12px;cursor:pointer;transition:opacity .15s}
.bkb-pay-btn:hover{opacity:.88}
.bkb-pay-btn:disabled{opacity:.5;cursor:not-allowed}
.bkb-pay-error{background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.3);border-radius:10px;padding:.75rem 1rem;color:#f87171;font-size:.875rem;margin-bottom:1rem;display:none}
.bkb-pay-error.visible{display:block}
.bkb-pay-success{background:rgba(132,204,22,.1);border:1px solid rgba(132,204,22,.3);border-radius:16px;padding:1.5rem;text-align:center}
.bkb-pay-success h3{color:#bef264;font-size:1.1rem;font-weight:800;margin:0 0 .5rem}
.bkb-pay-success p{color:#94a3b8;font-size:.875rem;margin:0 0 .5rem}
.bkb-pay-success a{color:#84cc16;font-size:.875rem}
.bkb-pay-note{font-size:.75rem;color:#64748b;text-align:center;margin-top:.75rem}
.bkb-verified-dot{display:inline-block;width:6px;height:6px;background:#22c55e;border-radius:50%;margin-right:4px;vertical-align:middle}
.bkb-guest-notice{background:rgba(251,191,36,.08);border:1px solid rgba(251,191,36,.25);border-radius:10px;padding:.75rem 1rem;font-size:.8rem;color:#fbbf24;margin-bottom:1rem}
.bkb-field-grid{display:grid;gap:.75rem}.bkb-field-row{display:grid;grid-template-columns:1fr 1fr;gap:.75rem}.bkb-field{display:grid;gap:.35rem;color:#cbd5e1;font-size:.78rem;font-weight:800}.bkb-field input,.bkb-field textarea{width:100%;border:1px solid rgba(148,163,184,.28);border-radius:10px;background:#060f1a;color:#f8fafc;padding:.75rem;font:inherit}.bkb-field textarea{resize:vertical}.bkb-contact-ok{display:none;color:#84cc16;font-size:.8rem;margin:.5rem 0 0}.bkb-contact-ok.visible{display:block}.bkb-geo-btn{border:1px solid rgba(132,204,22,.35);background:rgba(132,204,22,.08);color:#bef264;border-radius:10px;padding:.65rem .75rem;font-weight:800;cursor:pointer}
</style>

<div class="bkb-pay-header">
    <h1>&#128179; Betal bestilling</h1>
    <p>Bestilling <strong style="color:#f8fafc">{{ $order->order_number }}</strong></p>
</div>

@guest
<div class="bkb-guest-notice">
    Du er ikke innlogget. Bestillingen er registrert, men vises ikke i en kundekonto.
    <a href="{{ route('login') }}" style="color:#fbbf24;text-decoration:underline">Logg inn</a> for fremtidige bestillinger.
</div>
@else
<div style="font-size:.8rem;color:#64748b;margin-bottom:.75rem">
    Bestillingen er koblet til din konto &mdash;
    <a href="/account/orders" style="color:#84cc16">Mine bestillinger</a>.
</div>
@endguest

<div class="bkb-pay-card">
    <h2>Bestillingsoversikt</h2>
    @foreach($items as $item)
    <div class="bkb-pay-item">
        <div>
            @if($item['verified'])<span class="bkb-verified-dot" title="Kassal-verifisert pris"></span>@endif
            {{ $item['name'] }}
            @if($item['store']) <span>{{ $item['store'] }}</span>@endif
        </div>
        <div>{{ $item['quantity'] }} x {{ number_format($item['unit_price'], 2) }} NOK</div>
    </div>
    @endforeach
    @if($items)
    <div class="bkb-pay-item" style="color:#64748b;font-size:.8rem">
        <div>Dagligvarer subtotal</div>
        <div>{{ number_format($summary['products_subtotal'] ?? 0, 2) }} NOK</div>
    </div>
    @if(!empty($summary['buffer_amount']))
    <div class="bkb-pay-item" style="color:#64748b;font-size:.8rem">
        <div>Sikkerhetsbuffer (+/- 5%)</div>
        <div>{{ number_format($summary['buffer_amount'], 2) }} NOK</div>
    </div>
    @endif
    <div class="bkb-pay-item" style="color:#64748b;font-size:.8rem">
        <div>Leveringsgebyr</div>
        <div>{{ number_format($summary['delivery_fee'] ?? 39, 2) }} NOK</div>
    </div>
    <div class="bkb-pay-total-row">
        <div>Autorisert totalbelop</div>
        <strong>{{ number_format($summary['authorized_total'] ?? $order->estimated_total, 2) }} NOK</strong>
    </div>
    @endif
    @if(!empty($summary['delivery_address']))
    <p style="font-size:.75rem;color:#64748b;margin:.75rem 0 0">{{ $summary['delivery_address'] }}</p>
    @endif
</div>

<div class="bkb-pay-card" id="bkb-contact-card">
    <h2>Levering og kontakt</h2>
    <div class="bkb-field-grid">
        <label class="bkb-field">Kontakt navn
            <input id="bkb-customer-name" type="text" autocomplete="name">
        </label>
        <div class="bkb-field-row">
            <label class="bkb-field">E-post
                <input id="bkb-customer-email" type="email" autocomplete="email">
            </label>
            <label class="bkb-field">Telefon
                <input id="bkb-customer-phone" type="tel" autocomplete="tel">
            </label>
        </div>
        <label class="bkb-field">Leveringsadresse
            <input id="bkb-delivery-address" type="text" autocomplete="street-address" placeholder="Gate, nummer, Narvik/Ballangen">
        </label>
        <button type="button" class="bkb-geo-btn" id="bkb-geo-btn">Use my current location</button>
        <label class="bkb-field">Leveringsnotat
            <textarea id="bkb-delivery-notes" rows="2" placeholder="Etasje, dørkode, ring før levering..."></textarea>
        </label>
        <label style="display:flex;gap:.5rem;align-items:center;color:#cbd5e1;font-size:.82rem;font-weight:800">
            <input id="bkb-delivery-other" type="checkbox">
            Deliver to another person / another address
        </label>
        <div id="bkb-recipient-fields" class="bkb-field-row" style="display:none">
            <label class="bkb-field">Mottaker navn
                <input id="bkb-recipient-name" type="text">
            </label>
            <label class="bkb-field">Mottaker telefon
                <input id="bkb-recipient-phone" type="tel">
            </label>
        </div>
    </div>
    <div class="bkb-pay-error" id="bkb-contact-error"></div>
    <p class="bkb-contact-ok" id="bkb-contact-ok">Kontakt og leveringsdetaljer er lagret.</p>
</div>

@if($clientSecret && $stripePublishableKey)
<div class="bkb-pay-card" id="bkb-form-card">
    <h2>Kortbetaling</h2>
    <div id="bkb-stripe-element">
        <p style="color:#4b6a8a;font-size:.85rem;text-align:center">Laster betalingsmodul...</p>
    </div>
    <div class="bkb-pay-error" id="bkb-error"></div>
    <button class="bkb-pay-btn" id="bkb-pay-btn" type="button">
        Betal {{ number_format($summary['authorized_total'] ?? $order->estimated_total, 2) }} NOK
    </button>
    <p class="bkb-pay-note">
        Betalingen <strong>reserveres</strong> og trekkes kun etter levering.
    </p>
</div>
<div class="bkb-pay-success" id="bkb-success" style="display:none">
    <h3>Betaling autorisert!</h3>
    <p>Bestilling <strong>{{ $order->order_number }}</strong> er bekreftet.</p>
    <p style="color:#84cc16;font-weight:700">Belop reservert &mdash; trekkes etter fullfort levering.</p>
    @auth
    <p><a href="/account/orders">Se dine bestillinger</a></p>
    @endauth
</div>

@else
<div class="bkb-pay-card" style="border-color:rgba(251,191,36,.3)">
    <p style="color:#fbbf24;font-size:.875rem;margin:0">
        Betalingsintegrasjon under oppsett for bestilling <strong>{{ $order->order_number }}</strong>.
        Bestillingen er mottatt og behandles manuelt.
    </p>
</div>
@endif

</div>

@if($clientSecret && $stripePublishableKey)
<script>
(function() {
    var PK         = {{ Js::from($stripePublishableKey) }};
    var CS = {{ Js::from($clientSecret) }};
    var ORDER_NUM  = {{ Js::from($order->order_number) }};
    var STATUS_URL = '/orders/' + ORDER_NUM + '/payment/status';
    var CONTACT_URL = '/orders/' + ORDER_NUM + '/payment/contact';
    var CONTACT = {{ Js::from($checkoutContact) }};
    var CSRF       = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    var errEl     = document.getElementById('bkb-error');
    var btn       = document.getElementById('bkb-pay-btn');
    var successEl = document.getElementById('bkb-success');
    var formCard  = document.getElementById('bkb-form-card');
    var contactErrorEl = document.getElementById('bkb-contact-error');
    var contactOkEl = document.getElementById('bkb-contact-ok');
    var fields = {
        name: document.getElementById('bkb-customer-name'),
        email: document.getElementById('bkb-customer-email'),
        phone: document.getElementById('bkb-customer-phone'),
        address: document.getElementById('bkb-delivery-address'),
        notes: document.getElementById('bkb-delivery-notes'),
        other: document.getElementById('bkb-delivery-other'),
        recipientName: document.getElementById('bkb-recipient-name'),
        recipientPhone: document.getElementById('bkb-recipient-phone'),
        recipientBox: document.getElementById('bkb-recipient-fields'),
        geoBtn: document.getElementById('bkb-geo-btn')
    };
    var deliveryGeo = CONTACT.delivery_geo || null;
    var contactSaved = false;

    function showError(msg) {
        errEl.textContent = msg;
        errEl.classList.add('visible');
    }
    function showContactError(msg) {
        contactErrorEl.textContent = msg;
        contactErrorEl.classList.add('visible');
        contactOkEl.classList.remove('visible');
    }
    function clearContactError() { contactErrorEl.classList.remove('visible'); }
    function fillContact() {
        fields.name.value = CONTACT.customer_name || '';
        fields.email.value = CONTACT.customer_email || '';
        fields.phone.value = CONTACT.customer_phone || '';
        fields.address.value = CONTACT.delivery_address || '';
        fields.notes.value = CONTACT.delivery_notes || '';
        fields.other.checked = (CONTACT.delivery_for || 'self') === 'other';
        fields.recipientName.value = CONTACT.recipient_name || '';
        fields.recipientPhone.value = CONTACT.recipient_phone || '';
        fields.recipientBox.style.display = fields.other.checked ? 'grid' : 'none';
    }
    function safeNumber(value) {
        var n = Number(value);
        return Number.isFinite(n) ? n : null;
    }
    function normalizeDeliveryGeo(raw) {
        if (!raw || typeof raw !== 'object') return null;
        var lat = safeNumber(raw.lat), lng = safeNumber(raw.lng), accuracy = safeNumber(raw.accuracy);
        if (lat === null || lng === null || lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;
        if (accuracy === null || accuracy < 0 || accuracy > 100000) accuracy = null;
        return {lat: lat, lng: lng, accuracy: accuracy};
    }
    function contactPayload() {
        return {customer_name: fields.name.value.trim(), customer_email: fields.email.value.trim() || null, customer_phone: fields.phone.value.trim() || null, delivery_address: fields.address.value.trim(), delivery_notes: fields.notes.value.trim() || null, delivery_for: fields.other.checked ? 'other' : 'self', recipient_name: fields.other.checked ? fields.recipientName.value.trim() : null, recipient_phone: fields.other.checked ? fields.recipientPhone.value.trim() : null, delivery_geo: normalizeDeliveryGeo(deliveryGeo)};
    }
    function validateContactLocal() {
        var p = contactPayload();
        if (!p.customer_name) return 'Kontakt navn er påkrevd.';
        if (!p.customer_email && !p.customer_phone) return 'E-post eller telefon er påkrevd.';
        if (!p.delivery_address) return 'Leveringsadresse er påkrevd.';
        if (p.delivery_for === 'other' && !p.recipient_name) return 'Mottaker navn er påkrevd.';
        if (p.delivery_for === 'other' && !p.recipient_phone) return 'Mottaker telefon er påkrevd.';
        return null;
    }
    function refreshPayButton() {
        var error = validateContactLocal();
        if (error) { btn.disabled = true; btn.textContent = 'Fyll inn levering først'; contactSaved = false; return; }
        btn.disabled = false; btn.textContent = 'Betal {{ number_format($summary['authorized_total'] ?? $order->estimated_total, 2) }} NOK';
    }
    async function saveContactDetails() {
        clearContactError();
        var localError = validateContactLocal();
        if (localError) { showContactError(localError); throw new Error(localError); }
        var res = await fetch(CONTACT_URL, {method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'}, body: JSON.stringify(contactPayload())});
        var data = await res.json().catch(function(){ return {}; });
        if (!res.ok || !data.success) {
            var msg = data.message || data.error || 'Kunne ikke lagre kontaktinformasjon.';
            if (data.errors) { var first = Object.keys(data.errors)[0]; msg = first ? data.errors[first][0] : msg; }
            showContactError(msg); throw new Error(msg);
        }
        contactSaved = true; contactOkEl.classList.add('visible'); return data;
    }

    fillContact();
    fields.other.addEventListener('change', function(){ fields.recipientBox.style.display = fields.other.checked ? 'grid' : 'none'; refreshPayButton(); });
    [fields.name, fields.email, fields.phone, fields.address, fields.notes, fields.recipientName, fields.recipientPhone].forEach(function(el){ el.addEventListener('input', refreshPayButton); });
    fields.geoBtn.addEventListener('click', function(){
        if (!navigator.geolocation) { showContactError('Geolokasjon støttes ikke i denne nettleseren.'); return; }
        fields.geoBtn.disabled = true; fields.geoBtn.textContent = 'Henter posisjon...';
        navigator.geolocation.getCurrentPosition(function(pos){ deliveryGeo = normalizeDeliveryGeo({lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: pos.coords.accuracy}); fields.geoBtn.textContent = deliveryGeo ? 'Posisjon lagt til — bekreft adressen manuelt' : 'Posisjon ikke presis nok — bruk adressen manuelt'; refreshPayButton(); }, function(err){ fields.geoBtn.disabled = false; fields.geoBtn.textContent = 'Use my current location'; showContactError('Kunne ikke hente posisjon: ' + err.message); }, {enableHighAccuracy:true, timeout:10000, maximumAge:60000});
    });
    refreshPayButton();

    console.log('[BiKuBe Pay] pk prefix:', PK ? PK.slice(0, 12) + '...' : '(missing)');
    console.log('[BiKuBe Pay] client_secret present:', !!CS);

    if (!PK || !CS) { showError('Betalingskonfigurasjon mangler.'); return; }
    if (typeof Stripe === 'undefined') {
        showError('Betalingsmodul kunne ikke lastes. Last siden pa nytt.');
        console.error('[BiKuBe Pay] Stripe.js not loaded');
        return;
    }

    var stripe, elements;
    try {
        stripe   = Stripe(PK);
        elements = stripe.elements({ clientSecret: CS });
        elements.create('payment').mount('#bkb-stripe-element');
    } catch(e) {
        showError('Betalingsmodul feilet: ' + e.message);
        return;
    }


    async function syncPaymentStatus(paymentIntentId, paymentIntentStatus) {
        var res = await fetch(STATUS_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                payment_intent_id: paymentIntentId,
                payment_intent_status: paymentIntentStatus || 'unknown'
            })
        });
        return await res.json().catch(function(){ return {}; });
    }

    // Safe return-from-redirect handling. Do not fake success: backend verifies Stripe PI.
    (async function handleStripeReturn() {
        var params = new URLSearchParams(window.location.search);
        var returnedPi = params.get('payment_intent');
        var redirectStatus = params.get('redirect_status');
        if (!returnedPi) return;

        btn.disabled = true;
        btn.textContent = 'Sjekker betaling...';
        try {
            var data = await syncPaymentStatus(returnedPi, redirectStatus || 'returned');
            if (data && data.payment_status === 'reserved') {
                formCard.style.display = 'none';
                successEl.style.display = 'block';
                return;
            }
            showError('Betalingen er ikke autorisert ennå. Status: ' + (data.payment_status || redirectStatus || 'ukjent'));
        } catch(e) {
            showError('Kunne ikke verifisere betaling etter retur: ' + e.message);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Prøv igjen';
        }
    })();

    btn.addEventListener('click', async function() {
        btn.disabled    = true;
        btn.textContent = 'Behandler...';
        errEl.classList.remove('visible');

        var result;
        try {
            btn.textContent = 'Lagrer levering...';
            await saveContactDetails();
            btn.textContent = 'Behandler betaling...';
            var returnUrl = new URL(window.location.href);
            returnUrl.searchParams.set('stripe_return', '1');
            result = await stripe.confirmPayment({
                elements: elements,
                confirmParams: {
                    return_url: returnUrl.toString()
                },
                redirect: 'if_required'
            });
        } catch(e) {
            showError('Nettverksfeil: ' + e.message);
            btn.disabled = false;
            btn.textContent = 'Prøv igjen';
            return;
        }

        if (result.error) {
            showError(result.error.message || 'Betalingsfeil. Prøv igjen.');
            btn.disabled = false;
            btn.textContent = 'Prøv igjen';
            console.warn('[BiKuBe Pay] error:', result.error.code, result.error.message);
            return;
        }

        // Confirmed — update backend, no capture/dispatch
        if (result.paymentIntent) {
            console.log('[BiKuBe Pay] status:', result.paymentIntent.status);
            try {
                var backendStatus = await syncPaymentStatus(result.paymentIntent.id, result.paymentIntent.status);
                console.log('[BiKuBe Pay] backend update:', backendStatus);
                if (!backendStatus || backendStatus.payment_status !== 'reserved') {
                    showError('Betaling bekreftet hos Stripe, men venter på serververifisering. Status: ' + (backendStatus.payment_status || 'ukjent'));
                    btn.disabled = false;
                    btn.textContent = 'Sjekk igjen';
                    return;
                }
            } catch(e) {
                showError('Betaling bekreftet hos Stripe, men serververifisering feilet: ' + e.message);
                console.warn('[BiKuBe Pay] backend update failed:', e.message);
                btn.disabled = false;
                btn.textContent = 'Sjekk igjen';
                return;
            }
        }

        // Show success IN-PAGE — no redirect to /order-requests
        formCard.style.display  = 'none';
        successEl.style.display = 'block';
    });
})();
</script>
@endif
@endsection

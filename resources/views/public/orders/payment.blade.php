@extends('public.layouts.app')

@php $seo = ['title' => 'Betal bestilling ' . $order->order_number]; @endphp

@section('content')
{{-- Stripe.js loaded directly here — layout has no @stack('head') --}}
@if($clientSecret && $stripePublishableKey)
<script src="https://js.stripe.com/v3/"></script>
@endif

<div class="bkb-payment-page">
<style>
.bkb-payment-page{max-width:600px;margin:0 auto;padding:2.5rem 1rem 5rem;position:relative}
.bkb-payment-page:before{content:"";position:absolute;top:-4rem;left:50%;width:520px;height:320px;transform:translateX(-50%);background:radial-gradient(circle,rgba(132,204,22,.16),transparent 65%);pointer-events:none;z-index:0}
.bkb-pay-header{position:relative;z-index:1;margin-bottom:1.4rem;text-align:center}
.bkb-pay-header h1{font-size:1.55rem;font-weight:800;color:#f8fafc;margin:0 0 .35rem;letter-spacing:-.01em}
.bkb-pay-header p{color:#94a3b8;font-size:.875rem;margin:0}

.bkb-steps{position:relative;z-index:1;display:flex;align-items:center;justify-content:center;gap:.5rem;margin-bottom:1.5rem}
.bkb-step{display:flex;align-items:center;gap:.5rem;font-size:.78rem;font-weight:800;color:#64748b}
.bkb-step-dot{width:22px;height:22px;border-radius:999px;display:grid;place-items:center;font-size:.7rem;border:1px solid rgba(148,163,184,.28);background:#0d1b2a;color:#94a3b8}
.bkb-step.is-active .bkb-step-dot{background:linear-gradient(135deg,#84cc16,#65a30d);border-color:transparent;color:#07110a;box-shadow:0 0 0 4px rgba(132,204,22,.16)}
.bkb-step.is-active{color:#f8fafc}
.bkb-step-line{width:28px;height:1px;background:rgba(148,163,184,.25)}

.bkb-pay-card{position:relative;z-index:1;background:rgba(13,27,42,.72);backdrop-filter:blur(16px);border:1px solid rgba(148,163,184,.18);border-radius:18px;padding:1.25rem;margin-bottom:1rem;box-shadow:0 18px 48px rgba(0,0,0,.28);overflow:hidden;transition:border-color .2s ease,transform .2s ease,box-shadow .2s ease}
.bkb-pay-card:before{content:"";position:absolute;top:0;left:1.1rem;right:1.1rem;height:2px;border-radius:2px;background:linear-gradient(90deg,transparent,#84cc16,#65a30d,transparent);opacity:.55}
.bkb-pay-card.hover-lift:hover{border-color:rgba(132,204,22,.32);transform:translateY(-2px);box-shadow:0 24px 60px rgba(0,0,0,.34)}
.bkb-pay-card h2{font-size:.8rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin:0 0 .85rem;display:flex;align-items:center;gap:.45rem}
.bkb-pay-card h2 .bkb-h2-badge{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:8px;background:linear-gradient(155deg,rgba(132,204,22,.22),rgba(132,204,22,.05));box-shadow:inset 0 0 0 1px rgba(132,204,22,.28);font-size:.78rem}

.bkb-pay-item{display:flex;justify-content:space-between;align-items:baseline;padding:.4rem 0;border-bottom:1px solid rgba(148,163,184,.1);font-size:.875rem;color:#cbd5e1}
.bkb-pay-item:last-child{border:none}
.bkb-pay-item span{color:#94a3b8;font-size:.75rem;margin-left:.5rem}
.bkb-pay-total-row{display:flex;justify-content:space-between;align-items:baseline;padding:.65rem 0 .1rem;font-size:1rem;font-weight:700;color:#f8fafc;border-top:1px solid rgba(148,163,184,.2);margin-top:.5rem}
.bkb-pay-total-row strong{color:#bef264;font-size:1.35rem;text-shadow:0 0 18px rgba(132,204,22,.25)}
.bkb-verified-dot{display:inline-block;width:6px;height:6px;background:#22c55e;border-radius:50%;margin-right:4px;vertical-align:middle;box-shadow:0 0 6px rgba(34,197,94,.6)}

#bkb-stripe-element{background:#060f1a;border:1px solid rgba(148,163,184,.28);border-radius:12px;padding:1rem;margin-bottom:1rem;min-height:56px;transition:border-color .2s ease}
#bkb-stripe-element:focus-within{border-color:rgba(132,204,22,.5);box-shadow:0 0 0 3px rgba(132,204,22,.14)}

.bkb-pay-btn{width:100%;padding:.9rem;background:linear-gradient(135deg,#84cc16,#65a30d);color:#07110a;font-size:1rem;font-weight:800;border:none;border-radius:13px;cursor:pointer;transition:opacity .15s,transform .15s,box-shadow .15s;box-shadow:0 14px 32px -8px rgba(132,204,22,.45)}
.bkb-pay-btn:hover:not(:disabled){opacity:.92;transform:translateY(-1px);box-shadow:0 18px 38px -8px rgba(132,204,22,.55)}
.bkb-pay-btn:active:not(:disabled){transform:translateY(0)}
.bkb-pay-btn:disabled{opacity:.45;cursor:not-allowed;box-shadow:none}
.bkb-pay-btn:focus-visible{outline:none;box-shadow:0 0 0 3px rgba(132,204,22,.4)}

.bkb-pay-error{background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.3);border-radius:10px;padding:.75rem 1rem;color:#f87171;font-size:.875rem;margin-bottom:1rem;display:none}
.bkb-pay-error.visible{display:block}

.bkb-pay-success{background:rgba(132,204,22,.08);border:1px solid rgba(132,204,22,.3);border-radius:18px;padding:1.75rem 1.5rem;text-align:center;position:relative;overflow:hidden}
.bkb-pay-success:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 50% 0,rgba(132,204,22,.18),transparent 60%);pointer-events:none}
.bkb-pay-success-icon{position:relative;z-index:1;width:52px;height:52px;margin:0 auto .85rem;border-radius:999px;background:linear-gradient(135deg,#84cc16,#65a30d);display:grid;place-items:center;font-size:1.5rem;color:#07110a;box-shadow:0 0 0 8px rgba(132,204,22,.12)}
.bkb-pay-success h3{position:relative;z-index:1;color:#bef264;font-size:1.15rem;font-weight:800;margin:0 0 .5rem}
.bkb-pay-success p{position:relative;z-index:1;color:#94a3b8;font-size:.875rem;margin:0 0 .5rem}
.bkb-pay-success a{position:relative;z-index:1;color:#84cc16;font-size:.875rem;font-weight:700}

.bkb-pay-note{font-size:.75rem;color:#64748b;text-align:center;margin-top:.85rem}

.bkb-guest-notice{position:relative;z-index:1;background:rgba(251,191,36,.08);border:1px solid rgba(251,191,36,.25);border-radius:12px;padding:.85rem 1rem;font-size:.8rem;color:#fbbf24;margin-bottom:1rem;display:flex;gap:.6rem;align-items:flex-start}
.bkb-guest-notice a{color:#fbbf24;text-decoration:underline;font-weight:700}
.bkb-account-note{position:relative;z-index:1;font-size:.8rem;color:#64748b;margin-bottom:.85rem}
.bkb-account-note a{color:#84cc16;font-weight:700;text-decoration:none}

.bkb-field-grid{display:grid;gap:.85rem}
.bkb-field-row{display:grid;grid-template-columns:1fr 1fr;gap:.75rem}
.bkb-field{display:grid;gap:.4rem;color:#cbd5e1;font-size:.78rem;font-weight:800}
.bkb-field input,.bkb-field textarea{width:100%;border:1px solid rgba(148,163,184,.28);border-radius:11px;background:#060f1a;color:#f8fafc;padding:.75rem .85rem;font:inherit;transition:border-color .15s ease,box-shadow .15s ease}
.bkb-field input::placeholder,.bkb-field textarea::placeholder{color:#475569}
.bkb-field input:focus-visible,.bkb-field textarea:focus-visible,.bkb-field input:focus,.bkb-field textarea:focus{outline:none;border-color:rgba(132,204,22,.55);box-shadow:0 0 0 3px rgba(132,204,22,.15)}
.bkb-field textarea{resize:vertical}
.bkb-contact-ok{display:none;color:#84cc16;font-size:.8rem;margin:.5rem 0 0;font-weight:700}
.bkb-contact-ok.visible{display:block}
.bkb-geo-btn{border:1px solid rgba(132,204,22,.35);background:rgba(132,204,22,.08);color:#bef264;border-radius:11px;padding:.7rem .85rem;font-weight:800;cursor:pointer;font-size:.85rem;transition:border-color .15s ease,background .15s ease}
.bkb-geo-btn:hover{border-color:rgba(132,204,22,.55);background:rgba(132,204,22,.13)}
.bkb-geo-btn:focus-visible{outline:none;box-shadow:0 0 0 3px rgba(132,204,22,.3)}
.bkb-other-row{display:flex;gap:.5rem;align-items:center;color:#cbd5e1;font-size:.82rem;font-weight:800}

.bkb-trust{position:relative;z-index:1;display:grid;gap:.6rem;grid-template-columns:1fr 1fr;margin-bottom:1rem}
.bkb-trust-item{display:flex;align-items:flex-start;gap:.55rem;padding:.7rem .75rem;border-radius:12px;background:rgba(132,204,22,.05);border:1px solid rgba(132,204,22,.16)}
.bkb-trust-glyph{flex:none;width:26px;height:26px;border-radius:8px;display:grid;place-items:center;background:rgba(132,204,22,.14);color:#bef264;font-size:.85rem}
.bkb-trust-text{font-size:.74rem;color:#94a3b8;line-height:1.4}
.bkb-trust-text strong{display:block;color:#cbd5e1;font-size:.76rem;margin-bottom:.1rem}

.bkb-setup-pending{border-color:rgba(251,191,36,.3) !important}

@media(max-width:480px){
    .bkb-field-row{grid-template-columns:1fr}
    .bkb-trust{grid-template-columns:1fr}
    .bkb-step span.bkb-step-label{display:none}
}
@media(prefers-reduced-motion:reduce){
    .bkb-pay-card,.bkb-pay-btn,.bkb-geo-btn,.bkb-field input,.bkb-field textarea,#bkb-stripe-element{transition:none}
    .bkb-pay-card.hover-lift:hover,.bkb-pay-btn:hover:not(:disabled){transform:none}
}
</style>

<div class="bkb-pay-header">
    <h1>&#128179; Betal bestilling</h1>
    <p>Bestilling <strong style="color:#f8fafc">{{ $order->order_number }}</strong></p>
</div>

@if($clientSecret && $stripePublishableKey)
<div class="bkb-steps" aria-hidden="true">
    <div class="bkb-step is-active"><span class="bkb-step-dot">1</span><span class="bkb-step-label">Levering</span></div>
    <div class="bkb-step-line"></div>
    <div class="bkb-step"><span class="bkb-step-dot">2</span><span class="bkb-step-label">Betaling</span></div>
</div>
@endif

@guest
<div class="bkb-guest-notice">
    <span aria-hidden="true">&#9888;</span>
    <span>
        Du er ikke innlogget. Bestillingen er registrert, men vises ikke i en kundekonto.
        <a href="{{ route('login') }}">Logg inn</a> for fremtidige bestillinger.
    </span>
</div>
@else
<div class="bkb-account-note">
    Bestillingen er koblet til din konto &mdash;
    <a href="/account/orders">Mine bestillinger</a>.
</div>
@endguest

<div class="bkb-pay-card hover-lift">
    <h2><span class="bkb-h2-badge" aria-hidden="true">&#128722;</span> Bestillingsoversikt</h2>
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

@if($clientSecret && $stripePublishableKey)
<div class="bkb-trust">
    <div class="bkb-trust-item">
        <span class="bkb-trust-glyph" aria-hidden="true">&#128274;</span>
        <span class="bkb-trust-text"><strong>Reservert, ikke trukket</strong>Beløpet reserveres og trekkes kun etter levering.</span>
    </div>
    <div class="bkb-trust-item">
        <span class="bkb-trust-glyph" aria-hidden="true">&#128737;</span>
        <span class="bkb-trust-text"><strong>Sikret av Stripe</strong>Kortdata håndteres av Stripe — lagres aldri hos BiKuBe.</span>
    </div>
</div>
@endif

<div class="bkb-pay-card hover-lift" id="bkb-contact-card">
    <h2><span class="bkb-h2-badge" aria-hidden="true">&#128205;</span> Levering og kontakt</h2>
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
        <label class="bkb-other-row">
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
<div class="bkb-pay-card hover-lift" id="bkb-form-card">
    <h2><span class="bkb-h2-badge" aria-hidden="true">&#128179;</span> Kortbetaling</h2>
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
    <div class="bkb-pay-success-icon" aria-hidden="true">&#10003;</div>
    <h3>Betaling autorisert!</h3>
    <p>Bestilling <strong>{{ $order->order_number }}</strong> er bekreftet.</p>
    <p style="color:#84cc16;font-weight:700">Belop reservert &mdash; trekkes etter fullfort levering.</p>
    @auth
    <p><a href="/account/orders">Se dine bestillinger</a></p>
    @endauth
</div>

@else
<div class="bkb-pay-card bkb-setup-pending">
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

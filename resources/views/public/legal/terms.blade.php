@extends('public.layouts.app')
@section('content')
@php $seo = ['title' => 'Terms of Service — BiKuBe V1 Pilot']; @endphp

<article>
    <header class="content-hero manual-quote-hero">
        <p class="eyebrow">Legal · V1 Pilot Draft</p>
        <h1>Terms of Service</h1>
        <p class="subtitle">BiKuBe delivery-bulky pilot — Narvik/Ballangen. Draft only. Owner and legal verification required before public launch.</p>
    </header>

    <div class="content-body legal-body">
        <div class="legal-draft-warning">
            ⚠ <strong>DRAFT — NOT LEGALLY VERIFIED.</strong>
            This is a working draft. It has not been reviewed by a Norwegian lawyer or accountant.
            Do not treat this as a final binding document.
            Owner must verify all sections before accepting the first real paying customer.
        </div>


        <h2>0. Operator details — current verified state</h2>
        <p><strong>Platform name:</strong> BiKuBe.</p>
        <p><strong>Pilot area:</strong> Narvik / Ballangen, Norway.</p>
        <p><strong>Public support contact:</strong> <a href="mailto:support@bikube.no">support@bikube.no</a>.</p>
        <p><strong>Legal entity / organisation number / registered address:</strong> not yet published in this pilot draft. This is a real-customer launch blocker. Owner must insert verified company details before accepting a paid public customer.</p>
        <p><strong>Current legal status statement:</strong> this document is a pilot draft for owner review. It is not a final consumer contract until legal entity, organisation number, address, terms version and legal/accounting review are completed.</p>

        <h2>1. Service description</h2>
        <p>BiKuBe provides a local delivery coordination service for large and bulky items in the Narvik and Ballangen area of Norway. The service operates on a <strong>manual quote basis only</strong>. No instant booking, automatic pricing or guaranteed delivery time is offered in the V1 pilot period.</p>

        <h2>2. How the service works</h2>
        <ul>
            <li>You submit a delivery request with item description, addresses and access details.</li>
            <li>BiKuBe reviews the request and prepares a manual quote based on size, weight, stairs, helpers and vehicle requirements.</li>
            <li>You receive a quote and must accept it before any payment reservation occurs.</li>
            <li>After accepting the quote, you reserve payment by card. <strong>Your card is authorised but not charged at this point.</strong></li>
            <li>A worker is assigned only after payment reservation is confirmed.</li>
            <li>After delivery, you confirm or dispute the completion. Payment is captured <strong>only after owner approval</strong> — not automatically.</li>
        </ul>

        <h2>3. Pilot area and limitations</h2>
        <ul>
            <li>This pilot operates in <strong>Narvik and Ballangen only</strong>.</li>
            <li>No same-day delivery is guaranteed. Time estimates are confirmed by dispatcher before dispatch.</li>
            <li>No real-time GPS tracking is available in this pilot.</li>
            <li>Heavy or oversized items require manual approval. BiKuBe may decline requests that exceed safe handling capacity.</li>
        </ul>

        <h2>4. Prohibited goods</h2>
        <p>BiKuBe does <strong>not</strong> accept requests for the following:</p>
        <ul>
            <li>Alcohol or tobacco</li>
            <li>Medicine, prescriptions or pharmacy goods</li>
            <li>Weapons, ammunition or restricted goods</li>
            <li>Fuel, gas, hazardous chemicals or flammables</li>
            <li>Fireworks or explosives</li>
            <li>Live animals</li>
            <li>Cash, banking instruments or valuables</li>
            <li>Passenger transport</li>
            <li>Tow or vehicle recovery</li>
            <li>Medical or personal care services</li>
            <li>Any illegal goods or services</li>
        </ul>
        <p>Requests involving prohibited goods will be declined without refund of reservation.</p>

        <h2>5. Pricing and payment</h2>
        <ul>
            <li>All prices are provided by manual quote only. No automatic pricing applies.</li>
            <li>The quote total is confirmed before any payment reservation.</li>
            <li>Payment is processed via Stripe. Card details are not stored by BiKuBe.</li>
            <li>Payment reservation is an authorisation only. Your card is <strong>not charged</strong> until delivery is confirmed and owner approves capture.</li>
            <li><strong>NEEDS OWNER/ACCOUNTANT VERIFY:</strong> MVA/VAT applicability, invoicing rules.</li>
        </ul>

        <h2>6. Cancellation and refund</h2>
        <p><strong>NEEDS OWNER/LEGAL VERIFY:</strong> Cancellation and refund policy must be reviewed against Norwegian consumer law (Forbrukerkjøpsloven) and distance selling rules before public launch.</p>
        <p>Current pilot position:</p>
        <ul>
            <li>If you cancel before dispatch, your payment reservation hold is released (no charge). Timeline is subject to owner decision and Stripe processing.</li>
            <li>If delivery fails due to BiKuBe error, refund or reschedule will be offered. Timeline subject to owner decision.</li>
            <li>If you dispute a completed delivery, a support ticket is created and the owner reviews before any payment capture or refund.</li>
        </ul>

        <h2>7. Damage and liability</h2>
        <p><strong>NEEDS INSURANCE VERIFY:</strong> Goods-in-transit insurance and liability limits must be verified with a Norwegian insurance broker before public launch.</p>
        <p>Current pilot position: BiKuBe workers are instructed to handle items carefully and document the condition at pickup. Damage claims must be reported at delivery and supported by evidence.</p>

        <h2>8. Customer obligations</h2>
        <ul>
            <li>You must provide accurate pickup and drop-off addresses.</li>
            <li>You must be present at pickup or arrange access.</li>
            <li>You must describe the item accurately including weight, dimensions and fragile/disassembly requirements.</li>
            <li>You must not include prohibited goods in any request.</li>
            <li>False or inaccurate information may result in order cancellation without refund of any processing costs.</li>
        </ul>


        <h2>9. Platform use / service agreement</h2>
        <p>BiKuBe gives the customer a limited, non-exclusive right to use the platform to request local services, review quotes, reserve payment and communicate about an order. This is not a software licence for resale, copying or commercial reuse of BiKuBe systems, design, content or code.</p>
        <p>The customer may not misuse the platform, submit false requests, attempt to access other customers' orders, bypass payment flows, scrape private data, or use BiKuBe to coordinate prohibited goods or services.</p>
        <p>BiKuBe may block, cancel or manually review requests that appear unsafe, fraudulent, incomplete, outside pilot area, or outside V1 scope.</p>

        <h2>10. What must be approved before first real customer</h2>
        <ul>
            <li>Verified legal entity name, organisation number and registered address</li>
            <li>Norwegian lawyer review of Terms and Privacy Policy</li>
            <li>Accountant/MVA review</li>
            <li>Transport and goods-in-transit insurance review</li>
            <li>Final cancellation/refund policy</li>
            <li>Worker agreement and insurance/liability verification</li>
        </ul>

        <h2>11. Contact</h2>
        <p>For questions about your order or these terms: <a href="mailto:support@bikube.no">support@bikube.no</a></p>
        <p>BiKuBe operates from Narvik, Norway.</p>

        <div class="legal-draft-warning" style="margin-top:2rem">
            <strong>DRAFT STATUS:</strong> This document requires verified company details plus review by a Norwegian lawyer and accountant before BiKuBe accepts real paying customers.
            Sections marked NEEDS VERIFY are placeholders only.
        </div>
    </div>
</article>

<style>
.legal-body { font-size: 1rem; line-height: 1.75; }
.legal-body h2 { font-size: 1.2rem; margin: 2rem 0 .5rem; color: var(--text); }
.legal-body ul { padding-left: 1.4rem; margin: .5rem 0; color: #d9e4e8; }
.legal-body li { margin: .25rem 0; }
.legal-body p { color: #d9e4e8; margin: .5rem 0; }
.legal-draft-warning { background: rgba(251,191,36,.08); border: 1px solid rgba(251,191,36,.35); border-radius: .75rem; padding: 1rem 1.25rem; color: #fbbf24; font-size: .9rem; margin: 1.5rem 0; }
.legal-draft-warning strong { color: #fde68a; }
</style>
@endsection

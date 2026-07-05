@extends('public.layouts.app')
@section('content')
@php $seo = ['title' => 'Terms of Service — BiKuBe V1 Pilot']; @endphp

<article class="lgl">

  <header class="lgl-hero">
    <p class="eyebrow">Legal · V1 Pilot Draft</p>
    <h1 class="lgl-title">Terms of Service</h1>
    <p class="lgl-sub">The rules of the BiKuBe delivery-bulky pilot for Narvik and Ballangen — how quotes, payment reservations and deliveries work.</p>
    <div class="lgl-meta">
      <span class="lgl-meta-chip">Pilot area: Narvik / Ballangen</span>
      <span class="lgl-meta-chip">Contact: support@bikube.no</span>
      <span class="lgl-meta-chip lgl-meta-draft">Draft — not legally verified</span>
    </div>
  </header>

  <div class="lgl-warning" role="note">
    <span class="lgl-warning-mark">!</span>
    <div>
      <strong>DRAFT — NOT LEGALLY VERIFIED.</strong>
      This is a working draft. It has not been reviewed by a Norwegian lawyer or accountant.
      Do not treat this as a final binding document.
      Owner must verify all sections before accepting the first real paying customer.
    </div>
  </div>

  <section class="lgl-glance" aria-label="Terms at a glance">
    <div class="lgl-glance-card">
      <span class="lgl-glance-label">How it works</span>
      <p>Manual quote only — no instant booking, automatic pricing or guaranteed delivery time in the V1 pilot.</p>
    </div>
    <div class="lgl-glance-card">
      <span class="lgl-glance-label">Your card</span>
      <p>Reserved after you accept a quote. Charged only after delivery is confirmed — never automatically.</p>
    </div>
    <div class="lgl-glance-card">
      <span class="lgl-glance-label">Pilot area</span>
      <p>Narvik and Ballangen only. No same-day guarantee, no real-time GPS tracking during the pilot.</p>
    </div>
    <div class="lgl-glance-card">
      <span class="lgl-glance-label">Not accepted</span>
      <p>Alcohol, medicine, weapons, hazardous goods, live animals, cash, valuables or passenger transport.</p>
    </div>
  </section>

  <div class="lgl-layout">

    <nav class="lgl-toc" aria-label="Contents">
      <details class="lgl-toc-details" open>
        <summary>Contents</summary>
        <ol>
          <li><a href="#s0">Operator details</a></li>
          <li><a href="#s1">Service description</a></li>
          <li><a href="#s2">How the service works</a></li>
          <li><a href="#s3">Pilot area and limitations</a></li>
          <li><a href="#s4">Prohibited goods</a></li>
          <li><a href="#s5">Pricing and payment</a></li>
          <li><a href="#s6">Cancellation and refund</a></li>
          <li><a href="#s7">Damage and liability</a></li>
          <li><a href="#s8">Customer obligations</a></li>
          <li><a href="#s9">Platform use</a></li>
          <li><a href="#s10">Pre-launch approvals</a></li>
          <li><a href="#s11">Contact</a></li>
        </ol>
      </details>
    </nav>

    <div class="lgl-doc">

      <section id="s0" class="lgl-section">
        <h2><span class="lgl-num">0</span>Operator details — current verified state</h2>
        <p><strong>Platform name:</strong> BiKuBe.</p>
        <p><strong>Pilot area:</strong> Narvik / Ballangen, Norway.</p>
        <p><strong>Public support contact:</strong> <a href="mailto:support@bikube.no">support@bikube.no</a>.</p>
        <p><strong>Legal entity / organisation number / registered address:</strong> not yet published in this pilot draft. This is a real-customer launch blocker. Owner must insert verified company details before accepting a paid public customer.</p>
        <p><strong>Current legal status statement:</strong> this document is a pilot draft for owner review. It is not a final consumer contract until legal entity, organisation number, address, terms version and legal/accounting review are completed.</p>
      </section>

      <section id="s1" class="lgl-section">
        <h2><span class="lgl-num">1</span>Service description</h2>
        <p>BiKuBe provides a local delivery coordination service for large and bulky items in the Narvik and Ballangen area of Norway. The service operates on a <strong>manual quote basis only</strong>. No instant booking, automatic pricing or guaranteed delivery time is offered in the V1 pilot period.</p>
      </section>

      <section id="s2" class="lgl-section">
        <h2><span class="lgl-num">2</span>How the service works</h2>
        <ul>
          <li>You submit a delivery request with item description, addresses and access details.</li>
          <li>BiKuBe reviews the request and prepares a manual quote based on size, weight, stairs, helpers and vehicle requirements.</li>
          <li>You receive a quote and must accept it before any payment reservation occurs.</li>
          <li>After accepting the quote, you reserve payment by card. <strong>Your card is authorised but not charged at this point.</strong></li>
          <li>A worker is assigned only after payment reservation is confirmed.</li>
          <li>After delivery, you confirm or dispute the completion. Payment is captured <strong>only after owner approval</strong> — not automatically.</li>
        </ul>
      </section>

      <section id="s3" class="lgl-section">
        <h2><span class="lgl-num">3</span>Pilot area and limitations</h2>
        <ul>
          <li>This pilot operates in <strong>Narvik and Ballangen only</strong>.</li>
          <li>No same-day delivery is guaranteed. Time estimates are confirmed by dispatcher before dispatch.</li>
          <li>No real-time GPS tracking is available in this pilot.</li>
          <li>Heavy or oversized items require manual approval. BiKuBe may decline requests that exceed safe handling capacity.</li>
        </ul>
      </section>

      <section id="s4" class="lgl-section">
        <h2><span class="lgl-num">4</span>Prohibited goods</h2>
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
      </section>

      <section id="s5" class="lgl-section">
        <h2><span class="lgl-num">5</span>Pricing and payment</h2>
        <ul>
          <li>All prices are provided by manual quote only. No automatic pricing applies.</li>
          <li>The quote total is confirmed before any payment reservation.</li>
          <li>Payment is processed via Stripe. Card details are not stored by BiKuBe.</li>
          <li>Payment reservation is an authorisation only. Your card is <strong>not charged</strong> until delivery is confirmed and owner approves capture.</li>
        </ul>
        <p class="lgl-verify"><strong>NEEDS OWNER/ACCOUNTANT VERIFY:</strong> MVA/VAT applicability, invoicing rules.</p>
      </section>

      <section id="s6" class="lgl-section">
        <h2><span class="lgl-num">6</span>Cancellation and refund</h2>
        <p class="lgl-verify"><strong>NEEDS OWNER/LEGAL VERIFY:</strong> Cancellation and refund policy must be reviewed against Norwegian consumer law (Forbrukerkjøpsloven) and distance selling rules before public launch.</p>
        <p>Current pilot position:</p>
        <ul>
          <li>If you cancel before dispatch, your payment reservation hold is released (no charge). Timeline is subject to owner decision and Stripe processing.</li>
          <li>If delivery fails due to BiKuBe error, refund or reschedule will be offered. Timeline subject to owner decision.</li>
          <li>If you dispute a completed delivery, a support ticket is created and the owner reviews before any payment capture or refund.</li>
        </ul>
      </section>

      <section id="s7" class="lgl-section">
        <h2><span class="lgl-num">7</span>Damage and liability</h2>
        <p class="lgl-verify"><strong>NEEDS INSURANCE VERIFY:</strong> Goods-in-transit insurance and liability limits must be verified with a Norwegian insurance broker before public launch.</p>
        <p>Current pilot position: BiKuBe workers are instructed to handle items carefully and document the condition at pickup. Damage claims must be reported at delivery and supported by evidence.</p>
      </section>

      <section id="s8" class="lgl-section">
        <h2><span class="lgl-num">8</span>Customer obligations</h2>
        <ul>
          <li>You must provide accurate pickup and drop-off addresses.</li>
          <li>You must be present at pickup or arrange access.</li>
          <li>You must describe the item accurately including weight, dimensions and fragile/disassembly requirements.</li>
          <li>You must not include prohibited goods in any request.</li>
          <li>False or inaccurate information may result in order cancellation without refund of any processing costs.</li>
        </ul>
      </section>

      <section id="s9" class="lgl-section">
        <h2><span class="lgl-num">9</span>Platform use / service agreement</h2>
        <p>BiKuBe gives the customer a limited, non-exclusive right to use the platform to request local services, review quotes, reserve payment and communicate about an order. This is not a software licence for resale, copying or commercial reuse of BiKuBe systems, design, content or code.</p>
        <p>The customer may not misuse the platform, submit false requests, attempt to access other customers' orders, bypass payment flows, scrape private data, or use BiKuBe to coordinate prohibited goods or services.</p>
        <p>BiKuBe may block, cancel or manually review requests that appear unsafe, fraudulent, incomplete, outside pilot area, or outside V1 scope.</p>
      </section>

      <section id="s10" class="lgl-section">
        <h2><span class="lgl-num">10</span>What must be approved before first real customer</h2>
        <ul>
          <li>Verified legal entity name, organisation number and registered address</li>
          <li>Norwegian lawyer review of Terms and Privacy Policy</li>
          <li>Accountant/MVA review</li>
          <li>Transport and goods-in-transit insurance review</li>
          <li>Final cancellation/refund policy</li>
          <li>Worker agreement and insurance/liability verification</li>
        </ul>
      </section>

      <section id="s11" class="lgl-section">
        <h2><span class="lgl-num">11</span>Contact</h2>
        <p>For questions about your order or these terms: <a href="mailto:support@bikube.no">support@bikube.no</a></p>
        <p>BiKuBe operates from Narvik, Norway.</p>
        <a class="lgl-contact-cta" href="mailto:support@bikube.no">Write to support@bikube.no</a>
      </section>

      <div class="lgl-warning lgl-warning-footer" role="note">
        <span class="lgl-warning-mark">!</span>
        <div><strong>DRAFT STATUS:</strong> This document requires verified company details plus review by a Norwegian lawyer and accountant before BiKuBe accepts real paying customers. Sections marked NEEDS VERIFY are placeholders only.</div>
      </div>

      <div class="lgl-crosslink">
        <span>Related document</span>
        <a href="{{ route('public.legal.privacy') }}">Privacy Policy →</a>
      </div>

    </div>
  </div>
</article>

@include('public.legal._shell')
@endsection

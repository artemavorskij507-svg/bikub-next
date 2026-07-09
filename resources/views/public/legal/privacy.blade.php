@extends('public.layouts.app')
@section('content')
@php $seo = ['title' => 'Privacy Policy — BiKuBe V1']; @endphp

<article class="lgl">

  <header class="lgl-hero">
    <p class="eyebrow">Legal · V1 Draft</p>
    <h1 class="lgl-title">Privacy Policy</h1>
    <p class="lgl-sub">How BiKuBe collects, uses and protects your data during the Narvik/Ballangen delivery service.</p>
    <div class="lgl-meta">
      <span class="lgl-meta-chip">Service area: Narvik / Ballangen</span>
      <span class="lgl-meta-chip">Contact: support@bikube.no</span>
      <span class="lgl-meta-chip lgl-meta-draft">Draft — not legally verified</span>
    </div>
  </header>

  <div class="lgl-warning" role="note">
    <span class="lgl-warning-mark">!</span>
    <div>
      <strong>DRAFT — NOT LEGALLY VERIFIED.</strong>
      This privacy policy has not been reviewed by a Norwegian lawyer or Data Protection Officer.
      Do not treat this as a final GDPR-compliant document or legal guarantee.
      Owner must verify all sections and confirm technical implementations before accepting real paying customers.
    </div>
  </div>

  <section class="lgl-glance" aria-label="Policy at a glance">
    <div class="lgl-glance-card">
      <span class="lgl-glance-label">We collect</span>
      <p>Account &amp; order details, support messages, worker GPS during active jobs, order event log.</p>
    </div>
    <div class="lgl-glance-card">
      <span class="lgl-glance-label">We never store</span>
      <p>Card numbers or CVV — payments are handled by Stripe. Passwords are stored as hashes only.</p>
    </div>
    <div class="lgl-glance-card">
      <span class="lgl-glance-label">We share with</span>
      <p>Stripe for payments and your assigned worker for delivery. Never sold, never given to advertisers.</p>
    </div>
    <div class="lgl-glance-card">
      <span class="lgl-glance-label">Your rights</span>
      <p>GDPR access, correction, deletion and export — handled manually via support during the launch period.</p>
    </div>
  </section>

  <div class="lgl-layout">

    <nav class="lgl-toc" aria-label="Contents">
      <details class="lgl-toc-details" open>
        <summary>Contents</summary>
        <ol>
          <li><a href="#s0">Controller details</a></li>
          <li><a href="#s1">Who we are</a></li>
          <li><a href="#s2">What data we collect</a></li>
          <li><a href="#s3">What we do NOT store</a></li>
          <li><a href="#s4">Why we use your data</a></li>
          <li><a href="#s5">Who we share data with</a></li>
          <li><a href="#s6">Data retention</a></li>
          <li><a href="#s7">Your rights</a></li>
          <li><a href="#s8">Cookies and tracking</a></li>
          <li><a href="#s9">Security</a></li>
          <li><a href="#s10">Contact</a></li>
        </ol>
      </details>
    </nav>

    <div class="lgl-doc">

      <section id="s0" class="lgl-section">
        <h2><span class="lgl-num">0</span>Controller details — current verified state</h2>
        <p><strong>Platform name:</strong> BiKuBe.</p>
        <p><strong>Service area:</strong> Narvik / Ballangen, Norway.</p>
        <p><strong>Public privacy contact:</strong> <a href="mailto:support@bikube.no">support@bikube.no</a>.</p>
        <p><strong>Legal controller/entity details:</strong> not yet published in this draft. Owner must insert verified legal entity name, organisation number and registered address before accepting a paid public customer.</p>
        <p><strong>GDPR status:</strong> BiKuBe has basic access controls and privacy-aware design, but a formal GDPR compliance review is not completed. This policy is not a final compliance guarantee.</p>
      </section>

      <section id="s1" class="lgl-section">
        <h2><span class="lgl-num">1</span>Who we are</h2>
        <p>BiKuBe is a local service coordination platform operating in Narvik and Ballangen, Norway. Questions about this draft policy: <a href="mailto:support@bikube.no">support@bikube.no</a></p>
        <p class="lgl-verify"><strong>NEEDS OWNER VERIFY:</strong> Legal entity name, organisation number and registered address must be added here before public launch.</p>
      </section>

      <section id="s2" class="lgl-section">
        <h2><span class="lgl-num">2</span>What data we collect</h2>
        <p>When you use BiKuBe, we may collect:</p>
        <ul>
          <li><strong>Account information:</strong> name, email address, phone number</li>
          <li><strong>Order information:</strong> pickup address, drop-off address, item description, access notes</li>
          <li><strong>Payment provider references:</strong> Stripe PaymentIntent ID, payment status, authorisation timestamps — <em>not</em> card numbers or CVV</li>
          <li><strong>Support messages:</strong> messages sent through the support system for dispute and delivery handling</li>
          <li><strong>Worker location pings:</strong> real GPS coordinates submitted voluntarily by assigned workers during active jobs only</li>
          <li><strong>Completion proof:</strong> text descriptions submitted by workers after delivery</li>
          <li><strong>Order events:</strong> audit log of order status changes and actions</li>
        </ul>
      </section>

      <section id="s3" class="lgl-section">
        <h2><span class="lgl-num">3</span>What we do NOT store</h2>
        <ul>
          <li><strong>Card details:</strong> credit/debit card numbers, CVV and full card data are handled directly by Stripe. BiKuBe does not receive, store or process card numbers.</li>
          <li>Passwords are stored as hashes only.</li>
        </ul>
      </section>

      <section id="s4" class="lgl-section">
        <h2><span class="lgl-num">4</span>Why we use your data</h2>
        <ul>
          <li>To coordinate and complete your delivery request</li>
          <li>To contact you about your quote and order status</li>
          <li>To process payment authorisation and eventual capture via Stripe</li>
          <li>To handle disputes and support requests</li>
          <li>To maintain an audit trail of order actions</li>
        </ul>
      </section>

      <section id="s5" class="lgl-section">
        <h2><span class="lgl-num">5</span>Who we share data with</h2>
        <ul>
          <li><strong>Stripe:</strong> payment processing. Stripe's privacy policy applies to card data.</li>
          <li><strong>Assigned workers:</strong> the assigned worker for your order sees your pickup/drop-off address, contact phone and item description — only for the purpose of completing your delivery.</li>
          <li>We do not sell your data. We do not share data with advertisers.</li>
        </ul>
      </section>

      <section id="s6" class="lgl-section">
        <h2><span class="lgl-num">6</span>Data retention</h2>
        <p class="lgl-verify"><strong>NEEDS OWNER/LEGAL VERIFY:</strong> Specific retention periods must be defined and confirmed with legal/accounting requirements before public launch.</p>
        <p>Current position: order and account data is retained for operational and dispute purposes. We do not have an automated deletion schedule in the V1 launch period.</p>
      </section>

      <section id="s7" class="lgl-section">
        <h2><span class="lgl-num">7</span>Your rights</h2>
        <p>Under GDPR you have rights to access, correct, delete or export your personal data.</p>
        <p class="lgl-verify"><strong>OWNER TODO:</strong> A formal data subject request process has not yet been implemented. To request access to or deletion of your data, contact <a href="mailto:support@bikube.no">support@bikube.no</a>. We will handle requests manually during the launch period.</p>
      </section>

      <section id="s8" class="lgl-section">
        <h2><span class="lgl-num">8</span>Cookies and tracking</h2>
        <p>BiKuBe uses session cookies for authentication and CSRF protection. No third-party advertising or tracking cookies are used in the V1 launch period.</p>
        <p class="lgl-verify"><strong>NEEDS VERIFY:</strong> Cookie consent banner requirements under Norwegian law must be reviewed.</p>
      </section>

      <section id="s9" class="lgl-section">
        <h2><span class="lgl-num">9</span>Security</h2>
        <p>BiKuBe uses HTTPS, hashed passwords, CSRF tokens and server-side access controls. Payment authorisation is handled by Stripe's PCI-compliant infrastructure.</p>
        <p class="lgl-verify"><strong>NEEDS VERIFY:</strong> Formal security audit has not been completed. Do not treat this as a security compliance statement.</p>
      </section>

      <section id="s10" class="lgl-section">
        <h2><span class="lgl-num">10</span>Contact</h2>
        <p>Privacy questions: <a href="mailto:support@bikube.no">support@bikube.no</a></p>
        <a class="lgl-contact-cta" href="mailto:support@bikube.no">Write to support@bikube.no</a>
      </section>

      <div class="lgl-warning lgl-warning-footer" role="note">
        <span class="lgl-warning-mark">!</span>
        <div><strong>DRAFT STATUS:</strong> This policy is a working draft and requires legal review before BiKuBe publicly accepts real customer data at scale.</div>
      </div>

      <div class="lgl-crosslink">
        <span>Related document</span>
        <a href="{{ route('public.legal.terms') }}">Terms of Service →</a>
      </div>

    </div>
  </div>
</article>

@include('public.legal._shell')
@endsection

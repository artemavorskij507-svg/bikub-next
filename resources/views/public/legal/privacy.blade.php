@extends('public.layouts.app')
@section('content')
@php $seo = ['title' => 'Privacy Policy — BiKuBe V1 Pilot']; @endphp

<article class="lgl">

  <header class="lgl-hero">
    <p class="eyebrow">Legal · V1 Pilot Draft</p>
    <h1 class="lgl-title">Privacy Policy</h1>
    <p class="lgl-sub">How BiKuBe collects, uses and protects your data during the Narvik/Ballangen delivery pilot.</p>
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
      <p>GDPR access, correction, deletion and export — handled manually via support during the pilot.</p>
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
        <p><strong>Pilot area:</strong> Narvik / Ballangen, Norway.</p>
        <p><strong>Public privacy contact:</strong> <a href="mailto:support@bikube.no">support@bikube.no</a>.</p>
        <p><strong>Legal controller/entity details:</strong> not yet published in this pilot draft. Owner must insert verified legal entity name, organisation number and registered address before accepting a paid public customer.</p>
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
        <p>Current pilot position: order and account data is retained for operational and dispute purposes. We do not have an automated deletion schedule in the V1 pilot.</p>
      </section>

      <section id="s7" class="lgl-section">
        <h2><span class="lgl-num">7</span>Your rights</h2>
        <p>Under GDPR you have rights to access, correct, delete or export your personal data.</p>
        <p class="lgl-verify"><strong>OWNER TODO:</strong> A formal data subject request process has not yet been implemented. To request access to or deletion of your data, contact <a href="mailto:support@bikube.no">support@bikube.no</a>. We will handle requests manually during the pilot period.</p>
      </section>

      <section id="s8" class="lgl-section">
        <h2><span class="lgl-num">8</span>Cookies and tracking</h2>
        <p>BiKuBe uses session cookies for authentication and CSRF protection. No third-party advertising or tracking cookies are used in the V1 pilot.</p>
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

<style>
/* Legal document — honors public surface tokens (--bg/--panel/--line/--text/--muted/--accent) */
.lgl { --amber: #f5bd54; --amber-dim: rgba(245,189,84,.09); --amber-line: rgba(245,189,84,.32); }

.lgl-hero { max-width: 46rem; }
.lgl-title { font-size: clamp(2.2rem, 5.5vw, 3.6rem); line-height: 1.04; letter-spacing: -.02em; margin: .6rem 0 .9rem; text-wrap: balance; }
.lgl-sub { color: #c5d3da; font-size: clamp(1rem, 1.8vw, 1.18rem); max-width: 40rem; margin: 0; }
.lgl-meta { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.4rem; }
.lgl-meta-chip { border: 1px solid var(--line); border-radius: 999px; padding: .32rem .8rem; font-size: .78rem; color: var(--muted); background: rgba(255,255,255,.02); }
.lgl-meta-draft { color: var(--amber); border-color: var(--amber-line); background: var(--amber-dim); font-weight: 700; }

.lgl-warning { display: flex; gap: .9rem; align-items: flex-start; max-width: 58rem; margin: 2rem 0 0; padding: 1rem 1.2rem; border: 1px solid var(--amber-line); border-left-width: 3px; border-radius: .75rem; background: var(--amber-dim); color: #e8d5a8; font-size: .92rem; line-height: 1.6; }
.lgl-warning strong { color: var(--amber); }
.lgl-warning-mark { flex-shrink: 0; display: grid; place-items: center; width: 1.5rem; height: 1.5rem; margin-top: .1rem; border-radius: 50%; border: 1.5px solid var(--amber); color: var(--amber); font-weight: 900; font-size: .85rem; }
.lgl-warning-footer { margin-top: 2.5rem; }

.lgl-glance { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: .8rem; margin: 2rem 0 0; }
.lgl-glance-card { border: 1px solid var(--line); border-radius: .9rem; background: var(--panel); padding: 1rem 1.1rem; }
.lgl-glance-label { display: block; color: var(--accent); font-size: .72rem; font-weight: 850; letter-spacing: .1em; text-transform: uppercase; margin-bottom: .45rem; }
.lgl-glance-card p { margin: 0; color: #c5d3da; font-size: .86rem; line-height: 1.55; }

.lgl-layout { display: grid; grid-template-columns: 15rem minmax(0,1fr); gap: 2.5rem; margin-top: 2.6rem; padding-top: 2.2rem; border-top: 1px solid var(--line); align-items: start; }

.lgl-toc { position: sticky; top: 1.5rem; }
.lgl-toc summary { list-style: none; cursor: default; color: var(--muted); font-size: .72rem; font-weight: 850; letter-spacing: .12em; text-transform: uppercase; margin-bottom: .8rem; }
.lgl-toc summary::-webkit-details-marker { display: none; }
.lgl-toc ol { list-style: none; margin: 0; padding: 0; display: grid; gap: .1rem; border-left: 1px solid var(--line); }
.lgl-toc a { display: block; padding: .38rem .9rem; color: var(--muted); text-decoration: none; font-size: .84rem; line-height: 1.35; border-left: 2px solid transparent; margin-left: -1.5px; transition: color .15s, border-color .15s; }
.lgl-toc a:hover { color: var(--text); }
.lgl-toc a.is-active { color: var(--accent); border-left-color: var(--accent); font-weight: 700; }

.lgl-doc { max-width: 46rem; }
.lgl-section { padding: 1.6rem 0; border-bottom: 1px solid var(--line); scroll-margin-top: 1.5rem; }
.lgl-section:first-child { padding-top: 0; }
.lgl-section h2 { display: flex; align-items: baseline; gap: .8rem; font-size: 1.18rem; font-weight: 800; letter-spacing: -.01em; margin: 0 0 .8rem; color: var(--text); }
.lgl-num { flex-shrink: 0; min-width: 2rem; color: var(--accent); font-size: .82rem; font-weight: 850; font-variant-numeric: tabular-nums; opacity: .85; }
.lgl-section p, .lgl-section li { color: #cdd9df; font-size: .96rem; line-height: 1.75; }
.lgl-section p { margin: .45rem 0; }
.lgl-section ul { margin: .5rem 0; padding-left: 1.3rem; }
.lgl-section li { margin: .3rem 0; }
.lgl-section li::marker { color: var(--accent); }
.lgl-section a { color: var(--accent); text-decoration-color: rgba(37,220,145,.4); }
.lgl-section strong { color: var(--text); }

.lgl-verify { border: 1px dashed var(--amber-line); border-radius: .6rem; background: var(--amber-dim); padding: .65rem .9rem; font-size: .88rem !important; color: #e8d5a8 !important; }
.lgl-verify strong { color: var(--amber); }

.lgl-contact-cta { display: inline-flex; margin-top: .8rem; border-radius: .65rem; background: var(--accent); color: #03130d; padding: .75rem 1.1rem; font-weight: 850; text-decoration: none; font-size: .92rem; }
.lgl-contact-cta:hover { filter: brightness(1.08); }

.lgl-crosslink { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-top: 1.8rem; padding: 1rem 1.2rem; border: 1px solid var(--line); border-radius: .9rem; background: var(--panel); }
.lgl-crosslink span { color: var(--muted); font-size: .78rem; letter-spacing: .08em; text-transform: uppercase; font-weight: 800; }
.lgl-crosslink a { color: var(--accent); text-decoration: none; font-weight: 800; font-size: .95rem; }

@media (max-width: 900px) {
  .lgl-glance { grid-template-columns: repeat(2, minmax(0,1fr)); }
  .lgl-layout { grid-template-columns: 1fr; gap: 1.6rem; }
  .lgl-toc { position: static; }
  .lgl-toc-details:not([open]) summary { margin-bottom: 0; }
  .lgl-toc summary { cursor: pointer; display: flex; align-items: center; gap: .5rem; border: 1px solid var(--line); border-radius: .7rem; padding: .7rem 1rem; background: var(--panel); }
  .lgl-toc summary::after { content: '▾'; margin-left: auto; color: var(--accent); }
  .lgl-toc-details[open] summary::after { content: '▴'; }
  .lgl-toc ol { border-left: none; padding: .4rem .2rem; }
  .lgl-toc a.is-active { border-left-color: transparent; }
}
@media (max-width: 540px) {
  .lgl-glance { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: no-preference) {
  html { scroll-behavior: smooth; }
}
</style>

<script>
(function () {
  var links = document.querySelectorAll('.lgl-toc a');
  if (!links.length || !('IntersectionObserver' in window)) return;
  var map = {};
  links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
  var current = null;
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (e.isIntersecting) {
        if (current) current.classList.remove('is-active');
        current = map[e.target.id];
        if (current) current.classList.add('is-active');
      }
    });
  }, { rootMargin: '-15% 0px -70% 0px' });
  document.querySelectorAll('.lgl-section').forEach(function (s) { io.observe(s); });
  // Collapse mobile TOC after tapping a link
  var details = document.querySelector('.lgl-toc-details');
  links.forEach(function (a) {
    a.addEventListener('click', function () {
      if (window.matchMedia('(max-width: 900px)').matches && details) details.removeAttribute('open');
    });
  });
})();
</script>
@endsection

@extends('public.layouts.app')
@section('content')
@php $seo = ['title' => 'Privacy Policy — BiKuBe V1 Pilot']; @endphp

<article>
    <header class="content-hero manual-quote-hero">
        <p class="eyebrow">Legal · V1 Pilot Draft</p>
        <h1>Privacy Policy</h1>
        <p class="subtitle">BiKuBe delivery pilot — Narvik/Ballangen. Draft only. Legal verification required before public launch.</p>
    </header>

    <div class="content-body legal-body">
        <div class="legal-draft-warning">
            ⚠ <strong>DRAFT — NOT LEGALLY VERIFIED.</strong>
            This privacy policy has not been reviewed by a Norwegian lawyer or Data Protection Officer.
            Do not treat this as a final GDPR-compliant document or legal guarantee.
            Owner must verify all sections and confirm technical implementations before accepting real paying customers.
        </div>

        <h2>0. Controller details — current verified state</h2>
        <p><strong>Platform name:</strong> BiKuBe.</p>
        <p><strong>Pilot area:</strong> Narvik / Ballangen, Norway.</p>
        <p><strong>Public privacy contact:</strong> <a href="mailto:support@bikube.no">support@bikube.no</a>.</p>
        <p><strong>Legal controller/entity details:</strong> not yet published in this pilot draft. Owner must insert verified legal entity name, organisation number and registered address before accepting a paid public customer.</p>
        <p><strong>GDPR status:</strong> BiKuBe has basic access controls and privacy-aware design, but a formal GDPR compliance review is not completed. This policy is not a final compliance guarantee.</p>

        <h2>1. Who we are</h2>
        <p>BiKuBe is a local service coordination platform operating in Narvik and Ballangen, Norway. Questions about this draft policy: <a href="mailto:support@bikube.no">support@bikube.no</a></p>
        <p><strong>NEEDS OWNER VERIFY:</strong> Legal entity name, organisation number and registered address must be added here before public launch.</p>

        <h2>2. What data we collect</h2>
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

        <h2>3. What we do NOT store</h2>
        <ul>
            <li><strong>Card details:</strong> credit/debit card numbers, CVV and full card data are handled directly by Stripe. BiKuBe does not receive, store or process card numbers.</li>
            <li>Passwords are stored as hashes only.</li>
        </ul>

        <h2>4. Why we use your data</h2>
        <ul>
            <li>To coordinate and complete your delivery request</li>
            <li>To contact you about your quote and order status</li>
            <li>To process payment authorisation and eventual capture via Stripe</li>
            <li>To handle disputes and support requests</li>
            <li>To maintain an audit trail of order actions</li>
        </ul>

        <h2>5. Who we share data with</h2>
        <ul>
            <li><strong>Stripe:</strong> payment processing. Stripe's privacy policy applies to card data.</li>
            <li><strong>Assigned workers:</strong> the assigned worker for your order sees your pickup/drop-off address, contact phone and item description — only for the purpose of completing your delivery.</li>
            <li>We do not sell your data. We do not share data with advertisers.</li>
        </ul>

        <h2>6. Data retention</h2>
        <p><strong>NEEDS OWNER/LEGAL VERIFY:</strong> Specific retention periods must be defined and confirmed with legal/accounting requirements before public launch.</p>
        <p>Current pilot position: order and account data is retained for operational and dispute purposes. We do not have an automated deletion schedule in the V1 pilot.</p>

        <h2>7. Your rights</h2>
        <p>Under GDPR you have rights to access, correct, delete or export your personal data.</p>
        <p><strong>OWNER TODO:</strong> A formal data subject request process has not yet been implemented. To request access to or deletion of your data, contact <a href="mailto:support@bikube.no">support@bikube.no</a>. We will handle requests manually during the pilot period.</p>

        <h2>8. Cookies and tracking</h2>
        <p>BiKuBe uses session cookies for authentication and CSRF protection. No third-party advertising or tracking cookies are used in the V1 pilot.</p>
        <p><strong>NEEDS VERIFY:</strong> Cookie consent banner requirements under Norwegian law must be reviewed.</p>

        <h2>9. Security</h2>
        <p>BiKuBe uses HTTPS, hashed passwords, CSRF tokens and server-side access controls. Payment authorisation is handled by Stripe's PCI-compliant infrastructure.</p>
        <p><strong>NEEDS VERIFY:</strong> Formal security audit has not been completed. Do not treat this as a security compliance statement.</p>

        <h2>10. Contact</h2>
        <p>Privacy questions: <a href="mailto:support@bikube.no">support@bikube.no</a></p>

        <div class="legal-draft-warning" style="margin-top:2rem">
            <strong>DRAFT STATUS:</strong> This policy is a working draft and requires legal review before BiKuBe publicly accepts real customer data at scale.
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

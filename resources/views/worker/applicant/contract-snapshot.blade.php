<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>BiKuBe Worker Partner Agreement — {{ $application->name }}</title>
    <style>
        body{font-family:Arial,sans-serif;color:#0f172a;line-height:1.55;margin:32px}.box{border:1px solid #cbd5e1;border-radius:12px;padding:18px;margin:16px 0}.warn{background:#fff7ed;border-color:#fed7aa}.muted{color:#64748b}.sig{background:#ecfdf5;border-color:#a7f3d0}h1,h2{color:#0f766e}li{margin:4px 0}
    </style>
</head>
<body>
<h1>BiKuBe Worker Partner Agreement — Controlled Pilot</h1>
<p class="muted">DRAFT/ACCEPTANCE COPY. Typed acceptance only — not BankID signature and not qualified e-signature.</p>

<section class="box warn">
    <strong>Controlled internal UAT only.</strong>
    This agreement does not confirm employment, legal verification, insurance coverage, payout approval, public launch readiness, or broad dispatch eligibility.
</section>

<section class="box">
    <h2>1. Parties</h2>
    <p><strong>Temporary pilot merchant/legal seller:</strong> {{ $company['name'] }}, org.nr {{ $company['org_nr'] }}, {{ $company['address'] }}.</p>
    <p><strong>Merchant role:</strong> {{ $company['role'] }}.</p>
    <p><strong>MVA/VAT:</strong> {{ $company['mva'] }}.</p>
    <p><strong>Worker partner candidate:</strong> {{ $application->name }}, {{ $application->email }}, {{ $application->phone ?: 'phone not provided' }}.</p>
</section>

<section class="box">
    <h2>2. Independent partner / no employment promise</h2>
    <ul>
        <li>The applicant is treated as a controlled pilot worker partner candidate / oppdragstaker-style participant for UAT review.</li>
        <li>No guaranteed work, guaranteed income, automatic payout, or employment relationship is created by this typed acceptance.</li>
        <li>The worker may accept or reject assignments when the platform later enables controlled dispatch.</li>
        <li>Tax, MVA, ENK/self-employed status and reimbursement treatment require accountant/legal review before public launch.</li>
    </ul>
</section>

<section class="box">
    <h2>3. Pilot service scope</h2>
    <ul>@foreach($scope as $item)<li>{{ $item }}</li>@endforeach</ul>
</section>

<section class="box">
    <h2>4. Forbidden goods and services</h2>
    <ul>@foreach($forbidden as $item)<li>{{ $item }}</li>@endforeach</ul>
</section>

<section class="box">
    <h2>5. Receipt, proof and customer handover</h2>
    <ul>
        <li>Store receipt/proof of purchase must be uploaded when the pilot order includes a shop purchase.</li>
        <li>Delivery/handover proof must be recorded before customer confirmation.</li>
        <li>Customer data may be used only for the assigned BiKuBe order and support/dispute handling.</li>
    </ul>
</section>

<section class="box">
    <h2>6. Versions</h2>
    <p>Contract: {{ $contractVersion }}</p>
    <p>SOP: {{ $sopVersion }}</p>
    <p>Blocked items: {{ $blockedItemsVersion }}</p>
</section>

@if($signed && $signature)
<section class="box sig">
    <h2>Typed acceptance record</h2>
    <p><strong>Typed full name:</strong> {{ $signature['typed_full_name'] }}</p>
    <p><strong>Signed at:</strong> {{ $signature['signed_at'] }}</p>
    <p><strong>IP:</strong> {{ $signature['signed_ip'] }}</p>
    <p><strong>User agent:</strong> {{ $signature['signed_user_agent'] }}</p>
    <p><strong>Signature type:</strong> Typed acceptance recorded electronically — not BankID signature.</p>
</section>
@endif
</body>
</html>

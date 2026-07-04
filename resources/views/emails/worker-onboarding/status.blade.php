<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>BiKuBe worker onboarding update</title></head>
<body style="font-family:Arial,sans-serif;color:#0f172a;line-height:1.5">
    <h1>BiKuBe worker onboarding update</h1>
    <p>Hello {{ $application->name ?: $application->email }},</p>
    <p>{{ $messageText }}</p>
    <ul>
        <li>Application: #{{ $application->id }}</li>
        <li>Status: {{ $application->status }}</li>
        <li>Typed acceptance: {{ data_get($application->metadata, 'typed_acceptance_label', 'Typed acceptance pending — not BankID signature') }}</li>
        <li>Payout: {{ data_get($application->metadata, 'payout_readiness_status', 'manual_only / accountant_review_needed') }}</li>
    </ul>
    <p><strong>Important:</strong> this email does not enable real customer dispatch, payout, BankID/e-sign, or public launch.</p>
    <p>Open your BiKuBe applicant/worker portal for current status.</p>
</body>
</html>

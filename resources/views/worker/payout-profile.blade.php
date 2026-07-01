@extends('worker.layout')

@section('title', 'Payout profile')

@push('styles')
<style>
    .pp-wrap { display:flex; flex-direction:column; gap:1rem; }

    .pp-panel { position:relative; padding:1.25rem 1.35rem; }
    .pp-panel-head { display:flex; align-items:flex-start; gap:.85rem; margin-bottom:1rem; }
    .pp-panel-head h2 { margin:0; font-size:1.02rem; line-height:1.3; }
    .pp-panel-head .pp-sub { margin:.2rem 0 0; font-size:.82rem; color:var(--muted); }

    /* Status trio */
    .pp-status-trio { margin-top:.25rem; }
    .pp-chip-label { display:flex; align-items:center; gap:.45rem; }
    .pp-dot { width:.55rem; height:.55rem; border-radius:50%; flex:0 0 auto; background:var(--muted); box-shadow:0 0 0 3px rgba(148,163,184,.12); }
    .pp-dot.is-ok { background:var(--green); box-shadow:0 0 0 3px rgba(var(--brand-rgb),.16); }
    .pp-dot.is-warn { background:var(--amber); box-shadow:0 0 0 3px rgba(245,189,84,.16); }
    .pp-dot.is-danger { background:var(--danger); box-shadow:0 0 0 3px rgba(239,68,68,.16); }

    .pp-pill { display:inline-flex; align-items:center; gap:.4rem; padding:.16rem .55rem; border-radius:999px; font-size:.74rem; font-weight:600; letter-spacing:.01em; border:1px solid var(--line); background:rgba(148,163,184,.08); color:var(--text); }
    .pp-pill.is-ok { color:var(--green); border-color:rgba(var(--brand-rgb),.35); background:rgba(var(--brand-rgb),.10); }
    .pp-pill.is-warn { color:var(--amber); border-color:rgba(245,189,84,.35); background:rgba(245,189,84,.10); }
    .pp-pill.is-danger { color:var(--danger); border-color:rgba(239,68,68,.35); background:rgba(239,68,68,.10); }

    /* Callouts */
    .pp-callout { display:flex; gap:.85rem; padding:.9rem 1rem; border-radius:12px; border:1px solid var(--line); background:rgba(148,163,184,.05); }
    .pp-callout.is-warn { border-color:rgba(245,189,84,.30); background:rgba(72,50,10,.45); }
    .pp-callout-body { min-width:0; }
    .pp-callout-body .pp-callout-title { margin:0 0 .4rem; font-size:.82rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:var(--text); }
    .pp-callout.is-warn .pp-callout-title { color:var(--amber); }
    .pp-callout-body ul { margin:0; padding-left:1.1rem; font-size:.82rem; line-height:1.7; color:var(--muted); }
    .pp-callout-body p { margin:.25rem 0; font-size:.84rem; color:var(--muted); }

    /* Grid */
    .pp-grid { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }

    /* Form */
    .pp-field { display:flex; flex-direction:column; gap:.35rem; margin-bottom:.95rem; }
    .pp-field > label { font-size:.82rem; font-weight:600; color:var(--text); letter-spacing:.01em; }
    .pp-field input,
    .pp-field select {
        width:100%;
        padding:.62rem .7rem;
        border-radius:10px;
        border:1px solid var(--line);
        background:var(--panel);
        color:var(--text);
        font-size:.9rem;
        transition:border-color .15s ease, box-shadow .15s ease;
    }
    .pp-field input::placeholder { color:var(--muted); }
    .pp-field input:focus-visible,
    .pp-field select:focus-visible {
        outline:none;
        border-color:rgba(var(--brand-rgb),.6);
        box-shadow:0 0 0 3px rgba(var(--brand-rgb),.18);
    }

    .pp-btn-gradient {
        width:100%;
        margin-top:.5rem;
        padding:.78rem 1rem;
        border:none;
        border-radius:11px;
        font-size:.92rem;
        font-weight:700;
        letter-spacing:.01em;
        color:#06210f;
        cursor:pointer;
        background:linear-gradient(135deg, var(--brand-a), var(--brand-b));
        box-shadow:0 8px 22px -10px rgba(var(--brand-rgb),.7);
        transition:transform .15s ease, box-shadow .15s ease, filter .15s ease;
    }
    .pp-btn-gradient:hover { transform:translateY(-1px); filter:brightness(1.05); box-shadow:0 12px 26px -10px rgba(var(--brand-rgb),.8); }
    .pp-btn-gradient:focus-visible { outline:none; box-shadow:0 0 0 3px rgba(var(--brand-rgb),.35); }

    /* Secure microcopy row */
    .pp-secure { display:flex; align-items:center; gap:.5rem; margin-top:.85rem; padding:.55rem .7rem; border-radius:10px; border:1px solid var(--line); background:rgba(var(--brand-rgb),.05); font-size:.76rem; color:var(--muted); }
    .pp-secure svg { flex:0 0 auto; color:var(--green); }
    .pp-secure strong { color:var(--text); font-weight:600; }

    .pp-divider-note { font-size:.85rem; color:var(--muted); margin:0 0 1rem; line-height:1.6; }

    @media (max-width:720px) {
        .pp-grid { grid-template-columns:1fr; }
    }

    @media (prefers-reduced-motion: reduce) {
        .pp-btn-gradient { transition:none; }
        .pp-btn-gradient:hover { transform:none; }
    }
</style>
@endpush

@section('content')

@php
    // Map a status string to a pill/dot state class without altering any value.
    $ppState = function ($status) {
        $s = (string) $status;
        if (in_array($s, ['approved', 'verified', 'active', 'complete', 'completed'], true)) return 'is-ok';
        if (in_array($s, ['rejected', 'failed', 'declined', 'blocked'], true)) return 'is-danger';
        return 'is-warn';
    };
@endphp

<div class="worker-page-head">
    <div>
        <p class="worker-hero-eyebrow">Payout readiness</p>
        <h1>Payout profile</h1>
        <p class="muted">Required before future settlements can be paid. No payout is executed from this page.</p>
    </div>
    <a class="worker-btn" href="{{ route('worker.dashboard') }}">← Dashboard</a>
</div>

<div class="pp-wrap">

    {{-- Status card --}}
    <section class="glass pp-panel">
        <div class="watermark"><span class="wm-mark">BiKuBe</span></div>

        <div class="pp-panel-head">
            <span class="icon-badge is-customer is-blue" aria-hidden="true">●</span>
            <div>
                <p class="kicker"><span class="live-dot"></span> Review status</p>
                <h2>Compliance overview</h2>
                <p class="pp-sub">Live state of your payout, tax and identity reviews.</p>
            </div>
        </div>

        <div class="stat-trio pp-status-trio">
            <div class="stat-chip">
                <div class="stat-chip-top pp-chip-label">
                    <span class="pp-dot {{ $ppState($profile->status) }}"></span> Profile status
                </div>
                <div class="stat-chip-val">
                    <span class="pp-pill {{ $ppState($profile->status) }}">{{ str($profile->status)->replace('_', ' ')->title() }}</span>
                </div>
            </div>

            <div class="stat-chip">
                <div class="stat-chip-top pp-chip-label">
                    <span class="pp-dot {{ $ppState($profile->tax_profile_status) }}"></span> Tax review
                </div>
                <div class="stat-chip-val">
                    <span class="pp-pill {{ $ppState($profile->tax_profile_status) }}">{{ str($profile->tax_profile_status)->replace('_', ' ')->title() }}</span>
                </div>
            </div>

            <div class="stat-chip">
                <div class="stat-chip-top pp-chip-label">
                    <span class="pp-dot {{ $ppState($profile->identity_profile_status) }}"></span> Identity review
                </div>
                <div class="stat-chip-val">
                    <span class="pp-pill {{ $ppState($profile->identity_profile_status) }}">{{ str($profile->identity_profile_status)->replace('_', ' ')->title() }}</span>
                </div>
            </div>
        </div>

        @if(count($readiness['blockers'] ?? []))
            <div class="pp-callout is-warn" style="margin-top:1rem">
                <span class="icon-badge is-amber" aria-hidden="true">!</span>
                <div class="pp-callout-body">
                    <p class="pp-callout-title">Blockers</p>
                    @foreach($readiness['blockers'] as $reason)
                        <p>{{ $reason }}</p>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    <div class="pp-grid">

        {{-- Edit profile form --}}
        <section class="glass hover-lift pp-panel">
            <div class="pp-panel-head">
                <span class="icon-badge is-store is-amber" aria-hidden="true">✎</span>
                <div>
                    <p class="kicker">Banking details</p>
                    <h2>Update profile</h2>
                    <p class="pp-sub">All sensitive fields are encrypted at rest.</p>
                </div>
            </div>

            <form method="post" action="{{ route('worker.payout-profile.update') }}">
                @csrf

                <div class="pp-field">
                    <label for="pp-payout-method">Payout method</label>
                    <select name="payout_method" id="pp-payout-method">
                        <option value="manual_bank_review"        @selected($profile->payout_method === 'manual_bank_review')>Manual bank review</option>
                        <option value="vipps_deferred"            @selected($profile->payout_method === 'vipps_deferred')>Vipps deferred</option>
                        <option value="external_provider_deferred" @selected($profile->payout_method === 'external_provider_deferred')>External provider deferred</option>
                    </select>
                </div>

                <div class="pp-field">
                    <label for="pp-account-holder-name">Account holder name</label>
                    <input
                        name="account_holder_name"
                        id="pp-account-holder-name"
                        value="{{ $profile->account_holder_name }}"
                        autocomplete="name"
                        placeholder="Full legal name"
                    >
                </div>

                <div class="pp-field">
                    <label for="pp-bank-account">Bank account number</label>
                    <input
                        name="bank_account"
                        id="pp-bank-account"
                        autocomplete="off"
                        placeholder="{{ $profile->bank_account_last_four ? 'Stored · ••••'.$profile->bank_account_last_four : 'Not stored' }}"
                    >
                </div>

                <div class="pp-field">
                    <label for="pp-iban">IBAN</label>
                    <input
                        name="iban"
                        id="pp-iban"
                        autocomplete="off"
                        placeholder="{{ $profile->iban_last_four ? 'Stored · ••••'.$profile->iban_last_four : 'Not stored' }}"
                    >
                </div>

                <div class="pp-field">
                    <label for="pp-swift-bic">SWIFT / BIC</label>
                    <input
                        name="swift_bic"
                        id="pp-swift-bic"
                        autocomplete="off"
                        placeholder="{{ $profile->swift_bic_last_four ? 'Stored · ••••'.$profile->swift_bic_last_four : 'Not stored' }}"
                    >
                </div>

                <div class="pp-field">
                    <label for="pp-vipps-phone">Vipps phone number</label>
                    <input
                        name="vipps_phone"
                        id="pp-vipps-phone"
                        autocomplete="off"
                        placeholder="{{ $profile->vipps_phone_last_four ? 'Stored · ••••'.$profile->vipps_phone_last_four : 'Not stored' }}"
                    >
                </div>

                <input type="hidden" name="country"  value="NO">
                <input type="hidden" name="currency" value="NOK">

                <button class="pp-btn-gradient">Save encrypted profile</button>

                <div class="pp-secure">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span><strong>Encrypted at rest.</strong> No payout is executed from this page.</span>
                </div>
            </form>
        </section>

        {{-- Submit for review --}}
        <section class="glass hover-lift pp-panel">
            <div class="pp-panel-head">
                <span class="icon-badge is-customer is-blue" aria-hidden="true">➤</span>
                <div>
                    <p class="kicker">Operations review</p>
                    <h2>Submit for review</h2>
                </div>
            </div>

            <p class="pp-divider-note">
                Once all fields are saved, submit the profile for manual review by the operations team.
                Approval is required before any settlement can be paid out.
            </p>

            <form method="post" action="{{ route('worker.payout-profile.submit') }}">
                @csrf
                <button class="btn" style="width:100%">Submit profile for review</button>
            </form>

            <div class="pp-callout" style="margin-top:1.2rem">
                <span class="icon-badge is-customer is-blue" aria-hidden="true">i</span>
                <div class="pp-callout-body">
                    <p class="pp-callout-title">What happens next</p>
                    <ul>
                        <li>Operations team receives a review notification</li>
                        <li>Identity and tax reviews must also pass</li>
                        <li>No payout is created from this page</li>
                        <li>Bank data is encrypted at rest</li>
                    </ul>
                </div>
            </div>

            <div style="margin-top:1rem">
                <a class="worker-btn" href="{{ route('worker.payout-reviews.index') }}" style="width:100%;justify-content:center">
                    Go to tax &amp; identity reviews →
                </a>
            </div>
        </section>

    </div>
</div>
@endsection

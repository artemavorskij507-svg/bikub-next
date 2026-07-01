@extends('worker.layout')

@section('title', 'Tax & identity reviews')

@push('styles')
<style>
    .pr-wrap{--pr-radius:16px}

    .pr-head{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;flex-wrap:wrap;margin-bottom:1.4rem}
    .pr-head h1{margin:.35rem 0 .4rem;font-size:1.55rem;letter-spacing:-.01em}
    .pr-head .pr-sub{max-width:46ch}

    .pr-grid{
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:1.1rem;
    }

    .pr-card{position:relative;overflow:hidden;padding:1.35rem 1.35rem 1.45rem}
    .pr-card .wm-mark{font-size:6.5rem}

    .pr-card-head{
        display:flex;align-items:flex-start;gap:.85rem;
        margin-bottom:1.1rem;position:relative;z-index:1;
    }
    .pr-card-head .pr-head-text{flex:1;min-width:0}
    .pr-card-head h2{
        margin:.15rem 0 0;font-size:1.12rem;letter-spacing:-.01em;color:var(--text);
    }
    .pr-status-row{
        display:flex;align-items:center;justify-content:space-between;gap:.6rem;
    }

    .pr-pill{
        display:inline-flex;align-items:center;gap:.4rem;
        font-size:.66rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
        padding:.32rem .6rem;border-radius:999px;
        border:1px solid var(--line2);background:rgba(148,163,184,.08);color:var(--muted);
        white-space:nowrap;
    }
    .pr-pill::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor;flex:none}
    .pr-pill.is-ok{border-color:rgba(var(--brand-rgb),.4);background:rgba(var(--brand-rgb),.1);color:#d0fff0}
    .pr-pill.is-warn{border-color:rgba(245,189,84,.4);background:rgba(245,189,84,.1);color:var(--amber)}
    .pr-pill.is-danger{border-color:rgba(251,113,133,.4);background:rgba(98,29,43,.4);color:#ffd9df}

    .pr-callout{
        position:relative;z-index:1;
        display:flex;gap:.7rem;align-items:flex-start;
        margin-bottom:1.05rem;padding:.8rem .85rem;
        border-radius:12px;border:1px solid rgba(245,189,84,.3);
        background:rgba(72,50,10,.5);
    }
    .pr-callout .icon-badge{flex:none}
    .pr-callout-body{min-width:0}
    .pr-callout-body .kicker{color:var(--amber);margin-bottom:.25rem}
    .pr-callout-body p{margin:0;font-size:.85rem;color:var(--text);opacity:.92;line-height:1.55}

    .pr-form{position:relative;z-index:1;display:flex;flex-direction:column;gap:.95rem}
    .pr-field{display:flex;flex-direction:column;gap:.4rem}
    .pr-field label{
        font-size:.74rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:var(--muted);
    }
    .pr-field textarea{
        width:100%;box-sizing:border-box;resize:vertical;
        font:inherit;font-size:.9rem;line-height:1.5;color:var(--text);
        padding:.7rem .8rem;border-radius:11px;
        border:1px solid var(--line2);
        background:rgba(15,23,42,.35);
        transition:border-color .18s ease,box-shadow .18s ease,background .18s ease;
    }
    .pr-field textarea::placeholder{color:var(--muted);opacity:.7}
    .pr-field textarea:hover{border-color:rgba(var(--brand-rgb),.3)}
    .pr-field textarea:focus{
        outline:none;
        border-color:rgba(var(--brand-rgb),.6);
        background:rgba(15,23,42,.5);
        box-shadow:0 0 0 3px rgba(var(--brand-rgb),.18),0 0 22px rgba(var(--brand-rgb),.12);
    }

    .pr-submit{width:100%;margin-top:.15rem}

    .pr-locked{
        position:relative;z-index:1;margin-top:1.15rem;padding:.95rem 1rem;
        border-radius:12px;border:1px dashed var(--line2);
        background:repeating-linear-gradient(135deg,rgba(148,163,184,.05),rgba(148,163,184,.05) 10px,rgba(148,163,184,.02) 10px,rgba(148,163,184,.02) 20px);
    }
    .pr-locked-head{display:flex;align-items:center;gap:.55rem;margin-bottom:.6rem}
    .pr-locked-glyph{
        width:30px;height:30px;flex:none;border-radius:9px;
        display:grid;place-items:center;font-size:.95rem;
        border:1px solid var(--line2);background:rgba(148,163,184,.08);
        filter:grayscale(.2);
    }
    .pr-locked-head .kicker{margin:0}
    .pr-locked .pr-disabled-btn{
        width:100%;opacity:.5;cursor:not-allowed;
    }
    .pr-locked-note{
        margin:.6rem 0 0;font-size:.74rem;line-height:1.6;color:var(--muted);
    }

    .pr-process{margin-top:1.1rem;position:relative;overflow:hidden}
    .pr-process .kicker{margin-bottom:.85rem}
    .pr-checklist{list-style:none;margin:0;padding:0;display:grid;gap:.6rem}
    .pr-checklist li{
        display:flex;align-items:flex-start;gap:.65rem;
        font-size:.86rem;line-height:1.5;color:var(--text);opacity:.92;
    }
    .pr-check{
        flex:none;width:20px;height:20px;border-radius:6px;margin-top:.05rem;
        display:grid;place-items:center;font-size:.7rem;font-weight:800;
        color:var(--green);
        border:1px solid rgba(var(--brand-rgb),.4);
        background:rgba(var(--brand-rgb),.1);
    }

    @media (max-width:720px){
        .pr-grid{grid-template-columns:1fr}
        .pr-head{align-items:flex-start}
    }

    @media (prefers-reduced-motion:reduce){
        .pr-field textarea{transition:none}
    }
</style>
@endpush

@section('content')

<div class="pr-wrap">

    <div class="pr-head">
        <div>
            <p class="worker-hero-eyebrow">Payout compliance</p>
            <h1>Tax &amp; identity reviews</h1>
            <p class="muted pr-sub">Text attestations are reviewed manually. No approval is implied by submission alone.</p>
        </div>
        <a class="worker-btn" href="{{ route('worker.payout-profile.show') }}">← Payout profile</a>
    </div>

    <div class="pr-grid">

        @foreach(['identity' => $identity, 'tax' => $tax] as $type => $review)
        <section class="glass hover-lift worker-card pr-card">
            <div class="watermark"><span class="wm-mark">{{ $type === 'identity' ? '👤' : '🧾' }}</span></div>

            {{-- Header --}}
            <div class="pr-card-head">
                <span class="icon-badge {{ $type === 'identity' ? 'is-customer is-blue' : 'is-amber' }}">{{ $type === 'identity' ? '👤' : '🧾' }}</span>
                <div class="pr-head-text">
                    <p class="kicker">{{ str($type)->title() }} review</p>
                    <div class="pr-status-row">
                        <h2>{{ str($review->status)->replace('_', ' ')->title() }}</h2>
                        <span class="pr-pill
                            @if(in_array($review->status, ['approved','accepted'])) is-ok
                            @elseif($review->status === 'rejected') is-danger
                            @else is-warn @endif">
                            {{ str($review->status)->replace('_', ' ')->upper() }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Requested changes --}}
            @if($review->requested_changes)
                <div class="pr-callout">
                    <span class="icon-badge is-amber">⚠️</span>
                    <div class="pr-callout-body">
                        <p class="kicker">Requested changes</p>
                        <p>{{ $review->requested_changes }}</p>
                    </div>
                </div>
            @endif

            {{-- Submission form --}}
            <form class="pr-form" method="post" action="{{ route('worker.payout-reviews.submit', $type) }}">
                @csrf

                <div class="pr-field">
                    <label for="evidence_summary_{{ $type }}">Evidence summary</label>
                    <textarea
                        id="evidence_summary_{{ $type }}"
                        name="evidence_summary"
                        required
                        rows="4"
                        placeholder="Describe your {{ $type }} evidence clearly."
                    >{{ old('evidence_summary', $review->evidence_summary) }}</textarea>
                </div>

                <div class="pr-field">
                    <label for="worker_note_{{ $type }}">Your note (optional)</label>
                    <textarea
                        id="worker_note_{{ $type }}"
                        name="worker_note"
                        rows="2"
                        placeholder="Additional context for the reviewer."
                    >{{ old('worker_note', $review->worker_note) }}</textarea>
                </div>

                <button class="btn primary pr-submit">
                    Submit {{ str($type)->title() }} attestation
                </button>
            </form>

            {{-- Document upload --}}
            <div class="pr-locked">
                <div class="pr-locked-head">
                    <span class="pr-locked-glyph">🔒</span>
                    <p class="kicker">Document upload</p>
                </div>
                <button class="btn pr-disabled-btn" disabled
                    title="Private document upload requires approved media security policy.">
                    Document upload unavailable
                </button>
                <p class="pr-locked-note">
                    Private document upload requires approved media security policy.
                    Images are disabled until EXIF stripping is configured.
                    Virus scanning is not yet configured.
                </p>
            </div>

        </section>
        @endforeach

    </div>

    <section class="glass worker-card pr-process">
        <p class="kicker">Review process</p>
        <ul class="pr-checklist">
            <li><span class="pr-check">✓</span><span>Submit text attestations for both identity and tax reviews</span></li>
            <li><span class="pr-check">✓</span><span>Operations team reviews each submission manually</span></li>
            <li><span class="pr-check">✓</span><span>Both reviews must be approved before settlements can be paid</span></li>
            <li><span class="pr-check">✓</span><span>No payment or payout is created from this page</span></li>
            <li><span class="pr-check">✓</span><span>Evidence is private — not visible to customers</span></li>
        </ul>
    </section>

</div>

@endsection

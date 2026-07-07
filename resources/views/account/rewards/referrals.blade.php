@extends('layouts.account-shell')
@section('title', 'Referrals')
@section('content')
@php
    $total      = $referrals->count();
    $registered = $referrals->where('status','registered')->count();
    $qualified  = $referrals->where('status','qualified')->count();
    $pending    = $referrals->whereIn('status',['pending','registered'])->count();
@endphp

<div style="max-width:920px;margin:0 auto">

    {{-- Header --}}
    <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.25rem;flex-wrap:wrap">
        <h1 style="font-size:1.4rem;margin:0;display:flex;align-items:center;gap:.5rem">
            <svg width="22" height="22" style="color:var(--accent,#3ddc97)"><use href="#i-user"></use></svg>
            Referral program
        </h1>
        <span class="chip-amber" style="margin-left:auto">Pilot</span>
    </div>

    @if(!$enabled)
        <div class="bkb-card fade-up" style="text-align:center;padding:2.5rem 1.5rem">
            <div style="width:56px;height:56px;border-radius:16px;display:grid;place-items:center;margin:0 auto 1rem;background:rgba(245,189,84,.12);color:var(--amber,#f5bd54)">
                <svg width="26" height="26"><use href="#i-lock"></use></svg>
            </div>
            <h2 style="margin:0 0 .4rem;font-size:1.1rem">Not active yet</h2>
            <p style="color:var(--muted);margin:0">Referral rewards are prepared but not active in this pilot yet.</p>
        </div>
    @else
        {{-- Invite code card --}}
        <div class="bkb-card fade-up" style="margin-bottom:1.25rem">
            <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.75rem;color:var(--muted);font-size:.82rem;text-transform:uppercase;letter-spacing:.06em">
                <svg width="16" height="16"><use href="#i-pin"></use></svg> Your invite code
            </div>
            <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap">
                <code id="refCode" style="font-size:1.25rem;font-weight:700;letter-spacing:.05em;padding:.55rem .9rem;border-radius:12px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1)">{{ $code->code }}</code>
                <button type="button" onclick="copyRef()" class="btn-secondary btn-sm" id="copyBtn">Copy link</button>
            </div>
            <div style="margin-top:.6rem;color:var(--muted);font-size:.85rem;word-break:break-all">{{ $referralLink }}</div>
        </div>

        {{-- Status cards --}}
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.85rem;margin-bottom:1.25rem">
            <div class="bkb-card" style="padding:1rem;text-align:center">
                <div style="font-size:1.6rem;font-weight:800">{{ $total }}</div>
                <div style="color:var(--muted);font-size:.76rem;margin-top:.2rem">Total</div>
            </div>
            <div class="bkb-card" style="padding:1rem;text-align:center">
                <div style="font-size:1.6rem;font-weight:800;color:var(--accent,#3ddc97)">{{ $registered }}</div>
                <div style="color:var(--muted);font-size:.76rem;margin-top:.2rem">Registered</div>
            </div>
            <div class="bkb-card" style="padding:1rem;text-align:center">
                <div style="font-size:1.6rem;font-weight:800;color:#60a5fa">{{ $qualified }}</div>
                <div style="color:var(--muted);font-size:.76rem;margin-top:.2rem">Qualified</div>
            </div>
            <div class="bkb-card" style="padding:1rem;text-align:center">
                <div style="font-size:1.6rem;font-weight:800;color:var(--amber,#f5bd54)">{{ $pending }}</div>
                <div style="color:var(--muted);font-size:.76rem;margin-top:.2rem">In review</div>
            </div>
        </div>

        {{-- Referral list --}}
        <div class="bkb-card fade-up" style="padding:1.1rem 1.25rem">
            <h2 style="font-size:.95rem;margin:0 0 .85rem;display:flex;align-items:center;gap:.45rem;color:var(--muted)">
                <svg width="16" height="16"><use href="#i-orders"></use></svg> Referred users
            </h2>

            @if($referrals->isEmpty())
                <div style="text-align:center;padding:1.75rem 1rem;color:var(--muted)">
                    <div style="width:48px;height:48px;border-radius:14px;display:grid;place-items:center;margin:0 auto .75rem;background:rgba(255,255,255,.05)">
                        <svg width="22" height="22"><use href="#i-user"></use></svg>
                    </div>
                    No referrals yet. Share your invite link to get started.
                </div>
            @else
                <div style="display:flex;flex-direction:column;gap:.5rem">
                    @foreach($referrals as $r)
                        @php($st = $r->status)
                        @php($cls = match($st) {
                            'qualified'  => 'chip-blue',
                            'registered' => 'chip-green',
                            'pending'    => 'chip-amber',
                            'rejected'   => 'chip-danger',
                            default      => 'chip-amber'
                        })
                        @endphp
                        <div style="display:flex;align-items:center;gap:.75rem;padding:.7rem .85rem;border-radius:12px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06)">
                            <div style="width:34px;height:34px;border-radius:10px;display:grid;place-items:center;background:rgba(255,255,255,.05);flex-shrink:0">
                                <svg width="18" height="18" style="color:var(--muted)"><use href="#i-user"></use></svg>
                            </div>
                            <div style="flex:1;min-width:0">
                                <div style="font-weight:600;font-size:.9rem">Referred user #{{ $r->referred_user_id ?? 'pending' }}</div>
                                <div style="color:var(--muted);font-size:.76rem">
                                    @if($r->qualified_at) Qualified {{ $r->qualified_at->format('d.m.Y') }} @else Awaiting qualification @endif
                                </div>
                            </div>
                            <span class="{{ $cls }}">{{ $st }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <p class="bikube-disclaimer" style="margin:1.1rem 0 0;text-align:center">{{ $disclaimer }}</p>
    @endif
</div>

@push('scripts')
<script>
function copyRef(){
    var link = @json($referralLink ?? '');
    if(!link) return;
    navigator.clipboard.writeText(link).then(function(){
        var b=document.getElementById('copyBtn');
        if(b){var t=b.textContent;b.textContent='Copied!';setTimeout(function(){b.textContent=t;},1500);}
    }).catch(function(){});
}
</script>
@endpush

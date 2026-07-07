@extends('layouts.public-shell')
@section('title', 'Referral')
@section('content')
<div class="bkb-card fade-up" style="max-width:640px;margin:2.5rem auto;padding:0;overflow:hidden">

    @if(!$enabled)
        {{-- Program disabled (feature flag off) --}}
        <div style="padding:2.5rem 2rem;text-align:center">
            <div style="width:64px;height:64px;border-radius:18px;display:grid;place-items:center;margin:0 auto 1.2rem;background:rgba(245,189,84,.12);color:var(--amber,#f5bd54)">
                <svg width="30" height="30"><use href="#i-lock"></use></svg>
            </div>
            <h1 style="font-size:1.5rem;margin:0 0 .5rem">Referral program</h1>
            <p style="color:var(--muted);margin:0">Referral program is not active in this pilot yet.</p>
        </div>
    @elseif(!$valid)
        {{-- Invalid / revoked code — premium empty state --}}
        <div style="padding:2.5rem 2rem;text-align:center">
            <div style="width:64px;height:64px;border-radius:18px;display:grid;place-items:center;margin:0 auto 1.2rem;background:rgba(239,68,68,.12);color:#ef4444">
                <svg width="30" height="30"><use href="#i-support"></use></svg>
            </div>
            <h1 style="font-size:1.5rem;margin:0 0 .5rem">Code not found</h1>
            <p style="color:var(--muted);margin:0 0 1.5rem">This referral code is invalid or no longer active.</p>
            <a href="{{ url('/') }}" class="btn-primary">Go to BiKuBe</a>
        </div>
    @else
        {{-- Valid invite — premium hero --}}
        <div class="bkb-hero bkb-hero-compact" style="border-radius:0;margin:0">
            <div class="bkb-hero-aurora"></div>
            <div class="bkb-hero-content" style="align-items:flex-start;text-align:left">
                <span class="chip-blue" style="margin-bottom:.75rem">Invitation</span>
                <h1 class="bkb-hero-greeting" style="font-size:1.7rem">Join BiKuBe with an invite</h1>
                <p class="bkb-hero-sub" style="margin-bottom:1.25rem">
                    You were invited with code <strong style="color:var(--accent,#3ddc97)">{{ $code }}</strong>.
                    Create an account to start using local services in Narvik.
                </p>

                <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;margin-bottom:1.25rem;width:100%">
                    <code style="font-size:1.05rem;letter-spacing:.06em;padding:.6rem .9rem;border-radius:12px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1)">{{ $code }}</code>
                </div>

                <div class="bkb-hero-actions" style="flex-wrap:wrap">
                    <a href="{{ route('register') }}" class="btn-primary">Create account</a>
                    @auth
                        <a href="{{ route('account.dashboard') }}" class="btn-secondary">My account →</a>
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary">Already have an account? Sign in</a>
                    @endauth
                </div>
            </div>
        </div>
    @endif

    <div style="padding:.25rem 2rem 2rem">
        <p class="bikube-disclaimer" style="margin:.5rem 0 0;text-align:center">{{ $disclaimer }}</p>
    </div>
</div>
@endsection

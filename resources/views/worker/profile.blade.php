@extends('worker.layout')
@section('title', 'My profile')
@section('content')
<style>
.profile-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:1rem;align-items:start}
.avatar-ring{display:grid;width:5.5rem;height:5.5rem;place-items:center;border-radius:999px;background:linear-gradient(135deg,#25c889,#0c7c5b);font-size:2.1rem;font-weight:950;color:#02130d;margin:0 auto .75rem;box-shadow:0 0 32px rgba(52,230,154,.28)}
.profile-name{text-align:center;font-size:1.1rem;font-weight:950;margin:0 0 .2rem}
.profile-email{text-align:center;color:var(--muted);font-size:.8rem;margin:0 0 1rem}
.profile-divider{border:none;border-top:1px solid var(--line);margin:.9rem 0}
.field-group{display:grid;gap:.75rem;margin:.75rem 0}
.field-hint{color:var(--muted);font-size:.75rem;margin:.25rem 0 0}
@media(max-width:780px){.profile-grid{grid-template-columns:1fr}}
</style>

<div class="worker-page-head">
    <div>
        <p class="worker-hero-eyebrow">Account</p>
        <h1>My profile</h1>
        <p class="muted">Update your personal details and worker information.</p>
    </div>
</div>

<div class="profile-grid">
    {{-- Main form --}}
    <form method="post" action="{{ route('worker.profile.update') }}" class="worker-card">
        @csrf
        @method('PATCH')

        <h3 style="margin:0 0 .85rem;font-size:1rem">Personal information</h3>

        <div class="field-group">
            <label>
                Full name
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name" placeholder="Your full name">
            </label>
            <label>
                Phone number
                <input type="tel" name="phone" value="{{ old('phone', $user->workerProfile?->phone ?? '') }}" autocomplete="tel" placeholder="+47 xxx xx xxx">
                <span class="field-hint">Optional. Used for urgent order contact only.</span>
            </label>
            <label>
                Vehicle type
                <input type="text" name="vehicle_type" value="{{ old('vehicle_type', $user->workerProfile?->vehicle_type ?? '') }}" placeholder="e.g. Car, Bicycle, Van…">
                <span class="field-hint">Helps dispatch match you to compatible order types.</span>
            </label>
            <label>
                Email address <span style="color:var(--muted);font-weight:normal">(read-only)</span>
                <input type="email" value="{{ $user->email }}" disabled style="opacity:.48;cursor:not-allowed">
                <span class="field-hint">To change email address, open a support ticket.</span>
            </label>
        </div>

        <div class="actions" style="margin-top:1.1rem">
            <button class="btn primary" type="submit">Save changes</button>
        </div>
    </form>

    {{-- Sidebar cards --}}
    <div class="grid">
        <article class="worker-card" style="text-align:center;padding:1.5rem 1rem">
            <div class="avatar-ring">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
            <p class="profile-name">{{ $user->name }}</p>
            <p class="profile-email">{{ $user->email }}</p>
            <span class="worker-status-pill">Worker</span>
        </article>

        <article class="worker-card">
            <h3 style="margin:0 0 .75rem;font-size:.92rem;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;font-weight:950">Account status</h3>
            <div class="kv"><span>Worker ID</span><strong>#{{ $user->id }}</strong></div>
            <div class="kv"><span>Member since</span><strong>{{ $user->created_at->format('d M Y') }}</strong></div>
            @php $avStatus = $user->workerAvailability?->status ?? 'offline'; @endphp
            <div class="kv">
                <span>Presence</span>
                <strong style="color:{{ in_array($avStatus, ['online','available']) ? 'var(--green)' : 'var(--muted)' }}">
                    {{ ucfirst($avStatus) }}
                </strong>
            </div>
            <div class="kv"><span>Profile</span><strong>{{ ucfirst($user->workerProfile?->status ?? 'active') }}</strong></div>
        </article>

        <article class="worker-card">
            <h3 style="margin:0 0 .5rem;font-size:.9rem">Security &amp; access</h3>
            <p class="muted" style="font-size:.82rem;margin:0 0 .85rem">To reset your password or change email, contact the support team.</p>
            <div class="actions">
                <a class="btn" href="{{ route('worker.support.index') }}" style="font-size:.82rem">Open support ticket</a>
            </div>
        </article>
    </div>
</div>
@endsection

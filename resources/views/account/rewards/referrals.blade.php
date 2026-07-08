@extends('layouts.account-shell')
@section('title', 'Referral Program')
@section('content')
@php
    $total      = $referrals->count();
    $registered = $referrals->where('status','registered')->count();
    $qualified  = $referrals->where('status','qualified')->count();
    $inReview   = $referrals->where('status','in_review')->count();

    function bkbIcon($name, $size = 20) {
        $paths = [
            'referral'    => '<circle cx="9" cy="7" r="3"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0-3-3.87"/>',
            'link'       => '<path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/>',
            'copy'       => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
            'share'      => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/>',
            'check'      => '<path d="M20 6 9 17l-5-5"/>',
            'user'       => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'clock'      => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'user-plus'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
            'check-square'=>'<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
            'gift'       => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M12 8S10 3 7 4s0 4 5 4M12 8s2-5 5-4-0 4-5 4"/>',
            'diamond'    => '<path d="M6 3h12l4 6-10 12L2 9z"/>',
            'medal'      => '<circle cx="12" cy="15" r="6"/><path d="M9 9 7 2M15 9l2-7"/>',
            'star'       => '<path d="M12 2l3 6 6 .9-4.5 4.3L17.5 21 12 17.5 6.5 21l1-7.8L3 9.9 9 9z"/>',
        ];
        $p = $paths[$name] ?? '<circle cx="12" cy="12" r="9"/>';
        return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$p.'</svg>';
    }
@endphp

<div style="max-width:1100px;margin:0 auto;padding:0">

    {{-- Header --}}
    <div style="display:flex;align-items:flex-start;gap:1rem;margin-bottom:1.5rem">
        <div style="width:52px;height:52px;border-radius:14px;display:grid;place-items:center;background:rgba(34,197,94,.15);color:#22c55e;flex:0 0 auto">
            {!! bkbIcon('referral', 26) !!}
        </div>
        <div>
            <h1 style="font-size:1.7rem;margin:0 0 .25rem;font-weight:700">Referral Program</h1>
            <p style="margin:0;color:var(--muted);font-size:.95rem">Invite your friends. Grow together. Join the pilot.</p>
        </div>
    </div>

    {{-- Invite & Share card --}}
    <div style="display:grid;grid-template-columns:1.4fr .9fr;gap:1.5rem;background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:1.75rem;margin-bottom:1.5rem" class="referral-invite">
        <div>
            <h2 style="font-size:1.05rem;margin:0 0 1.1rem;display:flex;align-items:center;gap:.5rem">
                {!! bkbIcon('link', 18) !!} Your invite &amp; share
            </h2>

            <label style="display:block;font-size:.78rem;color:var(--muted);margin-bottom:.35rem">Your referral code</label>
            <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.1rem">
                <code style="font-size:1.15rem;letter-spacing:.08em;color:#22c55e;font-weight:600;padding:.5rem .8rem;border-radius:10px;background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.25)">{{ $code->code }}</code>
                <button type="button" onclick="navigator.clipboard.writeText('{{ $code->code }}')" style="border:1px solid rgba(255,255,255,.12);background:transparent;color:var(--muted);border-radius:10px;padding:.55rem .7rem;cursor:pointer" title="Copy code">
                    {!! bkbIcon('copy', 16) !!}
                </button>
            </div>

            <label style="display:block;font-size:.78rem;color:var(--muted);margin-bottom:.35rem">Your referral link</label>
            <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.25rem">
                <code style="font-size:.9rem;color:#e5e7eb;padding:.5rem .7rem;border-radius:10px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:320px">{{ $referralLink }}</code>
                <button type="button" onclick="navigator.clipboard.writeText('{{ $referralLink }}')" style="border:1px solid rgba(255,255,255,.12);background:transparent;color:var(--muted);border-radius:10px;padding:.55rem .7rem;cursor:pointer" title="Copy link">
                    {!! bkbIcon('copy', 16) !!}
                </button>
            </div>

            <div style="display:flex;gap:.6rem;margin-bottom:1.5rem;flex-wrap:wrap">
                <button type="button" onclick="navigator.clipboard.writeText('{{ $referralLink }}')" style="background:#22c55e;color:#052e16;font-weight:600;border:none;border-radius:999px;padding:.6rem 1.2rem;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem">
                    {!! bkbIcon('link', 16) !!} Copy link
                </button>
                <button type="button" onclick="if(navigator.share){navigator.share({title:'BiKuBe',url:'{{ $referralLink }}'})}else{navigator.clipboard.writeText('{{ $referralLink }}')}" style="background:rgba(255,255,255,.07);color:#e5e7eb;border:1px solid rgba(255,255,255,.12);border-radius:999px;padding:.6rem 1.2rem;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem">
                    {!! bkbIcon('share', 16) !!} Share
                </button>
            </div>

            <label style="display:block;font-size:.78rem;color:var(--muted);margin-bottom:.6rem">Share on social media</label>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($referralLink) }}" target="_blank" rel="noopener" style="width:38px;height:38px;border-radius:10px;display:grid;place-items:center;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#e5e7eb;text-decoration:none">f</a>
                <a href="https://twitter.com/intent/tweet?url={{ urlencode($referralLink) }}&text=Join%20BiKuBe" target="_blank" rel="noopener" style="width:38px;height:38px;border-radius:10px;display:grid;place-items:center;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#e5e7eb;text-decoration:none">X</a>
                <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($referralLink) }}" target="_blank" rel="noopener" style="width:38px;height:38px;border-radius:10px;display:grid;place-items:center;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#e5e7eb;text-decoration:none">in</a>
                <a href="mailto:?subject=Join%20BiKuBe&body={{ urlencode($referralLink) }}" style="width:38px;height:38px;border-radius:10px;display:grid;place-items:center;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#e5e7eb;text-decoration:none">@</a>
                <a href="https://wa.me/?text={{ urlencode('Join BiKuBe '.$referralLink) }}" target="_blank" rel="noopener" style="width:38px;height:38px;border-radius:10px;display:grid;place-items:center;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#e5e7eb;text-decoration:none">WA</a>
            </div>
        </div>

        {{-- QR --}}
        <div style="text-align:center;display:flex;flex-direction:column;align-items:center;justify-content:center;border-left:1px solid rgba(255,255,255,.07);padding-left:1.5rem">
            <h3 style="font-size:.95rem;margin:0 0 .9rem">Scan to share</h3>
            <div style="background:#fff;border-radius:14px;padding:12px;width:fit-content">
                {!! $qrSvg !!}
            </div>
            <p style="font-size:.75rem;color:var(--muted);margin:.8rem 0 0">Scan or share your link anywhere.</p>
        </div>
    </div>

    {{-- Stats row --}}
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem" class="referral-stats">
        @php $stats=[['label'=>'Total referrals','value'=>$total,'sub'=>'All time','color'=>'#22c55e','icon'=>'referral'],['label'=>'Registered','value'=>$registered,'sub'=>'referrals','color'=>'#22c55e','icon'=>'check'],['label'=>'Qualified','value'=>$qualified,'sub'=>'referrals','color'=>'#3b82f6','icon'=>'user'],['label'=>'In review','value'=>$inReview,'sub'=>'referrals','color'=>'#f5bd54','icon'=>'clock']]; @endphp
        @foreach($stats as $s)
            <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:1.2rem">
                <div style="width:38px;height:38px;border-radius:10px;display:grid;place-items:center;margin-bottom:.8rem;background:color-mix(in srgb,{{ $s['color'] }} 15%,transparent);color:{{ $s['color'] }}">
                    {!! bkbIcon($s['icon'], 20) !!}
                </div>
                <div style="font-size:1.8rem;font-weight:700;line-height:1">{{ $s['value'] }}</div>
                <div style="font-size:.85rem;color:#e5e7eb;margin-top:.35rem">{{ $s['label'] }}</div>
                <div style="font-size:.72rem;color:var(--muted)">{{ $s['sub'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- How it works --}}
    <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:1.75rem;margin-bottom:1.5rem">
        <h2 style="font-size:1.05rem;margin:0 0 1.3rem;display:flex;align-items:center;gap:.5rem">
            {!! bkbIcon('diamond', 18) !!} How it works
        </h2>
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem">
            @php $steps=[['n'=>1,'t'=>'Share your link','d'=>'Share your unique link or code with friends and business partners.','c'=>'#22c55e','i'=>'link'],['n'=>2,'t'=>'They register','d'=>'They sign up on BiKuBe Cloud using your link or code.','c'=>'#22c55e','i'=>'user-plus'],['n'=>3,'t'=>'They get qualified','d'=>'Once they complete their first eligible order, they become qualified.','c'=>'#3b82f6','i'=>'check-square'],['n'=>4,'t'=>'You may qualify','d'=>'Qualification is reviewed before benefits are applied. Everyone wins!','c'=>'#a855f7','i'=>'gift']]; @endphp
            @foreach($steps as $st)
                <div>
                    <div style="width:40px;height:40px;border-radius:50%;display:grid;place-items:center;margin-bottom:.8rem;background:color-mix(in srgb,{{ $st['c'] }} 18%,transparent);color:{{ $st['c'] }}">
                        {!! bkbIcon($st['i'], 20) !!}
                    </div>
                    <div style="font-weight:600;margin-bottom:.35rem">{{ $st['n'] }}. {{ $st['t'] }}</div>
                    <div style="font-size:.82rem;color:var(--muted);line-height:1.45">{{ $st['d'] }}</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Rewards & qualification / Your status --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem">
        <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:1.75rem">
            <h2 style="font-size:1.05rem;margin:0 0 1.1rem;display:flex;align-items:center;gap:.5rem">
                {!! bkbIcon('medal', 18) !!} Rewards &amp; qualification
            </h2>
            <p style="font-size:.88rem;color:var(--muted);margin:0 0 .9rem">What counts as a qualified referral?</p>
            <div style="display:flex;gap:.5rem;align-items:flex-start;margin-bottom:1.2rem;font-size:.9rem">
                {!! bkbIcon('check', 18) !!}
                <span>Referral places and pays for their first eligible order on BiKuBe.</span>
            </div>
            <p style="font-size:.88rem;color:var(--muted);margin:0 0 .6rem">What do you earn?</p>
            <div style="background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.22);border-radius:12px;padding:1rem;font-size:.9rem">
                Reward program is in <strong>pilot</strong>. No cash rewards are issued yet — qualification and status are tracked transparently.
            </div>
        </div>

        <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:1.75rem">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
                <h2 style="font-size:1.05rem;margin:0;display:flex;align-items:center;gap:.5rem">
                    {!! bkbIcon('star', 18) !!} Your status
                </h2>
                <span style="font-size:.75rem;padding:.3rem .7rem;border-radius:999px;background:rgba(255,255,255,.08);color:#e5e7eb;border:1px solid rgba(255,255,255,.12)">Pilot</span>
            </div>
            <p style="font-size:.85rem;color:var(--muted);margin:0 0 1.2rem">Keep sharing to unlock higher tiers and better rewards.</p>
            <div style="font-size:.82rem;color:#e5e7eb;margin-bottom:.4rem;display:flex;justify-content:space-between">
                <span>Qualified referrals</span><span>{{ $qualified }} so far</span>
            </div>
            <div style="height:8px;border-radius:999px;background:rgba(255,255,255,.08);overflow:hidden">
                <div style="height:100%;width:{{ min(100, $qualified*4) }}%;background:#22c55e;border-radius:999px"></div>
            </div>
            <p style="font-size:.72rem;color:var(--muted);margin:.5rem 0 0">Progress is shown from real referral data.</p>
        </div>
    </div>

    {{-- Referred users --}}
    <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:1.75rem;margin-bottom:1.5rem">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.2rem">
            <h2 style="font-size:1.05rem;margin:0;display:flex;align-items:center;gap:.5rem">
                {!! bkbIcon('user', 18) !!} Referred users
            </h2>
            @if($total>5)<a href="#" style="color:#22c55e;font-size:.85rem;text-decoration:none">View all referrals →</a>@endif
        </div>

        @if($total===0)
            <div style="text-align:center;padding:2rem 1rem;color:var(--muted)">
                {!! bkbIcon('referral', 34) !!}
                <p style="margin:.6rem 0 0">No referrals yet. Share your link to get started.</p>
            </div>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;font-size:.85rem">
                    <thead>
                        <tr style="text-align:left;color:var(--muted);font-size:.75rem;text-transform:uppercase;letter-spacing:.04em">
                            <th style="padding:.6rem .5rem;font-weight:500">User</th>
                            <th style="padding:.6rem .5rem;font-weight:500">Registered</th>
                            <th style="padding:.6rem .5rem;font-weight:500">First order</th>
                            <th style="padding:.6rem .5rem;font-weight:500">Status</th>
                            <th style="padding:.6rem .5rem;font-weight:500">Progress</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($referrals as $r)
                            @php
                                $email = $r->referredUser?->email ?? 'unknown';
                                $initials = strtoupper(substr($email,0,2));
                                if ($r->status === 'qualified') { $statusColor = '#22c55e'; $progress = 'Completed'; }
                                elseif ($r->status === 'in_review') { $statusColor = '#f5bd54'; $progress = 'Order placed'; }
                                elseif ($r->status === 'registered') { $statusColor = '#3b82f6'; $progress = 'Browsing'; }
                                else { $statusColor = '#9ca3af'; $progress = '-'; }
                            @endphp
                            <tr style="border-top:1px solid rgba(255,255,255,.06)">
                                <td style="padding:.7rem .5rem">
                                    <div style="display:flex;align-items:center;gap:.6rem">
                                        <span style="width:32px;height:32px;border-radius:50%;display:grid;place-items:center;background:rgba(34,197,94,.18);color:#22c55e;font-size:.75rem;font-weight:600">{{ $initials }}</span>
                                        <span style="color:#e5e7eb">{{ $email }}</span>
                                    </div>
                                </td>
                                <td style="padding:.7rem .5rem;color:#e5e7eb">{{ $r->created_at?->format('M d, Y') ?? '—' }}</td>
                                <td style="padding:.7rem .5rem;color:#e5e7eb">{{ $r->qualified_at?->format('M d, Y') ?? '—' }}</td>
                                <td style="padding:.7rem .5rem">
                                    <span style="font-size:.75rem;padding:.25rem .6rem;border-radius:999px;background:color-mix(in srgb,{{ $statusColor }} 18%,transparent);color:{{ $statusColor }};text-transform:capitalize">{{ $r->status }}</span>
                                </td>
                                <td style="padding:.7rem .5rem;color:{{ $statusColor }}">{{ $progress }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($total>5)<p style="font-size:.75rem;color:var(--muted);margin:.8rem 0 0">Showing 1 to {{ min(5,$total) }} of {{ $total }} results</p>@endif
        @endif
    </div>

    {{-- FAQ --}}
    <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:1.75rem;margin-bottom:1.5rem">
        <h2 style="font-size:1.05rem;margin:0 0 1.1rem">Have questions?</h2>
        <details style="border-top:1px solid rgba(255,255,255,.06);padding:.9rem 0"><summary style="cursor:pointer;font-size:.9rem;color:#e5e7eb">When will I receive my reward?</summary>
            <p style="font-size:.85rem;color:var(--muted);margin:.6rem 0 0">The reward program is in pilot. No cash rewards are issued yet. Qualification is tracked transparently and you will be notified when the program launches.</p>
        </details>
        <details style="border-top:1px solid rgba(255,255,255,.06);padding:.9rem 0"><summary style="cursor:pointer;font-size:.9rem;color:#e5e7eb">What orders are eligible?</summary>
            <p style="font-size:.85rem;color:var(--muted);margin:.6rem 0 0">A referral becomes qualified after their first eligible paid order on BiKuBe Cloud.</p>
        </details>
        <details style="border-top:1px solid rgba(255,255,255,.06);padding:.9rem 0"><summary style="cursor:pointer;font-size:.9rem;color:#e5e7eb">Can I refer a company?</summary>
            <p style="font-size:.85rem;color:var(--muted);margin:.6rem 0 0">Yes — share your link with business partners. Company accounts are tracked the same way.</p>
        </details>
    </div>

    <p style="text-align:center;font-size:.78rem;color:var(--muted);margin:0 0 2rem">{{ $disclaimer }}</p>
</div>
@endsection

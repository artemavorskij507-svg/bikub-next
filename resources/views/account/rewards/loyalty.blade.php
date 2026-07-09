@extends('layouts.account-shell')
@section('title', 'Loyalty Points')
@section('content')
@php
    function bkbLIcon($name, $size = 20) {
        $paths = [
            'star'    => '<path d="M12 2l3 6 6 .9-4.5 4.3L17.5 21 12 17.5 6.5 21l1-7.8L3 9.9 9 9z"/>',
            'gift'    => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M12 8S10 3 7 4s0 4 5 4M12 8s2-5 5-4-0 4-5 4"/>',
            'clock'   => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'arrow-up'=> '<path d="M12 19V5M5 12l7-7 7 7"/>',
            'arrow-down'=>'<path d="M12 5v14M19 12l-7 7-7-7"/>',
            'check'   => '<path d="M20 6 9 17l-5-5"/>',
            'x'       => '<path d="M18 6 6 18M6 6l12 12"/>',
            'history' => '<path d="M3 3v5h5"/><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"/><path d="M12 7v5l4 2"/>',
            'shield'  => '<path d="M12 2l8 3v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V5z"/>',
        ];
        $p = $paths[$name] ?? '<circle cx="12" cy="12" r="9"/>';
        return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$p.'</svg>';
    }

    $isEnabled = $enabled ?? false;
@endphp

<div style="max-width:1100px;margin:0 auto;padding:0">

    {{-- Header --}}
    <div style="display:flex;align-items:flex-start;gap:1rem;margin-bottom:1.5rem">
        <div style="width:52px;height:52px;border-radius:14px;display:grid;place-items:center;background:rgba(34,197,94,.15);color:#22c55e;flex:0 0 auto">
            {!! bkbLIcon('star', 26) !!}
        </div>
        <div>
            <h1 style="font-size:1.7rem;margin:0 0 .25rem;font-weight:700">Loyalty Points</h1>
            <p style="margin:0;color:var(--muted);font-size:.95rem">Pilot benefit units. Not a payment.</p>
        </div>
    </div>

    @if(! $isEnabled)
        {{-- Preview / disabled state (flag off) --}}
        <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:2rem;margin-bottom:1.5rem;text-align:center">
            <div style="width:56px;height:56px;border-radius:16px;display:grid;place-items:center;background:rgba(34,197,94,.12);color:#22c55e;margin:0 auto 1rem">
                {!! bkbLIcon('clock', 28) !!}
            </div>
            <h2 style="font-size:1.15rem;margin:0 0 .5rem">Loyalty program is preparing</h2>
            <p style="margin:0 auto;max-width:520px;color:var(--muted);font-size:.92rem">
                The loyalty points preview is not active yet. When the pilot opens, your benefit points
                and history will appear here. No points are shown until the program is enabled.
            </p>
        </div>
    @else
        {{-- Hero / summary --}}
        <div style="display:grid;grid-template-columns:1.3fr .7fr;gap:1.5rem;background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:1.75rem;margin-bottom:1.5rem">
            <div>
                <span style="font-size:.8rem;color:var(--muted)">Available points</span>
                <div style="font-size:2.6rem;font-weight:800;line-height:1.1;margin:.25rem 0;color:#22c55e">{{ number_format($balance) }}</div>
                <p style="margin:.4rem 0 0;color:var(--muted);font-size:.9rem">Pilot benefit units. Not a payment.</p>
            </div>
            <div style="display:flex;flex-direction:column;justify-content:center;gap:.6rem">
                <div style="display:flex;align-items:center;gap:.6rem;font-size:.92rem">
                    {!! bkbLIcon('clock', 18) !!}
                    <span>Pending: <strong>{{ number_format($pending) }}</strong></span>
                </div>
                <div style="display:flex;align-items:center;gap:.6rem;font-size:.92rem">
                    {!! bkbLIcon('arrow-up', 18) !!}
                    <span>Lifetime earned: <strong>{{ number_format($lifetime['earned']) }}</strong></span>
                </div>
            </div>
        </div>

        {{-- Status cards --}}
        <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:1rem;margin-bottom:1.5rem">
            @foreach([['Available',$balance,'arrow-up'],['Pending',$pending,'clock'],['Earned',$lifetime['earned'],'arrow-up'],['Used',$lifetime['spent'],'arrow-down'],['Expired',$lifetime['expired'],'x']] as $card)
                <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:14px;padding:1rem">
                    <div style="color:var(--muted);font-size:.75rem;display:flex;align-items:center;gap:.35rem;margin-bottom:.4rem">{!! bkbLIcon($card[2], 14) !!} {{ $card[0] }}</div>
                    <div style="font-size:1.4rem;font-weight:700">{{ number_format($card[1]) }}</div>
                </div>
            @endforeach
        </div>

        {{-- Bonuses list --}}
        <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:1.5rem;margin-bottom:1.5rem">
            <h2 style="font-size:1.05rem;margin:0 0 1rem;display:flex;align-items:center;gap:.5rem">{!! bkbLIcon('gift', 18) !!} Bonuses</h2>
            @if($bonuses->isEmpty())
                <p style="margin:0;color:var(--muted);font-size:.9rem">No bonuses yet.</p>
            @else
                <div style="display:flex;flex-direction:column;gap:.6rem">
                    @foreach($bonuses as $b)
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.75rem .9rem;border:1px solid rgba(255,255,255,.06);border-radius:12px">
                            <div>
                                <div style="font-weight:600;font-size:.95rem">{{ $b->points_value }} points</div>
                                <div style="color:var(--muted);font-size:.82rem">{{ $b->reason ?? 'Manual bonus' }}</div>
                            </div>
                            <div style="text-align:right">
                                @php $st = $b->status; @endphp
                                <span style="font-size:.78rem;padding:.25rem .6rem;border-radius:999px;background:{{ $st==='applied' ? 'rgba(34,197,94,.15)' : ($st==='revoked' ? 'rgba(239,68,68,.15)' : 'rgba(255,255,255,.08)') }};color:{{ $st==='applied' ? '#22c55e' : ($st==='revoked' ? '#ef4444' : 'var(--muted)') }}">
                                    {{ ucfirst($st) }}
                                </span>
                                @if($b->applied_at)
                                    <div style="color:var(--muted);font-size:.75rem;margin-top:.2rem">{{ $b->applied_at->format('d.m.Y') }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Ledger history --}}
        <div style="background:var(--card,#161b27);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:1.5rem;margin-bottom:1.5rem">
            <h2 style="font-size:1.05rem;margin:0 0 1rem;display:flex;align-items:center;gap:.5rem">{!! bkbLIcon('history', 18) !!} Points history</h2>
            @if($ledger->isEmpty())
                <p style="margin:0;color:var(--muted);font-size:.9rem">No loyalty activity yet.</p>
            @else
                <div style="display:flex;flex-direction:column;gap:.5rem">
                    @foreach($ledger as $row)
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.65rem .9rem;border:1px solid rgba(255,255,255,.06);border-radius:12px">
                            <div>
                                <div style="font-weight:600;font-size:.92rem;text-transform:capitalize">{{ $row->entry_type }}</div>
                                <div style="color:var(--muted);font-size:.8rem">{{ $row->reason ?? $row->source_type ?? '' }}</div>
                            </div>
                            <div style="text-align:right">
                                <div style="font-weight:700;color:{{ $row->points_delta >= 0 ? '#22c55e' : '#ef4444' }}">
                                    {{ $row->points_delta >= 0 ? '+' : '' }}{{ $row->points_delta }}
                                </div>
                                <div style="color:var(--muted);font-size:.75rem">bal {{ number_format($row->balance_after) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Disclaimer --}}
    <div style="display:flex;gap:.6rem;align-items:flex-start;background:rgba(34,197,94,.07);border:1px solid rgba(34,197,94,.2);border-radius:14px;padding:1rem 1.1rem;margin-bottom:1.5rem">
        {!! bkbLIcon('shield', 18) !!}
        <p style="margin:0;font-size:.85rem;color:var(--muted);line-height:1.5">
            {{ $disclaimer ?? 'Loyalty points are pilot benefits, not a payment and not transferable. They may be changed or revoked during the pilot according to the terms.' }}
        </p>
    </div>

</div>
@endsection

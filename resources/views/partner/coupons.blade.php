@extends('layouts.public-shell')
@section('title', 'Partner coupons')
@section('content')
@php
    $bg = '#0b1c2e';
    $card = '#0a1b2c';
    $line = '#1c3a52';
    $text = '#e8f1fb';
    $muted = '#8fa7c0';
    $accent = '#9cff3f';
    $red = '#ef4444';
@endphp

<div style="max-width:560px;margin:0 auto;padding:1rem;color:{{ $text }};font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif">
    <div style="background:{{ $card }};border:1px solid {{ $line }};border-radius:18px;padding:1.5rem 1.25rem">
        <h1 style="font-size:1.5rem;margin:0 0 .35rem">Partner coupon entry</h1>
        <p style="color:{{ $muted }};font-size:.9rem;margin:0 0 1.25rem">Enter a customer coupon code to open the redemption screen.</p>

        @if($notLinked ?? false)
            <div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.3);border-radius:12px;padding:.9rem 1rem;margin-bottom:1rem;font-size:.88rem;color:#fca5a5">
                This account does not have access to a store yet. Choose how you want to continue.
            </div>
            <div style="display:grid;gap:.65rem">
                <a href="{{ route('account.support.create', ['topic' => 'store_partner_access']) }}" class="btn-primary" style="display:block;text-align:center;text-decoration:none;padding:.85rem 1rem;border-radius:12px">Request operator access</a>
                <a href="mailto:support@bikube.no?subject=BiKuBe%20store%20partner%20application" style="display:block;text-align:center;text-decoration:none;padding:.85rem 1rem;border-radius:12px;border:1px solid {{ $line }};color:{{ $text }}">Become a store partner</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" style="width:100%;padding:.85rem 1rem;border-radius:12px;border:1px solid {{ $line }};background:{{ $bg }};color:{{ $text }};cursor:pointer">Sign in with an operator account</button>
                </form>
            </div>
        @else
            @if($errors->any())
                <div style="background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);border-radius:12px;padding:.75rem 1rem;margin-bottom:1rem;color:#fca5a5;font-size:.9rem">
                    {{ $errors->first('code') }}
                </div>
            @endif

            <form method="POST" action="{{ route('partner.coupons.lookup') }}">
                @csrf
                <label for="code" style="display:block;font-size:.85rem;color:{{ $muted }};margin-bottom:.4rem">Coupon code</label>
                <input id="code" name="code" type="text" autocomplete="off" inputmode="text"
                    style="width:100%;box-sizing:border-box;padding:1rem;font-size:1.05rem;border-radius:12px;background:{{ $bg }};border:1px solid {{ $line }};color:{{ $text }}"
                    placeholder="BKC-XXXXXX" value="{{ old('code', '') }}">
                <button type="submit" class="btn-primary" style="width:100%;padding:1rem;font-size:1.05rem;font-weight:600;border-radius:14px;margin-top:1rem;cursor:pointer">Open coupon</button>
            </form>
        @endif

        @if(!($notLinked ?? false) && isset($linkedPartners) && $linkedPartners->isNotEmpty())
            <p style="font-size:.8rem;color:{{ $muted }};margin:1.25rem 0 0">Linked stores: {{ $linkedPartners->pluck('name')->join(', ') }}</p>
        @endif
    </div>
</div>
@endsection

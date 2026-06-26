@extends('public.layouts.app')
@php $seo = ['title' => 'Order status ' . $order->order_number]; @endphp
@section('content')
<main style="max-width:760px;margin:0 auto;padding:2rem 1rem 4rem">
    <header style="margin-bottom:1rem;color:#f8fafc">
        <p style="color:#84cc16;font-weight:900;text-transform:uppercase;letter-spacing:.08em;font-size:.75rem;margin:0 0 .4rem">BiKuBe order status</p>
        <h1 style="margin:0 0 .35rem;font-size:clamp(1.8rem,5vw,3rem)">{{ $order->order_number }}</h1>
        <p style="margin:0;color:#94a3b8">Safe public tracker. No worker private data or live GPS is exposed.</p>
    </header>
    @include('public.orders.partials.tracker', ['order' => $order, 'publicSafe' => true])
    <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1rem">
        <a href="/account/support/create" style="border:1px solid rgba(132,204,22,.35);border-radius:10px;padding:.7rem 1rem;color:#bef264;text-decoration:none;font-weight:900">Contact support</a>
        <a href="/" style="border:1px solid rgba(148,163,184,.22);border-radius:10px;padding:.7rem 1rem;color:#e2e8f0;text-decoration:none">Home</a>
    </div>
</main>
@endsection

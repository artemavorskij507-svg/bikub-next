@extends('layouts.account-shell')
@section('title', $document->document_number)
@push('styles')
<style>
@media print {
  .bkb-header,.bkb-footer,.bkb-mobile-nav,.bkb-breadcrumbs,.no-print{display:none!important}
  .bkb-main{padding-top:0!important}
  body{background:white!important;color:black!important}
  .invoice-doc{border:none!important;background:white!important;box-shadow:none!important;max-width:none!important}
  .invoice-doc *{color:black!important}
  .invoice-header-logo{background:#25dc91!important;-webkit-print-color-adjust:exact;color-adjust:exact}
}
</style>
@endpush
@section('content')

{{-- Actions bar --}}
<div class="no-print" style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;margin-bottom:1.5rem">
  <nav class="bkb-breadcrumbs" style="margin:0;flex:1">
    <a href="{{ route('account.dashboard') }}">Account</a><span>/</span>
    <a href="{{ route('account.billing.index') }}">Billing</a><span>/</span>
    <span>{{ $document->document_number }}</span>
  </nav>
  @if($document->order)
    <a href="{{ route('account.orders.show', $document->order) }}" class="btn-secondary btn-sm">View order</a>
    <a href="{{ route('account.support.create', ['order_id'=>$document->order_id]) }}" class="btn-secondary btn-sm">Contact support</a>
  @endif
  <button onclick="window.print()" class="btn-primary btn-sm">🖨 Print / Save PDF</button>
</div>

{{-- Invoice Document --}}
<article class="bkb-card invoice-doc" style="max-width:56rem;margin:0 auto">

  {{-- Invoice Header --}}
  <header style="display:flex;justify-content:space-between;align-items:flex-start;gap:1.5rem;margin-bottom:2rem;flex-wrap:wrap">
    <div style="display:flex;align-items:center;gap:.75rem">
      <div class="invoice-header-logo" style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#25dc91,#1db87a);display:grid;place-items:center;font-size:1.3rem;font-weight:900;color:#03130d">B</div>
      <div>
        <div style="font-size:1.2rem;font-weight:900">BiKuBe</div>
        <div style="font-size:.78rem;color:var(--muted)">Narvik, Norway</div>
      </div>
    </div>
    <div style="text-align:right">
      <div style="font-size:.7rem;font-weight:900;text-transform:uppercase;letter-spacing:.08em;color:var(--muted)">Invoice</div>
      <div style="font-size:1.6rem;font-weight:900;margin:.2rem 0">{{ $document->document_number }}</div>
      @php
        $invChip = match($document->status) { 'paid'=>'chip-blue','issued'=>'chip-amber',default=>'chip-muted' };
      @endphp
      <span class="chip {{ $invChip }}">{{ str($document->status)->title() }}</span>
    </div>
  </header>

  <hr class="bkb-divider">

  {{-- Invoice Meta --}}
  <div class="bkb-grid bkb-grid-2" style="margin-bottom:1.5rem;gap:2rem">
    <div>
      <div style="font-size:.7rem;font-weight:900;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);margin-bottom:.5rem">Billed to</div>
      <div style="font-weight:700">{{ $document->customer_name ?? auth()->user()?->name ?? '—' }}</div>
      @if($document->customer_email ?? auth()->user()?->email)
        <div style="color:var(--muted);font-size:.88rem">{{ $document->customer_email ?? auth()->user()?->email }}</div>
      @endif
    </div>
    <div style="text-align:right">
      <div class="bkb-kv" style="justify-content:flex-end;gap:1.5rem">
        <span class="bkb-kv-key">Issue date</span>
        <span>{{ $document->issued_at?->format('d M Y') ?? '—' }}</span>
      </div>
      <div class="bkb-kv" style="justify-content:flex-end;gap:1.5rem">
        <span class="bkb-kv-key">Due date</span>
        <span>{{ $document->due_at?->format('d M Y') ?? $document->issued_at?->format('d M Y') ?? '—' }}</span>
      </div>
      @if($document->order)
        <div class="bkb-kv" style="justify-content:flex-end;gap:1.5rem">
          <span class="bkb-kv-key">Order</span>
          <span>{{ $document->order->order_number }}</span>
        </div>
      @endif
    </div>
  </div>

  {{-- Line Items --}}
  <div style="margin-bottom:1.5rem;overflow-x:auto">
    <table class="bkb-table">
      <thead>
        <tr>
          <th>Description</th>
          <th style="text-align:right;width:100px">Qty</th>
          <th style="text-align:right;width:140px">Unit price</th>
          <th style="text-align:right;width:140px">Total</th>
        </tr>
      </thead>
      <tbody>
        @forelse($document->lineItems ?? [] as $item)
          <tr>
            <td>{{ $item->description ?? $item->name ?? '—' }}</td>
            <td style="text-align:right">{{ $item->quantity ?? 1 }}</td>
            <td style="text-align:right">{{ number_format((float)($item->unit_price ?? $item->amount ?? 0), 2) }} {{ $document->currency }}</td>
            <td style="text-align:right;font-weight:700">{{ number_format((float)($item->total ?? $item->amount ?? 0), 2) }} {{ $document->currency }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="4">
              {{ $document->description ?? ($document->order?->scenario?->title ?? 'BiKuBe service') }}
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Total --}}
  <div style="display:flex;justify-content:flex-end">
    <div style="min-width:240px">
      @if($document->subtotal_amount ?? null)
        <div class="bkb-kv"><span class="bkb-kv-key">Subtotal</span><span>{{ number_format((float)$document->subtotal_amount, 2) }} {{ $document->currency }}</span></div>
      @endif
      @if($document->tax_amount ?? null)
        <div class="bkb-kv"><span class="bkb-kv-key">MVA</span><span>{{ number_format((float)$document->tax_amount, 2) }} {{ $document->currency }}</span></div>
      @endif
      <div style="display:flex;justify-content:space-between;padding:1rem 0 0;border-top:2px solid var(--line)">
        <strong style="font-size:1rem">Total</strong>
        <strong style="font-size:1.3rem">{{ number_format((float)$document->total_amount, 2) }} {{ $document->currency }}</strong>
      </div>
    </div>
  </div>

  <hr class="bkb-divider">

  {{-- Footer note --}}
  <p style="margin:0;font-size:.78rem;color:var(--muted);text-align:center">
    BiKuBe · Narvik, Norway · This document was generated automatically.
    For questions contact <a href="{{ route('account.support.create') }}" style="color:var(--green)">support</a>.
  </p>

</article>

@endsection

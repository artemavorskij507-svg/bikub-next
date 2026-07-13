@extends('layouts.account-shell')
@section('title', __('account_dashboard_ui.page_title'))
@section('content')
@php
    $firstName = str(auth()->user()?->name ?? __('account_dashboard_ui.customer'))->before(' ');
    $activeOrder = $activeOrder ?? $orders->first(fn ($order) => ! in_array($order->status->value, ['completed', 'cancelled'], true));
    $submittedProof = $orders->flatMap->completionProofs->first(fn ($proof) => $proof->status === 'submitted');
    $proofOrder = $submittedProof ? $orders->first(fn ($order) => $order->completionProofs->contains('id', $submittedProof->id)) : null;
    $openTicket = $tickets->first(fn ($ticket) => ! in_array($ticket->status, ['resolved', 'closed'], true));
    $latestDocument = $documents->first();
    $attention = $submittedProof ? 'proof' : ($activeOrder ? 'order' : ($openTicket ? 'support' : ($latestDocument ? 'document' : 'new_order')));
    $status = $activeOrder?->status->value;
    $orderStep = match ($status) {
        'submitted' => 0,
        'accepted' => 1,
        'in_progress' => 2,
        'completed' => 3,
        default => 0,
    };
    $isGroceryOrder = $activeOrder && str_contains((string) $activeOrder->service_scenario_key, 'grocer');
    $orderStages = [
        __('account_dashboard_ui.stage_submitted'),
        __('account_dashboard_ui.stage_accepted'),
        __('account_dashboard_ui.stage_in_progress'),
        __('account_dashboard_ui.stage_completed'),
    ];
@endphp

<div class="fade-up" style="display:grid;gap:1rem">
    <header class="bkb-card" style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
        <div>
            <div class="bkb-section-title">{{ __('account_dashboard_ui.command_center') }}</div>
            <h1 style="margin:.35rem 0;font-size:clamp(1.5rem,4vw,2.25rem)">{{ __('account_dashboard_ui.greeting', ['name' => $firstName]) }}</h1>
            <p style="margin:0;color:var(--muted)">{{ __('account_dashboard_ui.intro') }}</p>
        </div>
        <a href="/" class="btn-primary">{{ __('account_dashboard_ui.new_order') }}</a>
    </header>

    @if($attention === 'order')
    <section class="bkb-order-hero" aria-labelledby="attention-title">
        <img class="bkb-order-hero__bg" src="{{ asset('images/account/order-hero-bg.webp') }}" alt="" aria-hidden="true">
        <img class="bkb-order-hero__ring" src="{{ asset('images/account/order-hero-ring.webp') }}" alt="" aria-hidden="true">
        @if($isGroceryOrder)
            <img class="bkb-order-hero__art" src="{{ asset('images/account/order-hero-groceries.webp') }}" alt="" aria-hidden="true">
        @endif
        <div class="bkb-order-hero__content">
            <div class="bkb-order-hero__eyebrow">{{ __('account_dashboard_ui.current_order') }}</div>
            <h2 id="attention-title">{{ __('account_dashboard_ui.active_title') }}</h2>
            <p class="bkb-order-hero__service">{{ $activeOrder->scenario?->title ?? __('account_dashboard_ui.order') }}</p>
            <div class="bkb-order-hero__meta">
                <span>{{ $activeOrder->order_number }}</span>
                <span class="bkb-order-hero__status">{{ __('account_dashboard_ui.statuses.'.$status) }}</span>
            </div>
            <a class="bkb-order-hero__link" href="{{ route('account.orders.show', $activeOrder) }}">{{ __('account_dashboard_ui.open_order') }} <span aria-hidden="true">→</span></a>
        </div>
        <ol class="bkb-order-progress" aria-label="{{ __('account_dashboard_ui.order_progress') }}">
            @foreach($orderStages as $index => $stage)
                <li class="{{ $index < $orderStep ? 'done' : ($index === $orderStep ? 'current' : '') }}" @if($index === $orderStep) aria-current="step" @endif>
                    <span class="bkb-order-progress__dot">@if($index < $orderStep)✓@else{{ $index + 1 }}@endif</span>
                    <span class="bkb-order-progress__label">{{ $stage }}</span>
                </li>
            @endforeach
        </ol>
    </section>
    @elseif($attention === 'new_order')
    <section class="bkb-order-hero bkb-order-hero--empty" aria-labelledby="attention-title">
        <img class="bkb-order-hero__bg" src="{{ asset('images/account/order-hero-bg.webp') }}" alt="" aria-hidden="true">
        <img class="bkb-order-hero__ring" src="{{ asset('images/account/order-hero-ring.webp') }}" alt="" aria-hidden="true">
        <img class="bkb-order-hero__art" src="{{ asset('images/account/order-hero-groceries.webp') }}" alt="" aria-hidden="true">
        <div class="bkb-order-hero__content">
            <div class="bkb-order-hero__eyebrow">{{ __('account_dashboard_ui.attention') }}</div>
            <h2 id="attention-title">{{ __('account_dashboard_ui.ready_title') }}</h2>
            <p class="bkb-order-hero__empty-text">{{ __('account_dashboard_ui.ready_text') }}</p>
            <a class="btn-primary" href="/">{{ __('account_dashboard_ui.create_order') }}</a>
        </div>
    </section>
    @else
    <section class="bkb-card bkb-card-green" aria-labelledby="attention-title">
        <div class="bkb-section-title">{{ __('account_dashboard_ui.attention') }}</div>
        @if($attention === 'proof')
            <h2 id="attention-title">{{ __('account_dashboard_ui.proof_title') }}</h2>
            <p style="color:var(--muted)">{{ __('account_dashboard_ui.proof_text', ['number' => $proofOrder?->order_number]) }}</p>
            <a class="btn-primary" href="{{ route('account.orders.show', $proofOrder) }}">{{ __('account_dashboard_ui.review_proof') }}</a>
        @elseif($attention === 'support')
            <h2 id="attention-title">{{ __('account_dashboard_ui.support_title') }}</h2>
            <p style="color:var(--muted)">{{ __('account_dashboard_ui.support_text', ['number' => $openTicket->ticket_number]) }}</p>
            <a class="btn-primary" href="{{ route('account.support.show', $openTicket) }}">{{ __('account_dashboard_ui.open_ticket') }}</a>
        @elseif($attention === 'document')
            <h2 id="attention-title">{{ __('account_dashboard_ui.document_title') }}</h2>
            <p style="color:var(--muted)">{{ __('account_dashboard_ui.document_text', ['number' => $latestDocument->document_number]) }}</p>
            <a class="btn-primary" href="{{ route('account.billing.index') }}">{{ __('account_dashboard_ui.open_documents') }}</a>
        @else
            <h2 id="attention-title">{{ __('account_dashboard_ui.ready_title') }}</h2>
            <p style="color:var(--muted)">{{ __('account_dashboard_ui.ready_text') }}</p>
            <a class="btn-primary" href="/">{{ __('account_dashboard_ui.create_order') }}</a>
        @endif
    </section>
    @endif

    <div class="bkb-grid bkb-grid-2">
        <section class="bkb-card">
            <div class="bkb-section-header"><h2 class="bkb-section-title">{{ __('account_dashboard_ui.orders') }}</h2><a class="bkb-section-link" href="{{ route('account.orders.index') }}">{{ __('account_dashboard_ui.view_all') }}</a></div>
            @forelse($orders->take(3) as $order)
                <a class="bkb-order-row" href="{{ route('account.orders.show', $order) }}">
                    <div class="bkb-order-info"><strong>{{ $order->order_number }}</strong><div class="bkb-order-desc">{{ $order->scenario?->title ?? __('account_dashboard_ui.order') }}</div></div>
                    <span class="chip">{{ __('account_dashboard_ui.statuses.'.$order->status->value) }}</span>
                </a>
            @empty
                <p style="color:var(--muted)">{{ __('account_dashboard_ui.no_orders') }}</p>
            @endforelse
        </section>
        <section class="bkb-card">
            <div class="bkb-section-header"><h2 class="bkb-section-title">{{ __('account_dashboard_ui.support') }}</h2><a class="bkb-section-link" href="{{ route('account.support.index') }}">{{ __('account_dashboard_ui.view_all') }}</a></div>
            @forelse($tickets->take(3) as $ticket)
                <a class="bkb-order-row" href="{{ route('account.support.show', $ticket) }}"><div><strong>{{ $ticket->ticket_number }}</strong><div class="bkb-order-desc">{{ $ticket->subject }}</div></div><span class="chip">{{ __('account_dashboard_ui.ticket_statuses.'.$ticket->status) }}</span></a>
            @empty
                <p style="color:var(--muted)">{{ __('account_dashboard_ui.no_tickets') }}</p>
            @endforelse
            <a class="btn-secondary btn-sm" href="{{ route('account.support.create') }}">{{ __('account_dashboard_ui.new_ticket') }}</a>
        </section>
    </div>

    <section class="bkb-card">
        <div class="bkb-section-header"><h2 class="bkb-section-title">{{ __('account_dashboard_ui.documents') }}</h2><a class="bkb-section-link" href="{{ route('account.billing.index') }}">{{ __('account_dashboard_ui.view_all') }}</a></div>
        @forelse($documents->take(3) as $document)
            <div class="bkb-pay-row"><strong>{{ $document->document_number }}</strong><span>{{ __('account_dashboard_ui.document_statuses.'.$document->status) }}</span></div>
        @empty
            <p style="color:var(--muted)">{{ __('account_dashboard_ui.no_documents') }}</p>
        @endforelse
    </section>
</div>
@endsection

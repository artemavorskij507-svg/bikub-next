@php
  $t = fn (string $key, array $replace = []) => __("account_order.$key", $replace);

  $commandSteps = [
    ['key' => 'created', 'label' => $t('steps.created'), 'icon' => '✓'],
    ['key' => 'dispatcher', 'label' => $t('steps.dispatcher'), 'icon' => '◎'],
    ['key' => 'courier', 'label' => $t('steps.courier'), 'icon' => '♞'],
    ['key' => 'en_route', 'label' => $t('steps.en_route'), 'icon' => '➤'],
    ['key' => 'proof', 'label' => $t('steps.proof'), 'icon' => '▣'],
    ['key' => 'completed', 'label' => $t('steps.completed'), 'icon' => '⚑'],
  ];

  $commandIndex = match (true) {
    $sv === 'submitted' => 1,
    $sv === 'accepted' => 2,
    $sv === 'in_progress' => 3,
    $completionProof && $completionProof->status === 'submitted' => 4,
    $sv === 'completed' => 5,
    default => 0,
  };

  $nowTitle = match($sv) {
    'submitted' => $t('now.submitted_title'),
    'accepted' => $t('now.accepted_title'),
    'in_progress' => $t('now.in_progress_title'),
    'completed' => $t('now.completed_title'),
    'cancelled' => $t('now.cancelled_title'),
    default => $t('now.default_title'),
  };

  $nowText = match($sv) {
    'submitted' => $t('now.submitted_text'),
    'accepted' => $t('now.accepted_text'),
    'in_progress' => $t('now.in_progress_text'),
    'completed' => $t('now.completed_text'),
    'cancelled' => $t('now.cancelled_text'),
    default => $t('now.default_text'),
  };

  $nextActionCommand = $completionProof?->status === 'submitted'
    ? $t('next.proof_review')
    : ($isActive ? $t('next.active') : $t('next.closed'));

  $paymentCommand = $paymentValue === 'reserved'
    ? $t('metrics.payment_reserved')
    : __('account_orders_ui.payment.'.(in_array($paymentValue, ['pending','captured','refunded','refund_pending'], true) ? $paymentValue : 'unknown'));

  $proofCommand = $proofLabel ?? $proofTruth;
@endphp

<section class="bkb-order-command-panel fade-up" aria-labelledby="order-command-title">
  <div class="bkb-ocp-bg" aria-hidden="true"></div>
  <div class="bkb-ocp-scan" aria-hidden="true"></div>

  <header class="bkb-ocp-header">
    <div>
      <span class="bkb-ocp-kicker">{{ $t('kicker') }}</span>
      <h2 id="order-command-title" class="sr-only">{{ $t('kicker') }}</h2>
      <p>{{ $order->scenario?->title ?? $order->service_scenario_key }}</p>
    </div>
    <div class="bkb-ocp-status {{ $isActive ? 'is-active' : 'is-closed' }}">
      <span></span>
      {{ $statusLabel ?? __('account_orders_ui.statuses.updated') }}
    </div>
  </header>

  <div class="bkb-ocp-body bkb-ocp-body-live">
    <div class="bkb-ocp-map bkb-ocp-map-live" aria-label="{{ $t('map.label') }}">
      @if($hasGps)
        <div id="bkb-command-map" class="bkb-command-map"></div>
        <div class="bkb-map-live-badge">{{ $pingFresh ? $t('map.real_gps') : $t('map.gps_check') }}</div>
        <div class="map-pulse" id="command-map-loading">
          <span>⌖</span>
          <span>{{ $t('map.checking_gps') }}</span>
        </div>
      @else
        <div style="min-height:230px;display:grid;place-items:center;padding:1rem;text-align:center;background:var(--bg3)">
          <div>
            <div style="font-size:1.45rem;margin-bottom:.4rem" aria-hidden="true">⌖</div>
            <strong style="display:block;margin-bottom:.25rem">{{ $t('map.inactive') }}</strong>
            <span style="display:block;color:var(--muted);font-size:.8rem;max-width:360px">{{ $trackingTruth }}</span>
          </div>
        </div>
        <div class="bkb-map-live-badge">{{ $t('map.not_live') }}</div>
      @endif
    </div>

    <div class="bkb-ocp-primary">
      <div class="bkb-ocp-now bkb-ocp-now-hero">
        <div class="bkb-ocp-now-icon" aria-hidden="true">◎</div>
        <div>
          <span>{{ $t('now.label') }}</span>
          <strong>{{ $nowTitle }}</strong>
          <p>{{ $nowText }}</p>
          <small id="gps-age">{{ $hasGps ? $t('map.awaiting_real_ping') : $t('map.no_estimate') }}</small>
        </div>
      </div>

      <ol class="bkb-ocp-timeline" aria-label="{{ $t('steps.aria') }}">
        @foreach($commandSteps as $i => $step)
          @php $state = $i < $commandIndex ? 'done' : ($i === $commandIndex ? 'current' : 'pending'); @endphp
          <li class="bkb-ocp-step {{ $state }}" @if($state === 'current') aria-current="step" @endif>
            <i>{{ $step['icon'] }}</i>
            <b>{{ $step['label'] }}</b>
            <span class="sr-only">{{ $t("steps.state_$state") }}</span>
          </li>
        @endforeach
      </ol>
    </div>
  </div>

  <div class="bkb-ocp-metrics" aria-label="{{ $t('metrics.aria') }}">
    <div><span>{{ $t('metrics.payment') }}</span><strong>{{ $paymentCommand }}</strong></div>
    <div><span>{{ $t('metrics.courier') }}</span><strong>{{ $workerTruth }}</strong></div>
    <div><span>{{ $t('metrics.tracking') }}</span><strong>{{ $trackingTruth }}</strong></div>
    <div><span>{{ $t('metrics.proof') }}</span><strong>{{ $proofCommand }}</strong></div>
    <div><span>{{ $t('metrics.confirmation') }}</span><strong>{{ $confirmationTruth }}</strong></div>
  </div>

  <div class="bkb-ocp-next">
    <span>✧</span>
    <b>{{ $t('next.title') }}</b>
    <p>{{ $nextActionCommand }}</p>
    <a href="{{ route('account.support.create', ['order_id'=>$order->id]) }}">{{ $t('next.support') }} →</a>
  </div>
</section>

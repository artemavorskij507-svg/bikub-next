@php
    $isGroceryOrder = \Illuminate\Support\Str::startsWith($order->service_scenario_key, 'delivery.groceries');
    $nextActionRoute = $executionState['next_action']['route'] ?? null;
    $nextActionAvailable = (bool) ($executionState['next_action']['available'] ?? false);
    $proofIsPrimary = ($executionState['next_action']['key'] ?? null) === 'completion-proof' && $nextActionAvailable;
    $shoppingSessionAvailable = $isGroceryOrder && ! $proofIsPrimary && $activeAssignment && in_array($activeAssignment->status, ['accepted'], true);
    $nextActionLooksLikeProof = str($primaryLabel)->lower()->contains(['proof', 'complete', 'completion']);
@endphp
<section class="cjx-sheet cjx-glass" aria-label="Current job next action">
  <div class="cjx-action-head">
    <div>
      <p class="cjx-kicker">One next safe action</p>
      <h1>{{ $proofIsPrimary ? 'Submit completion proof' : ($shoppingSessionAvailable ? 'Open shopping list' : ($nextActionAvailable ? $primaryLabel : 'Awaiting safe next step')) }}</h1>
      <p>{{ $proofIsPrimary ? 'Shopping is complete. Submit real text proof only after handoff.' : ($shoppingSessionAvailable ? 'Handle real items, receipt and barcode checks before completion proof.' : ($nextActionAvailable ? 'No fake route, ETA, GPS movement or completion is generated.' : 'Dispatcher, support, payment or customer review is required before the next worker action.')) }}</p>
    </div>
    <span class="status-pill ok">{{ $nextActionAvailable ? $executionLabel : 'Hold' }}</span>
  </div>

  @if($proofIsPrimary && filled($nextActionRoute))
    <form method="post" action="{{ route($nextActionRoute, $order) }}" class="cjx-proof-form" enctype="multipart/form-data" data-offline-queueable data-offline-label="Completion proof">
      @csrf
      <label class="sr-only" for="worker-proof-note-main">Completion proof note</label>
      <textarea id="worker-proof-note-main" name="worker_note" required maxlength="5000" rows="3" placeholder="Write what was actually handed over. No fake proof.">{{ old('worker_note') }}</textarea>
      <label class="sr-only" for="worker-proof-file-main">Optional photo</label>
      <input id="worker-proof-file-main" type="file" name="file" accept="image/*,application/pdf">
      <button class="worker-btn is-primary cjx-primary" type="submit">Submit completion proof</button>
    </form>
    <a class="worker-btn cjx-secondary-action" href="{{ route('worker.shopping.session', $order) }}">Review shopping list</a>
  @elseif($shoppingSessionAvailable)
    <a class="worker-btn is-primary cjx-primary" href="{{ route('worker.shopping.session', $order) }}">Open shopping list</a>
    @if($nextActionLooksLikeProof)
      <button class="worker-btn cjx-primary" type="button" disabled title="Proof is available after shopping/receipt is ready.">Submit completion proof — later</button>
      <p class="muted">Proof available after shopping/receipt is ready. Do not claim completion before real item handling.</p>
    @elseif($nextActionAvailable && filled($nextActionRoute))
      <form method="post" action="{{ route($nextActionRoute, $order) }}" data-offline-queueable data-offline-label="{{ $primaryLabel }}">@csrf<button class="worker-btn cjx-secondary-action" type="submit">{{ $primaryLabel }}</button></form>
    @endif
  @elseif($isGroceryOrder)
    <p class="muted">Shopping list opens once the dispatch assignment is accepted.</p>
    @if($nextActionAvailable && filled($nextActionRoute))
      <form method="post" action="{{ route($nextActionRoute, $order) }}" data-offline-queueable data-offline-label="{{ $primaryLabel }}">@csrf<button class="worker-btn is-primary cjx-primary" type="submit">{{ $primaryLabel }}</button></form>
    @endif
  @elseif($nextActionAvailable && filled($nextActionRoute))
    <form method="post" action="{{ route($nextActionRoute, $order) }}" data-offline-queueable data-offline-label="{{ $primaryLabel }}">@csrf<button class="worker-btn is-primary cjx-primary" type="submit">{{ $primaryLabel }}</button></form>
    @if($activeAssignment?->status === 'assigned')
      <form method="post" action="{{ route('worker.orders.reject', $order) }}" style="margin-top:.45rem" data-offline-queueable data-offline-label="Reject assignment">@csrf<label class="muted" for="reject-reason">Reject reason</label><textarea id="reject-reason" name="reason" required maxlength="1000" rows="3" placeholder="Why can you not safely take this job?"></textarea><button class="worker-btn cjx-secondary-action" type="submit">Reject assignment</button><p class="muted">Reject only if you cannot do this job safely. Dispatcher will reassign manually. No payment, capture, invoice or payout is triggered.</p></form>
    @endif
  @else
    <div class="cjx-hold-card">
      <strong>No worker action is currently safe</strong>
      <p class="muted">Customer/admin confirmation or support review may be required before lifecycle completion.</p>
      <p class="muted">Use Support if payment, address, goods or proof truth is unclear. Do not create fake completion, GPS, route or payment state.</p>
    </div>
  @endif

  <div class="cjx-secondary">
    @if($navigationTarget)<a class="worker-btn" id="nav-primary" href="#" target="_blank" rel="noopener">Navigate</a><button class="worker-btn" id="copy-address" type="button">Copy address</button>@endif
    <button class="worker-btn" id="gps-share" type="button">Share GPS</button>
  </div>
</section>

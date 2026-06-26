@php
    $publicSafe = $publicSafe ?? false;
    $latestPayment = $order->paymentRecords->sortByDesc('created_at')->first();
    $activeAssignment = $order->dispatchAssignments->first(fn($a) => in_array($a->status, ['assigned','accepted'], true));
    $eventTypes = $order->dispatchEvents->pluck('event_type')->all();
    $proof = $order->completionProofs->sortByDesc('created_at')->first();
    $paymentReserved = ($order->payment_status?->value ?? $order->payment_status) === 'reserved' || (string) ($latestPayment?->status) === 'reserved';
    $paymentCopy = $paymentReserved ? 'Payment reserved — charged after completed delivery' : 'Payment is not reserved yet';

    if ($proof && in_array($proof->status, ['submitted','accepted'], true)) {
        $opsTitle = $proof->status === 'accepted' ? 'Completion confirmed' : 'Awaiting proof/completion review';
        $opsBody = $proof->status === 'accepted' ? 'The completion has been confirmed in the customer flow.' : 'The worker submitted completion proof. Support/confirmation step is pending.';
    } elseif (in_array('worker.started', $eventTypes, true) || ($order->status?->value ?? $order->status) === 'in_progress') {
        $opsTitle = 'Shopping in progress';
        $opsBody = 'Worker accepted the job and is handling the order. Completion proof has not been submitted yet.';
    } elseif ($activeAssignment && $activeAssignment->status === 'accepted') {
        $opsTitle = 'Worker accepted';
        $opsBody = 'Worker accepted the assignment. Shopping / handling is expected to start next.';
    } elseif ($activeAssignment && $activeAssignment->status === 'assigned') {
        $opsTitle = 'Worker assigned — waiting for acceptance';
        $opsBody = 'A worker has been assigned, but has not accepted yet.';
    } else {
        $opsTitle = 'Waiting for dispatch';
        $opsBody = 'Payment/order is waiting for manual dispatcher assignment.';
    }
    $address = $order->metadata['delivery_address'] ?? null;
    $recipient = $order->metadata['delivery_recipient'] ?? null;
    $deliveryFor = $order->metadata['delivery_for'] ?? 'self';
@endphp
<section class="bkb-tracker-card">
    <div class="bkb-tracker-head"><div><span class="bkb-tracker-eyebrow">Order tracker</span><h2>{{ $opsTitle }}</h2><p>{{ $opsBody }}</p></div><span class="bkb-tracker-pill">{{ str($order->status?->value ?? $order->status)->replace('_',' ')->title() }}</span></div>
    <div class="bkb-tracker-grid">
        <div><span>Order</span><strong>{{ $order->order_number }}</strong></div>
        <div><span>Payment</span><strong>{{ $paymentCopy }}</strong></div>
        <div><span>Dispatch</span><strong>{{ $activeAssignment ? str($activeAssignment->status)->title() : 'Not assigned' }}</strong></div>
        <div><span>Proof/completion</span><strong>{{ $proof ? str($proof->status)->replace('_',' ')->title() : 'Awaiting proof/completion' }}</strong></div>
    </div>
    <ol class="bkb-tracker-steps">
        <li class="{{ $paymentReserved ? 'is-done' : '' }}"><strong>Payment reserved</strong><span>Authorized only; no capture before completed delivery.</span></li>
        <li class="{{ $activeAssignment ? 'is-done' : '' }}"><strong>Worker assigned</strong><span>{{ $activeAssignment ? 'Manual dispatcher assigned a worker.' : 'Waiting for dispatch.' }}</span></li>
        <li class="{{ (in_array('worker.accepted', $eventTypes, true) || ($activeAssignment?->status === 'accepted')) ? 'is-done' : '' }}"><strong>Worker accepted</strong><span>{{ (in_array('worker.accepted', $eventTypes, true) || ($activeAssignment?->status === 'accepted')) ? 'Worker accepted / shopping in progress.' : 'Waiting for worker acceptance.' }}</span></li>
        <li class="{{ in_array('worker.started', $eventTypes, true) || ($order->status?->value ?? $order->status) === 'in_progress' ? 'is-current' : '' }}"><strong>Shopping in progress</strong><span>No live GPS is shown. Status is based on worker actions only.</span></li>
        <li><strong>Awaiting proof/completion</strong><span>Do not consider delivered until proof/completion is submitted.</span></li>
    </ol>
    @if($address)<div class="bkb-tracker-safe-box"><span>Delivery</span><strong>{{ $publicSafe ? str($address)->limit(80) : $address }}</strong>@if($deliveryFor === 'other' && is_array($recipient) && !empty($recipient['name']))<small>Recipient: {{ $recipient['name'] }}{{ !$publicSafe && !empty($recipient['phone']) ? ' · '.$recipient['phone'] : '' }}</small>@endif</div>@endif
</section>
<style>.bkb-tracker-card{background:rgba(8,24,40,.72);border:1px solid rgba(137,165,194,.18);border-radius:16px;padding:1.25rem;margin:1rem 0;color:#eaf4ff}.bkb-tracker-head{display:flex;justify-content:space-between;gap:1rem;align-items:flex-start}.bkb-tracker-eyebrow{color:#84cc16;font-weight:900;text-transform:uppercase;font-size:.72rem;letter-spacing:.08em}.bkb-tracker-head h2{margin:.25rem 0;font-size:1.35rem}.bkb-tracker-head p{margin:0;color:#94a3b8;font-size:.9rem;line-height:1.45}.bkb-tracker-pill{border:1px solid rgba(132,204,22,.35);background:rgba(132,204,22,.08);color:#bef264;border-radius:999px;padding:.3rem .65rem;font-weight:900;font-size:.75rem;white-space:nowrap}.bkb-tracker-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem;margin:1rem 0}.bkb-tracker-grid div,.bkb-tracker-safe-box{background:rgba(2,8,23,.55);border:1px solid rgba(148,163,184,.14);border-radius:12px;padding:.8rem}.bkb-tracker-grid span,.bkb-tracker-safe-box span{display:block;color:#94a3b8;font-size:.75rem;font-weight:800;text-transform:uppercase}.bkb-tracker-grid strong,.bkb-tracker-safe-box strong{display:block;margin-top:.25rem;font-size:.9rem}.bkb-tracker-safe-box small{display:block;margin-top:.35rem;color:#94a3b8}.bkb-tracker-steps{list-style:none;margin:1rem 0 0;padding:0;display:grid;gap:.5rem}.bkb-tracker-steps li{border-left:3px solid rgba(148,163,184,.25);padding:.55rem .75rem;background:rgba(2,8,23,.35);border-radius:0 10px 10px 0}.bkb-tracker-steps li.is-done{border-left-color:#84cc16}.bkb-tracker-steps li.is-current{border-left-color:#38bdf8;background:rgba(56,189,248,.08)}.bkb-tracker-steps strong{display:block}.bkb-tracker-steps span{display:block;color:#94a3b8;font-size:.82rem;margin-top:.15rem}@media(max-width:640px){.bkb-tracker-grid{grid-template-columns:1fr}.bkb-tracker-head{display:grid}.bkb-tracker-pill{width:max-content}}</style>

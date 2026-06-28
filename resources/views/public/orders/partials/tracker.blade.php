@php
    $publicSafe = $publicSafe ?? false;
    $latestPayment = $order->paymentRecords->sortByDesc('created_at')->first();
    $activeAssignmentStatuses = ['assigned', 'accepted'];
    $successfulTerminalAssignmentStatuses = ['completed', 'closed_after_customer_confirmation'];
    $activeAssignment = $order->dispatchAssignments
        ->filter(fn($a) => in_array((string) $a->status, $activeAssignmentStatuses, true))
        ->sortByDesc(fn($a) => $a->updated_at ?? $a->assigned_at ?? $a->created_at)
        ->first();
    $latestAssignment = $order->dispatchAssignments
        ->sortByDesc(fn($a) => $a->updated_at ?? $a->cancelled_at ?? $a->assigned_at ?? $a->created_at)
        ->first();
    $latestAssignmentStatus = $latestAssignment?->status ? (string) $latestAssignment->status : null;
    $hasReleasedAssignment = ! $activeAssignment && $latestAssignment && in_array($latestAssignmentStatus, ['cancelled', 'released', 'unassigned'], true);
    $hasCompletedAssignment = ! $activeAssignment && $latestAssignment && in_array($latestAssignmentStatus, $successfulTerminalAssignmentStatuses, true);
    $eventTypes = $order->dispatchEvents->pluck('event_type')->all();
    $proof = $order->completionProofs->sortByDesc('created_at')->first();
    $paymentReserved = ($order->payment_status?->value ?? $order->payment_status) === 'reserved' || (string) ($latestPayment?->status) === 'reserved';
    $paymentCopy = $paymentReserved ? 'Payment reserved — capture is not automatic' : 'Payment is not reserved yet';
    $proofSubmitted = $proof && in_array((string) $proof->status, ['submitted', 'accepted', 'disputed'], true);
    $proofAccepted = $proof && (string) $proof->status === 'accepted';
    $proofSummary = $proofSubmitted
        ? ($proof->worker_note ? str($proof->worker_note)->limit($publicSafe ? 220 : 700)->toString() : 'Worker submitted completion proof without a public note.')
        : null;
    $orderStatusValue = (string) ($order->status?->value ?? $order->status ?? '');
    $canShowActiveShopping = $activeAssignment && ($activeAssignment->status === 'accepted') && (in_array('worker.started', $eventTypes, true) || $orderStatusValue === 'in_progress');

    if ($proof && in_array($proof->status, ['submitted','accepted'], true)) {
        $opsTitle = $proof->status === 'accepted' ? 'Completion confirmed' : 'Awaiting proof/completion review';
        $opsBody = $proof->status === 'accepted' ? 'The completion has been confirmed in the customer flow.' : 'The worker submitted completion proof. Support/confirmation step is pending.';
        $opsTone = 'info';
    } elseif ($canShowActiveShopping) {
        $opsTitle = 'Shopping in progress';
        $opsBody = 'Worker accepted the job and is handling the order. Completion proof has not been submitted yet.';
        $opsTone = 'active';
    } elseif ($activeAssignment && $activeAssignment->status === 'accepted') {
        $opsTitle = 'Worker accepted';
        $opsBody = 'Worker accepted the assignment. Shopping / handling is expected to start next.';
        $opsTone = 'active';
    } elseif ($activeAssignment && $activeAssignment->status === 'assigned') {
        $opsTitle = 'Worker assigned — waiting for acceptance';
        $opsBody = 'A worker has been assigned, but has not accepted yet.';
        $opsTone = 'attention';
    } elseif ($hasCompletedAssignment) {
        $opsTitle = 'Completion confirmed';
        $opsBody = 'The worker assignment is completed and customer confirmation is recorded. Payment remains reserved; capture is a separate finance step.';
        $opsTone = 'info';
    } elseif ($hasReleasedAssignment) {
        $opsTitle = 'Assignment released — waiting for redispatch';
        $opsBody = 'The previous worker assignment was released. Payment remains reserved and dispatch will assign another worker manually.';
        $opsTone = 'attention';
    } else {
        $opsTitle = 'Waiting for dispatch';
        $opsBody = 'Payment/order is waiting for manual dispatcher assignment.';
        $opsTone = 'attention';
    }

    $dispatchLabel = $activeAssignment
        ? str($activeAssignment->status)->title()
        : ($hasCompletedAssignment ? 'Assignment completed' : ($hasReleasedAssignment ? 'No active assignment — waiting for redispatch' : 'Not assigned'));
    $statusBadge = $proofSubmitted
        ? ($proof->status === 'accepted' ? 'Customer confirmed' : ($proof->status === 'disputed' ? 'Dispute opened' : 'Proof submitted'))
        : ($hasReleasedAssignment
            ? 'Redispatch pending'
            : ($activeAssignment ? str($activeAssignment->status)->replace('_',' ')->title()->toString() : str($order->status?->value ?? $order->status)->replace('_',' ')->title()->toString()));
    $assignedStepDone = (bool) ($activeAssignment || $latestAssignment);
    $acceptedStepDone = (bool) (($activeAssignment && $activeAssignment->status === 'accepted') || ($latestAssignment && ($latestAssignment->accepted_at || in_array($latestAssignmentStatus, $successfulTerminalAssignmentStatuses, true))));
    $shoppingCurrent = $canShowActiveShopping;
    $releasedStepCurrent = $hasReleasedAssignment;
    $historicalReleaseCopy = $hasReleasedAssignment ? 'Previous assignment released/cancelled. Not current worker progress.' : null;

    $address = $order->metadata['delivery_address'] ?? null;
    $recipient = $order->metadata['delivery_recipient'] ?? null;
    $deliveryFor = $order->metadata['delivery_for'] ?? 'self';
@endphp
<section class="bkb-tracker-card is-{{ $opsTone }}">
    <div class="bkb-tracker-head"><div><span class="bkb-tracker-eyebrow">Order tracker</span><h2>{{ $opsTitle }}</h2><p>{{ $opsBody }}</p></div><span class="bkb-tracker-pill">{{ $statusBadge }}</span></div>
    <div class="bkb-tracker-grid">
        <div><span>Order</span><strong>{{ $order->order_number }}</strong></div>
        <div><span>Payment</span><strong>{{ $paymentCopy }}</strong></div>
        <div><span>Dispatch/work</span><strong>{{ $proofAccepted && $hasCompletedAssignment ? 'Assignment completed' : ($proofSubmitted && $activeAssignment ? 'Accepted — proof submitted' : $dispatchLabel) }}</strong></div>
        <div><span>Proof/completion</span><strong>{{ $proof ? str($proof->status)->replace('_',' ')->title() : 'Awaiting proof/completion' }}</strong></div>
    </div>
    @if($proofSubmitted)
        <div class="bkb-tracker-proof">
            <div><span>Completion proof</span><strong>{{ str($proof->status)->replace('_', ' ')->title() }}</strong></div>
            <p>{{ $proofSummary }}</p>
            <small>{{ $proofAccepted ? 'Customer confirmation is recorded. Payment remains reserved; capture is not automatic.' : 'Review/confirmation is a separate customer action. Payment remains reserved; capture is not automatic.' }}</small>
            <div class="bkb-tracker-proof-actions">@unless($proofAccepted)<a href="/account/orders">Review in account</a>@endunless<a href="/account/support/create">Report problem</a></div>
        </div>
    @endif
    <ol class="bkb-tracker-steps">
        <li class="{{ $paymentReserved ? 'is-done' : '' }}"><strong>Payment reserved</strong><span>Payment reserved — capture is not automatic.</span></li>
        <li class="{{ $assignedStepDone ? 'is-done' : ($releasedStepCurrent ? 'is-current' : '') }}"><strong>{{ $releasedStepCurrent ? 'Awaiting worker assignment' : 'Worker assigned' }}</strong><span>{{ $hasCompletedAssignment ? 'Worker was assigned and this assignment is now completed.' : ($activeAssignment ? ($proofSubmitted ? 'Worker assignment is historical context; proof is now in customer review/confirmation.' : 'Manual dispatcher assigned a worker.') : ($historicalReleaseCopy ?? 'Waiting for dispatch.')) }}</span></li>
        <li class="{{ $acceptedStepDone ? 'is-done' : '' }}"><strong>{{ $releasedStepCurrent ? 'No active worker' : 'Worker accepted' }}</strong><span>{{ $acceptedStepDone ? ($hasCompletedAssignment ? 'Worker accepted and completed the assignment.' : ($proofSubmitted ? 'Accepted assignment led to submitted proof; not current live progress.' : 'Worker accepted the active assignment.')) : 'No active accepted worker right now.' }}</span></li>
        <li class="{{ $proofSubmitted ? 'is-done' : ($shoppingCurrent ? 'is-current' : '') }}"><strong>{{ $releasedStepCurrent ? 'Redispatch pending' : ($proofSubmitted ? 'Shopping/handling completed' : 'Shopping in progress') }}</strong><span>{{ $proofSubmitted ? 'Worker submitted completion proof. Shopping/handling is completed.' : ($shoppingCurrent ? 'No live GPS is shown. Status is based on active worker actions only.' : 'Not active until a worker is assigned and accepts again.') }}</span></li>
        <li class="{{ $proofAccepted ? 'is-done' : ($proofSubmitted ? 'is-current' : '') }}"><strong>{{ $proofAccepted ? 'Proof accepted / Customer confirmed' : ($proofSubmitted ? 'Customer confirmation pending' : 'Awaiting proof/completion') }}</strong><span>{{ $proofAccepted ? 'Proof accepted by the customer. Payment remains reserved — capture is not automatic.' : ($proofSubmitted ? 'Review the proof, then confirm delivery or report a problem. Payment remains reserved.' : 'Do not consider delivered until proof/completion is submitted.') }}</span></li>
    </ol>
    @if($address)<div class="bkb-tracker-safe-box"><span>Delivery</span><strong>{{ $publicSafe ? str($address)->limit(80) : $address }}</strong>@if($deliveryFor === 'other' && is_array($recipient) && !empty($recipient['name']))<small>Recipient: {{ $recipient['name'] }}{{ !$publicSafe && !empty($recipient['phone']) ? ' · '.$recipient['phone'] : '' }}</small>@endif</div>@endif
</section>
<style>.bkb-tracker-card{background:rgba(8,24,40,.72);border:1px solid rgba(137,165,194,.18);border-radius:16px;padding:1.25rem;margin:1rem 0;color:#eaf4ff}.bkb-tracker-head{display:flex;justify-content:space-between;gap:1rem;align-items:flex-start}.bkb-tracker-eyebrow{color:#84cc16;font-weight:900;text-transform:uppercase;font-size:.72rem;letter-spacing:.08em}.bkb-tracker-head h2{margin:.25rem 0;font-size:1.35rem}.bkb-tracker-head p{margin:0;color:#94a3b8;font-size:.9rem;line-height:1.45}.bkb-tracker-card.is-attention .bkb-tracker-pill{border-color:rgba(245,158,11,.45);background:rgba(245,158,11,.10);color:#fde68a}.bkb-tracker-card.is-attention .bkb-tracker-eyebrow{color:#fbbf24}.bkb-tracker-pill{border:1px solid rgba(132,204,22,.35);background:rgba(132,204,22,.08);color:#bef264;border-radius:999px;padding:.3rem .65rem;font-weight:900;font-size:.75rem;white-space:nowrap}.bkb-tracker-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem;margin:1rem 0}.bkb-tracker-grid div,.bkb-tracker-safe-box{background:rgba(2,8,23,.55);border:1px solid rgba(148,163,184,.14);border-radius:12px;padding:.8rem}.bkb-tracker-grid span,.bkb-tracker-safe-box span{display:block;color:#94a3b8;font-size:.75rem;font-weight:800;text-transform:uppercase}.bkb-tracker-grid strong,.bkb-tracker-safe-box strong{display:block;margin-top:.25rem;font-size:.9rem}.bkb-tracker-safe-box small{display:block;margin-top:.35rem;color:#94a3b8}.bkb-tracker-proof{margin:1rem 0 0;padding:.9rem;border:1px solid rgba(56,189,248,.22);background:rgba(56,189,248,.07);border-radius:12px}.bkb-tracker-proof span{display:block;color:#94a3b8;font-size:.72rem;font-weight:900;text-transform:uppercase;letter-spacing:.06em}.bkb-tracker-proof strong{display:block;margin-top:.2rem;color:#e0f2fe}.bkb-tracker-proof p{margin:.55rem 0;color:#dbeafe;font-size:.9rem;line-height:1.5}.bkb-tracker-proof small{display:block;color:#94a3b8;line-height:1.45}.bkb-tracker-proof-actions{display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem}.bkb-tracker-proof-actions a{border:1px solid rgba(132,204,22,.32);border-radius:9px;padding:.48rem .7rem;color:#bef264;text-decoration:none;font-weight:900;font-size:.8rem}.bkb-tracker-steps{list-style:none;margin:1rem 0 0;padding:0;display:grid;gap:.5rem}.bkb-tracker-steps li{border-left:3px solid rgba(148,163,184,.25);padding:.55rem .75rem;background:rgba(2,8,23,.35);border-radius:0 10px 10px 0}.bkb-tracker-steps li.is-done{border-left-color:#84cc16}.bkb-tracker-steps li.is-current{border-left-color:#38bdf8;background:rgba(56,189,248,.08)}.bkb-tracker-steps strong{display:block}.bkb-tracker-steps span{display:block;color:#94a3b8;font-size:.82rem;margin-top:.15rem}@media(max-width:640px){.bkb-tracker-grid{grid-template-columns:1fr}.bkb-tracker-head{display:grid}.bkb-tracker-pill{width:max-content}}</style>

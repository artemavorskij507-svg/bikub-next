<?php

namespace App\Services\Dispatch;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DispatchAssignment;
use App\Models\DispatchEvent;
use App\Models\Order;
use App\Models\User;
use App\Services\Workers\WorkerEligibilityService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchEngine
{
    public function listUnassignedOrders(): Collection
    {
        return Order::whereIn('status', [OrderStatus::Submitted->value, OrderStatus::Accepted->value])
            ->where('payment_status', PaymentStatus::Reserved->value)
            ->whereHas('paymentRecords', function ($query) {
                $query->where('status', PaymentStatus::Reserved->value)
                    ->whereNotNull('provider_reference')
                    ->where('provider_reference', '!=', '');
            })
            ->whereDoesntHave('dispatchAssignments', fn ($query) => $query->active())
            ->with(['scenario', 'priceQuotes', 'dispatchEvents', 'paymentRecords'])->latest('submitted_at')->get();
    }

    public function markReadyForDispatch(Order $order, ?string $note = null): DispatchEvent
    {
        $this->assertDispatchable($order);
        if ($order->isDispatchReady()) {
            throw ValidationException::withMessages(['dispatch' => 'Order is already dispatch-ready.']);
        }
        return $this->recordDispatchEvent($order, 'dispatch.ready', [], $note);
    }

    public function assign(Order $order, User $worker, User $assignedBy, ?string $note = null): DispatchAssignment
    {
        $this->assertDispatchable($order);
        if (! app(WorkerEligibilityService::class)->userIsEligible($worker, $order)) {
            throw ValidationException::withMessages(['worker' => 'No eligible workers available.']);
        }
        if ($order->activeDispatchAssignment()) {
            throw ValidationException::withMessages(['dispatch' => 'Order already has an active assignment.']);
        }

        return DB::transaction(function () use ($order, $worker, $assignedBy, $note) {
            $assignment = $order->dispatchAssignments()->create(['assigned_user_id' => $worker->id, 'assigned_by_user_id' => $assignedBy->id, 'status' => 'assigned', 'assignment_type' => 'manual', 'assigned_at' => now(), 'notes' => $note]);
            $this->recordDispatchEvent($order, 'dispatch.assigned', ['assigned_user_id' => $worker->id], $note, $assignment);
            DB::afterCommit(function () use ($order, $worker) {
                $order->customer?->notify(new \App\Notifications\Orders\WorkerAssigned($order));
                $worker->notify(new \App\Notifications\Workers\NewDispatchAssignment($order));
            });
            return $assignment;
        });
    }



    public function closeAfterCustomerConfirmation(Order $order, User $actor, string $reason): DispatchAssignment
    {
        $assignment = $order->dispatchAssignments()->active()->first();
        if (! $assignment) throw ValidationException::withMessages(['dispatch' => 'Order has no active assignment to close.']);
        if (trim($reason) === '') throw ValidationException::withMessages(['reason' => 'Assignment close reason is required.']);
        if ($order->status !== OrderStatus::Completed) throw ValidationException::withMessages(['order' => 'Order must be completed before assignment can be closed.']);
        $proof = $order->completionProofs()->latest()->first();
        if (! $proof || $proof->status !== 'accepted' || ! $proof->reviewed_by_customer_id) {
            throw ValidationException::withMessages(['proof' => 'Accepted independent customer proof is required before closing assignment.']);
        }
        if ($proof->worker_id === $proof->reviewed_by_customer_id) {
            throw ValidationException::withMessages(['proof' => 'Self-confirmed proof cannot close assignment as successful work.']);
        }
        if ($order->dispatchAssignments()->where('assigned_user_id', $proof->reviewed_by_customer_id)->exists()) {
            throw ValidationException::withMessages(['proof' => 'Proof reviewer cannot be an assigned worker for this order.']);
        }

        return DB::transaction(function () use ($order, $actor, $reason, $assignment) {
            $assignment->update([
                'status' => 'completed',
                'metadata' => array_merge($assignment->metadata ?? [], [
                    'closed_after_customer_confirmation_at' => now()->toIso8601String(),
                    'closed_after_customer_confirmation_by' => $actor->id,
                    'close_reason' => $reason,
                ]),
            ]);
            $this->recordDispatchEvent($order, 'dispatch.assignment_completed', ['assigned_user_id' => $assignment->assigned_user_id, 'actor_user_id' => $actor->id], $reason, $assignment);
            return $assignment->refresh();
        });
    }

    public function unassign(Order $order, User $actor, string $reason): DispatchAssignment
    {
        $assignment = $order->activeDispatchAssignment();
        if (! $assignment) throw ValidationException::withMessages(['dispatch' => 'Order has no active assignment.']);
        if (trim($reason) === '') throw ValidationException::withMessages(['reason' => 'Unassignment reason is required.']);

        return DB::transaction(function () use ($order, $actor, $reason, $assignment) {
            $assignment->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancellation_reason' => $reason]);
            $this->recordDispatchEvent($order, 'dispatch.unassigned', ['assigned_user_id' => $assignment->assigned_user_id, 'actor_user_id' => $actor->id], $reason, $assignment);
            return $assignment->refresh();
        });
    }

    public function recordDispatchEvent(Order $order, string $eventType, array $payload = [], ?string $note = null, ?DispatchAssignment $assignment = null): DispatchEvent
    {
        return $order->dispatchEvents()->create(['dispatch_assignment_id' => $assignment?->id, 'actor_type' => auth()->check() ? get_class(auth()->user()) : null, 'actor_id' => auth()->id(), 'event_type' => $eventType, 'payload' => $payload ?: null, 'note' => $note]);
    }

    public function eligibleWorkers(): Collection
    {
        return User::with(['workerProfile', 'workerAvailability'])->get()->filter(fn (User $user) => $user->isEligibleWorker())->values();
    }

    private function assertDispatchable(Order $order): void
    {
        if (! in_array($order->status, [OrderStatus::Submitted, OrderStatus::Accepted], true)) {
            throw ValidationException::withMessages(['dispatch' => 'Only submitted or accepted orders can enter dispatch.']);
        }

        if ($order->payment_status === PaymentStatus::Refunded || $order->payment_status === PaymentStatus::Failed) {
            throw ValidationException::withMessages(['dispatch' => 'Refunded or failed-payment orders cannot enter dispatch.']);
        }

        $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;
        $estimatedTotal = (float) ($order->estimated_total ?? 0);
        $quote = $order->latestPriceQuote();
        $quoteStatus = $quote?->status;
        $quoteTotal = (float) ($quote?->total ?? 0);

        if ($quoteStatus === 'manual_review_required') {
            throw ValidationException::withMessages(['dispatch' => 'Dispatch blocked: manual quote review is still required.']);
        }
        if ($quoteStatus === 'quote_prepared') {
            throw ValidationException::withMessages(['dispatch' => 'Dispatch blocked: quote is prepared but customer has not accepted it.']);
        }
        if ($quoteStatus === 'quote_declined') {
            throw ValidationException::withMessages(['dispatch' => 'Dispatch blocked: quote was declined.']);
        }
        if ($quoteStatus === 'quote_accepted' && $paymentStatus === 'pending') {
            throw ValidationException::withMessages(['dispatch' => 'Dispatch blocked: quote was accepted but payment reservation is still pending.']);
        }
        if ($paymentStatus === 'pending') {
            throw ValidationException::withMessages(['dispatch' => 'Dispatch blocked: payment reservation is pending.']);
        }
        if ($paymentStatus === 'not_required' && (($estimatedTotal > 0) || ($quoteTotal > 0))) {
            throw ValidationException::withMessages(['dispatch' => 'Dispatch blocked: not_required payment is only allowed for zero-total/internal orders.']);
        }
        if ($paymentStatus !== 'not_required' && $estimatedTotal <= 0 && $quoteTotal <= 0) {
            throw ValidationException::withMessages(['dispatch' => 'Dispatch blocked: quote or total is missing.']);
        }
        if ($order->supportTickets()->whereNotIn('status', ['resolved', 'closed'])->exists()) {
            throw ValidationException::withMessages(['dispatch' => 'Dispatch blocked: open support issue must be resolved first.']);
        }

        $this->assertPaymentReadyForDispatch($order);

        if ($order->dispatchAssignments()->active()->exists()) {
            throw ValidationException::withMessages(['dispatch' => 'Order already has an active assignment.']);
        }

        if (blank($order->customer_phone) && blank($order->customer_email)) {
            throw ValidationException::withMessages(['dispatch' => 'Customer contact phone or email is required before dispatch.']);
        }
    }

    /**
     * E3.1 guard: dispatch (mark-ready or manual assignment) must never start
     * before a real, provider-backed payment authorization exists. "Reserved"
     * here means the Stripe manual-capture PaymentIntent is authorized
     * (requires_capture) — not captured/paid. Capture happens after delivery,
     * not before dispatch, so `PaymentStatus::Paid` does not satisfy this gate.
     */
    private function assertPaymentReadyForDispatch(Order $order): void
    {
        if ($order->payment_status !== PaymentStatus::Reserved) {
            throw ValidationException::withMessages([
                'dispatch' => 'Order payment is not reserved; dispatch is blocked until payment authorization is confirmed.',
            ]);
        }

        $payment = $order->paymentRecords()->first();

        if (! $payment || $payment->status !== 'reserved') {
            throw ValidationException::withMessages([
                'dispatch' => 'Order payment is not reserved; dispatch is blocked until payment authorization is confirmed.',
            ]);
        }

        if (blank($payment->provider_reference)) {
            throw ValidationException::withMessages([
                'dispatch' => 'Order payment has no provider authorization reference; dispatch is blocked.',
            ]);
        }

        if (blank($order->metadata['delivery_address'] ?? null)) {
            throw ValidationException::withMessages([
                'dispatch' => 'Order has no delivery address on file; dispatch is blocked until delivery details are confirmed.',
            ]);
        }
    }
}

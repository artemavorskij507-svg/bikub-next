<?php

namespace App\Services\Workers;

use App\Enums\OrderStatus;
use App\Models\{Order, User};
use App\Services\Orders\OrderEngine;
use App\Services\Orders\OrderOperationalCompletionService;
use App\Support\Orders\OrderTruth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkerOrderWorkflowService
{
    public function acceptAssignment(User $worker, Order $order): void
    {
        $this->transition($worker, $order, 'worker.accepted', OrderStatus::Accepted);
        $order->activeDispatchAssignment()?->update(['status' => 'accepted', 'accepted_at' => now()]);
    }

    public function rejectAssignment(User $worker, Order $order, string $reason): void
    {
        $this->assertOwnership($worker, $order);
        $assignment = $order->activeDispatchAssignment();
        if (! $assignment || $assignment->status !== 'assigned') {
            throw ValidationException::withMessages(['dispatch' => 'Only a newly assigned job can be rejected.']);
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Rejection reason is required so dispatch can safely reassign the order.']);
        }

        DB::transaction(function () use ($worker, $order, $assignment, $reason) {
            $assignment->update(['status' => 'rejected', 'rejected_at' => now(), 'cancellation_reason' => $reason]);
            $order->dispatchEvents()->create([
                'dispatch_assignment_id' => $assignment->id,
                'actor_type' => User::class,
                'actor_id' => $worker->id,
                'event_type' => 'worker.rejected',
                'from_status' => 'assigned',
                'to_status' => 'rejected',
                'payload' => ['reason' => $reason],
                'note' => $reason.' — No payment, capture, invoice or payout mutation.',
            ]);
        });
    }
    public function startOrder(User $worker, Order $order): void { $this->transition($worker, $order, 'worker.started', OrderStatus::InProgress); }
    public function markArrivedPickup(User $worker, Order $order): void { $this->milestone($worker, $order, 'worker.arrived_pickup', 'worker.started'); }
    public function markPickedUp(User $worker, Order $order): void { $this->milestone($worker, $order, 'worker.picked_up', 'worker.arrived_pickup'); }
    public function markArrivedDropoff(User $worker, Order $order): void { $this->milestone($worker, $order, 'worker.arrived_dropoff', 'worker.picked_up'); }
    public function completeOrder(User $worker, Order $order): void
    {
        DB::transaction(function () use ($worker, $order): void {
            $completed = app(OrderOperationalCompletionService::class)
                ->completeAsWorker($worker, $order);

            $assignment = $completed->dispatchAssignments()
                ->where('assigned_user_id', $worker->id)
                ->whereIn('status', ['assigned', 'accepted'])
                ->latest('id')
                ->first();

            $completed->dispatchEvents()->firstOrCreate(
                [
                    'dispatch_assignment_id' => $assignment?->id,
                    'event_type' => 'worker.completed',
                ],
                [
                    'actor_type' => User::class,
                    'actor_id' => $worker->id,
                    'from_status' => OrderStatus::InProgress->value,
                    'to_status' => OrderStatus::Completed->value,
                ],
            );
        });
    }

    /**
     * Worker execution ladder. Ownership is asserted here (historic contract);
     * the step derivation itself is delegated to OrderTruth so the worker
     * cockpit, admin board and next-action hint can never drift apart.
     */
    public function executionState(User $worker, Order $order, array $proofEligibility = []): array
    {
        $this->assertOwnership($worker, $order);

        return OrderTruth::for($order)->workerExecutionState($proofEligibility);
    }

    public function nextAction(Order $order): ?array
    {
        return OrderTruth::for($order)->workerNextAction();
    }

    public function assertOwnership(User $worker, Order $order): void
    {
        if ($order->activeDispatchAssignment()?->assigned_user_id !== $worker->id) {
            throw ValidationException::withMessages(['order' => 'This order is not assigned to you.']);
        }
    }

    private function transition(User $worker, Order $order, string $event, OrderStatus $next): void
    {
        $this->assertOwnership($worker, $order);
        $this->assertPaymentAllowsWorkerAction($order);

        DB::transaction(function () use ($worker, $order, $event, $next) {
            $from = $order->status->value;

            app(OrderEngine::class)->transitionTo(
                $order,
                $next,
                $event,
                [
                    ...($next === OrderStatus::Accepted ? ['accepted_at' => now()] : []),
                    ...($next === OrderStatus::Completed ? ['completed_at' => now()] : []),
                ],
            );

            $order->refresh();
            $order->dispatchEvents()->create(['dispatch_assignment_id' => $order->activeDispatchAssignment()?->id, 'actor_type' => User::class, 'actor_id' => $worker->id, 'event_type' => $event, 'from_status' => $from, 'to_status' => $next->value]);
        });
    }

    private function milestone(User $worker, Order $order, string $event, string $requiredEvent): void
    {
        $this->assertOwnership($worker, $order);
        $this->assertPaymentAllowsWorkerAction($order);
        if ($order->status !== OrderStatus::InProgress) throw ValidationException::withMessages(['status' => 'Start the order before recording delivery milestones.']);
        $this->requireEvent($order, $requiredEvent);
        if ($this->hasEvent($order, $event)) throw ValidationException::withMessages(['status' => 'This delivery milestone is already recorded.']);
        $order->events()->create(['actor_type' => User::class, 'actor_id' => $worker->id, 'event_type' => $event, 'from_status' => $order->status->value, 'to_status' => $order->status->value, 'created_at' => now()]);
        $order->dispatchEvents()->create(['dispatch_assignment_id' => $order->activeDispatchAssignment()?->id, 'actor_type' => User::class, 'actor_id' => $worker->id, 'event_type' => $event]);
    }

    private function assertPaymentAllowsWorkerAction(Order $order): void
    {
        $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;
        if (in_array($paymentStatus, ['failed', 'cancelled', 'canceled', 'refunded'], true)) {
            throw ValidationException::withMessages(['payment' => 'Worker action blocked: payment failed/cancelled and dispatcher/support review is required.']);
        }
    }

    private function hasEvent(Order $order, string $event): bool { return $order->events()->where('event_type', $event)->exists(); }
    private function requireEvent(Order $order, string $event): void
    {
        if (! $this->hasEvent($order, $event)) throw ValidationException::withMessages(['status' => 'Complete the previous delivery step first.']);
    }
}

<?php

namespace App\Services\Workers;

use App\Enums\OrderStatus;
use App\Models\{Order, User};
use App\Services\Orders\OrderEngine;
use App\Services\Orders\OrderOperationalCompletionService;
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


    public function executionState(User $worker, Order $order, array $proofEligibility = []): array
    {
        $this->assertOwnership($worker, $order);

        $events = $order->events()->pluck('event_type')->all();
        $has = fn (string $event): bool => in_array($event, $events, true);
        $status = $order->status;
        $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;
        if (in_array($paymentStatus, ['failed', 'cancelled', 'canceled', 'refunded'], true)) {
            $steps = [
                ['key' => 'payment-hold', 'label' => 'Payment failed/cancelled', 'complete' => false, 'available' => false, 'reason' => 'Payment failed/cancelled in UAT. Dispatcher/support review is required before any worker action.'],
            ];
            return [
                'state_label' => 'Payment hold',
                'steps' => $steps,
                'next_action' => $steps[0],
                'events' => $events,
                'assignment' => $order->activeDispatchAssignment(),
            ];
        }

        if (str_starts_with((string) $order->service_scenario_key, 'delivery.groceries')
            && in_array($status, [OrderStatus::Accepted, OrderStatus::InProgress], true)
            && $order->activeDispatchAssignment()?->status === 'accepted') {
            $items = $order->relationLoaded('items') ? $order->items : $order->items()->get();
            $allItemsHandled = $items->isNotEmpty() && $items->every(function ($item) {
                return in_array($item->metadata['scan_status'] ?? 'pending', ['found', 'missing', 'substituted'], true);
            });

            $steps = [
                ['key' => 'payment', 'label' => 'Payment reserved', 'complete' => in_array((string) ($order->payment_status?->value ?? $order->payment_status), ['reserved', 'paid'], true), 'available' => false],
                ['key' => 'assigned', 'label' => 'Assigned', 'complete' => true, 'available' => false],
                ['key' => 'accepted', 'label' => 'Accepted', 'complete' => true, 'available' => false],
                ['key' => 'shopping', 'label' => 'Open shopping list', 'complete' => $allItemsHandled, 'available' => ! $allItemsHandled, 'route' => null, 'reason' => 'Open the shopping list and handle every real item first.'],
                ['key' => 'completion-proof', 'label' => 'Submit completion proof', 'complete' => (bool) ($proofEligibility['submitted'] ?? false), 'available' => $allItemsHandled && (bool) ($proofEligibility['allowed'] ?? false), 'route' => 'worker.orders.completion-proof.submit', 'reason' => $allItemsHandled ? ($proofEligibility['reason'] ?? 'Submit proof after real completion.') : 'Handle shopping/receipt before proof.'],
            ];

            $next = collect($steps)->first(fn ($step) => $step['available'])
                ?? collect($steps)->first(fn ($step) => ! $step['complete']);

            return [
                'state_label' => $allItemsHandled ? 'Awaiting proof' : 'Shopping in progress',
                'steps' => $steps,
                'next_action' => $next ?: ['key' => 'shopping', 'label' => 'Open shopping list', 'available' => true, 'route' => null],
                'events' => $events,
                'assignment' => $order->activeDispatchAssignment(),
            ];
        }

        $steps = [
            ['key' => 'accept', 'label' => 'Accept assignment', 'event' => 'worker.accepted', 'route' => 'worker.orders.accept', 'complete' => $status !== OrderStatus::Submitted, 'available' => $status === OrderStatus::Submitted, 'reason' => $status === OrderStatus::Submitted ? null : 'Assignment is already accepted or no longer awaiting acceptance.'],
            ['key' => 'reject', 'label' => 'Reject assignment', 'event' => 'worker.rejected', 'route' => 'worker.orders.reject', 'complete' => false, 'available' => $status === OrderStatus::Submitted && $order->activeDispatchAssignment()?->status === 'assigned', 'reason' => 'Reject only if you cannot do this job. Dispatcher will reassign manually.'],
            ['key' => 'start', 'label' => 'Start job', 'event' => 'worker.started', 'route' => 'worker.orders.start', 'complete' => $status === OrderStatus::InProgress || $has('worker.started'), 'available' => $status === OrderStatus::Accepted, 'reason' => $status === OrderStatus::Accepted ? null : 'Accept the assignment before starting the job.'],
            ['key' => 'arrived-pickup', 'label' => 'Arrived at pickup', 'event' => 'worker.arrived_pickup', 'route' => 'worker.orders.arrived-pickup', 'complete' => $has('worker.arrived_pickup'), 'available' => $status === OrderStatus::InProgress && $has('worker.started') && ! $has('worker.arrived_pickup'), 'reason' => $has('worker.started') ? 'Pickup arrival is already recorded or the job is not in progress.' : 'Start the job before recording pickup arrival.'],
            ['key' => 'picked-up', 'label' => 'Confirm pickup', 'event' => 'worker.picked_up', 'route' => 'worker.orders.picked-up', 'complete' => $has('worker.picked_up'), 'available' => $status === OrderStatus::InProgress && $has('worker.arrived_pickup') && ! $has('worker.picked_up'), 'reason' => $has('worker.arrived_pickup') ? 'Pickup is already confirmed or the job is not in progress.' : 'Record arrival at pickup first.'],
            ['key' => 'arrived-dropoff', 'label' => 'Arrived at drop-off', 'event' => 'worker.arrived_dropoff', 'route' => 'worker.orders.arrived-dropoff', 'complete' => $has('worker.arrived_dropoff'), 'available' => $status === OrderStatus::InProgress && $has('worker.picked_up') && ! $has('worker.arrived_dropoff'), 'reason' => $has('worker.picked_up') ? 'Drop-off arrival is already recorded or the job is not in progress.' : 'Confirm pickup before recording drop-off arrival.'],
            ['key' => 'completion-proof', 'label' => 'Submit completion proof', 'event' => 'completion_proof.submitted', 'route' => 'worker.orders.completion-proof.submit', 'complete' => (bool) ($proofEligibility['submitted'] ?? false), 'available' => (bool) ($proofEligibility['allowed'] ?? false), 'reason' => $proofEligibility['reason'] ?? 'Complete the delivery steps before submitting proof.'],
        ];

        $next = collect($steps)->first(fn ($step) => $step['available'])
            ?? collect($steps)->first(fn ($step) => ! $step['complete']);

        return [
            'steps' => $steps,
            'next_action' => $next,
            'events' => $events,
            'assignment' => $order->activeDispatchAssignment(),
        ];
    }

    public function nextAction(Order $order): ?array
    {
        if (str_starts_with((string) $order->service_scenario_key, 'delivery.groceries')
            && in_array($order->status, [OrderStatus::Accepted, OrderStatus::InProgress], true)
            && $order->activeDispatchAssignment()?->status === 'accepted') {
            return ['key' => 'shopping', 'label' => 'Open shopping list'];
        }

        return match ($order->status) {
            OrderStatus::Submitted => ['key' => 'accept', 'label' => 'Accept assignment'],
            OrderStatus::Accepted => ['key' => 'start', 'label' => 'Start order'],
            OrderStatus::InProgress => ! $this->hasEvent($order, 'worker.arrived_pickup')
                ? ['key' => 'arrived-pickup', 'label' => 'Arrived at pickup']
                : (! $this->hasEvent($order, 'worker.picked_up')
                    ? ['key' => 'picked-up', 'label' => 'Confirm pickup']
                    : (! $this->hasEvent($order, 'worker.arrived_dropoff')
                        ? ['key' => 'arrived-dropoff', 'label' => 'Arrived at drop-off']
                        : ['key' => null, 'label' => 'Submit completion proof before final completion'])),
            default => null,
        };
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

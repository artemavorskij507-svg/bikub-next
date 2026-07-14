<?php

namespace App\Support\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Services\Orders\OrderHealthService;
use Illuminate\Support\Str;

/**
 * OrderTruth is the single, server-authoritative read model for one order's
 * lifecycle state. It unifies status/next-action derivations that previously
 * lived (and could drift) inside WorkerOrderWorkflowService, OrderBoard,
 * WorkerCockpitController and the manual-quote presenter.
 *
 * It NEVER mutates state and NEVER invents statuses: operational status comes
 * from the existing OrderStatus enum, payment status from PaymentStatus, quote
 * status from OrderPriceQuote, assignment from DispatchAssignment, proof from
 * OrderCompletionProof, and attention/risk reasons are delegated to the
 * existing OrderHealthService (not re-implemented).
 */
class OrderTruth
{
    /**
     * Payment states that hard-block any worker action until dispatcher/support
     * review. Mirrors the historic guard in WorkerOrderWorkflowService.
     */
    private const PAYMENT_HOLD_STATES = ['failed', 'cancelled', 'canceled', 'refunded'];

    /** @var array<int, string>|null */
    private ?array $eventTypes = null;

    public function __construct(private readonly Order $order) {}

    public static function for(Order $order): self
    {
        return new self($order);
    }

    public function order(): Order
    {
        return $this->order;
    }

    // --- Granular truth accessors -------------------------------------------------

    public function operationalStatus(): OrderStatus
    {
        return $this->order->status;
    }

    public function paymentStatus(): PaymentStatus
    {
        return $this->order->payment_status;
    }

    public function paymentStatusValue(): string
    {
        $status = $this->order->payment_status;

        return $status instanceof \BackedEnum ? $status->value : (string) $status;
    }

    public function isPaymentHold(): bool
    {
        return in_array($this->paymentStatusValue(), self::PAYMENT_HOLD_STATES, true);
    }

    public function latestQuote(): ?OrderPriceQuote
    {
        return $this->order->latestPriceQuote();
    }

    public function quoteStatus(): ?string
    {
        return $this->latestQuote()?->status;
    }

    public function assignment(): ?DispatchAssignment
    {
        return $this->order->activeDispatchAssignment();
    }

    public function assignmentStatus(): ?string
    {
        return $this->assignment()?->status;
    }

    public function isAssigned(): bool
    {
        return $this->assignment() !== null;
    }

    public function isAccepted(): bool
    {
        return $this->assignmentStatus() === 'accepted';
    }

    public function proofStatus(): string
    {
        return $this->order->completionProofs->sortByDesc('created_at')->first()?->status ?? 'not_submitted';
    }

    public function isGrocery(): bool
    {
        return Str::startsWith((string) $this->order->service_scenario_key, 'delivery.groceries');
    }

    /**
     * Attention/risk reasons. Delegated wholesale to OrderHealthService so its
     * logic is not duplicated here.
     *
     * @return array<int, array{severity: string, label: string, reason: string, action: string}>
     */
    public function attention(): array
    {
        return app(OrderHealthService::class)->evaluate($this->order);
    }

    /**
     * @return array<int, string>
     */
    private function eventTypes(): array
    {
        return $this->eventTypes ??= $this->order->events()->pluck('event_type')->all();
    }

    private function hasEvent(string $event): bool
    {
        return in_array($event, $this->eventTypes(), true);
    }

    // --- Grocery "all real items handled?" gate (shared by worker views) -----------

    public function groceryItemsHandled(): bool
    {
        $items = $this->order->relationLoaded('items') ? $this->order->items : $this->order->items()->get();

        return $items->isNotEmpty() && $items->every(function ($item) {
            return in_array($item->metadata['scan_status'] ?? 'pending', ['found', 'missing', 'substituted'], true);
        });
    }

    private function isGroceryShoppingPhase(): bool
    {
        return $this->isGrocery()
            && in_array($this->order->status, [OrderStatus::Accepted, OrderStatus::InProgress], true)
            && $this->assignmentStatus() === 'accepted';
    }

    // --- Unified worker next-action (was WorkerOrderWorkflowService::nextAction) ----

    /**
     * @return array<string, mixed>|null
     */
    public function workerNextAction(): ?array
    {
        if ($this->isGroceryShoppingPhase()) {
            return ['key' => 'shopping', 'label' => 'Open shopping list'];
        }

        return match ($this->order->status) {
            OrderStatus::Submitted => ['key' => 'accept', 'label' => 'Accept assignment'],
            OrderStatus::Accepted => ['key' => 'start', 'label' => 'Start order'],
            OrderStatus::InProgress => ! $this->hasEvent('worker.arrived_pickup')
                ? ['key' => 'arrived-pickup', 'label' => 'Arrived at pickup']
                : (! $this->hasEvent('worker.picked_up')
                    ? ['key' => 'picked-up', 'label' => 'Confirm pickup']
                    : (! $this->hasEvent('worker.arrived_dropoff')
                        ? ['key' => 'arrived-dropoff', 'label' => 'Arrived at drop-off']
                        : ['key' => null, 'label' => 'Submit completion proof before final completion'])),
            default => null,
        };
    }

    // --- Unified worker execution ladder (was ::executionState) ---------------------

    /**
     * The full worker step ladder. Callers are responsible for ownership
     * assertion BEFORE building this (preserved from the historic contract).
     *
     * @param  array<string, mixed>  $proofEligibility
     * @return array<string, mixed>
     */
    public function workerExecutionState(array $proofEligibility = []): array
    {
        $order = $this->order;
        $has = fn (string $event): bool => $this->hasEvent($event);
        $status = $order->status;

        if ($this->isPaymentHold()) {
            $steps = [
                ['key' => 'payment-hold', 'label' => 'Payment failed/cancelled', 'complete' => false, 'available' => false, 'reason' => 'Payment failed/cancelled in UAT. Dispatcher/support review is required before any worker action.'],
            ];

            return [
                'state_label' => 'Payment hold',
                'steps' => $steps,
                'next_action' => $steps[0],
                'events' => $this->eventTypes(),
                'assignment' => $this->assignment(),
            ];
        }

        if ($this->isGroceryShoppingPhase()) {
            $allItemsHandled = $this->groceryItemsHandled();

            $steps = [
                ['key' => 'payment', 'label' => 'Payment reserved', 'complete' => in_array($this->paymentStatusValue(), ['reserved', 'paid'], true), 'available' => false],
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
                'events' => $this->eventTypes(),
                'assignment' => $this->assignment(),
            ];
        }

        $steps = [
            ['key' => 'accept', 'label' => 'Accept assignment', 'event' => 'worker.accepted', 'route' => 'worker.orders.accept', 'complete' => $status !== OrderStatus::Submitted, 'available' => $status === OrderStatus::Submitted, 'reason' => $status === OrderStatus::Submitted ? null : 'Assignment is already accepted or no longer awaiting acceptance.'],
            ['key' => 'reject', 'label' => 'Reject assignment', 'event' => 'worker.rejected', 'route' => 'worker.orders.reject', 'complete' => false, 'available' => $status === OrderStatus::Submitted && $this->assignmentStatus() === 'assigned', 'reason' => 'Reject only if you cannot do this job. Dispatcher will reassign manually.'],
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
            'events' => $this->eventTypes(),
            'assignment' => $this->assignment(),
        ];
    }

    // --- Unified grocery lifecycle stepper (was WorkerCockpitController::groceryStepper)

    /**
     * @return array<int, array{label: string, complete: bool, current: bool}>|null
     */
    public function groceryStepper(): ?array
    {
        if (! $this->isGrocery()) {
            return null;
        }

        $orderStatus = $this->order->status?->value ?? (string) $this->order->status;
        $activeAssignment = $this->assignment();

        $steps = [
            ['label' => 'Payment reserved', 'complete' => in_array($this->paymentStatusValue(), ['reserved', 'paid'], true)],
            ['label' => 'Assigned', 'complete' => $this->order->dispatchAssignments->isNotEmpty()],
            ['label' => 'Accepted', 'complete' => $activeAssignment?->status === 'accepted' || $orderStatus === 'in_progress'],
            ['label' => 'Shopping', 'complete' => $orderStatus === 'in_progress'],
            ['label' => 'Receipt/proof', 'complete' => $this->order->completionProofs->isNotEmpty()],
            ['label' => 'Customer confirmation', 'complete' => false],
            ['label' => 'Capture later', 'complete' => false],
        ];

        $currentAssigned = false;
        foreach ($steps as &$step) {
            $step['current'] = ! $step['complete'] && ! $currentAssigned;
            if ($step['current']) {
                $currentAssigned = true;
            }
        }

        return $steps;
    }

    // --- Unified admin order-board bucketing (was OrderBoard) ------------------------

    /**
     * Returns true when this order belongs in the given admin order-board
     * column. Columns intentionally overlap (a fresh submitted order shows in
     * both "Submitted" and "Waiting Dispatch"), matching historic behavior.
     */
    public function matchesBoardColumn(string $column): bool
    {
        $status = $this->order->status->value;

        return match ($column) {
            'Submitted' => in_array($status, ['draft', 'submitted'], true),
            'Waiting Dispatch' => in_array($status, ['submitted', 'accepted'], true) && ! $this->isAssigned(),
            'Assigned' => $this->isAssigned() && $status !== 'in_progress',
            'In Progress' => $status === 'in_progress',
            'Completed' => $status === 'completed',
            'Cancelled' => $status === 'cancelled',
            default => false,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function boardColumns(): array
    {
        return ['Submitted', 'Waiting Dispatch', 'Assigned', 'In Progress', 'Completed', 'Cancelled'];
    }

    // --- Compact serialisable snapshot ---------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'order_id' => $this->order->id,
            'operational_status' => $this->operationalStatus()->value,
            'payment_status' => $this->paymentStatusValue(),
            'quote_status' => $this->quoteStatus(),
            'assignment_status' => $this->assignmentStatus(),
            'is_assigned' => $this->isAssigned(),
            'is_accepted' => $this->isAccepted(),
            'proof_status' => $this->proofStatus(),
            'payment_hold' => $this->isPaymentHold(),
            'worker_next_action' => $this->workerNextAction(),
            'attention' => $this->attention(),
        ];
    }
}

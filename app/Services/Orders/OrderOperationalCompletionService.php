<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Events\Orders\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\User;
use App\Notifications\Orders\OrderCompleted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrderOperationalCompletionService
{
    public function completeAsWorker(User $worker, Order $order): Order
    {
        return $this->complete($order, $worker, 'worker.completed', null, true);
    }

    public function completeAsAdmin(User $admin, Order $order, string $reason): Order
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Operational completion reason is required.']);
        }
        if (! $admin->can('admin.orders.manage') && ! $admin->can('admin.support.manage')) {
            abort(403);
        }

        return $this->complete($order, $admin, 'admin.operational_completion', $reason, false);
    }

    private function complete(Order $order, User $actor, string $eventType, ?string $note, bool $workerContext): Order
    {
        return DB::transaction(function () use ($order, $actor, $eventType, $note, $workerContext): Order {
            // Lock order first; assignment/proof are read only after this lock.
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($workerContext && ! $lockedOrder->dispatchAssignments()
                ->where('assigned_user_id', $actor->id)
                ->whereIn('status', ['assigned', 'accepted'])
                ->exists()) {
                throw ValidationException::withMessages(['order' => 'Worker is not assigned to this order.']);
            }

            if ($lockedOrder->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages(['status' => 'order_already_cancelled']);
            }
            if ($lockedOrder->status === OrderStatus::Completed) {
                // Actor authorization was validated above; idempotent retry writes nothing.
                return $lockedOrder->refresh();
            }
            if ($lockedOrder->status !== OrderStatus::InProgress) {
                throw ValidationException::withMessages(['status' => 'order_not_completable']);
            }

            $isGrocery = str_starts_with((string) $lockedOrder->service_scenario_key, 'delivery.groceries');
            $requiredEvent = $isGrocery ? 'worker.shopping_completed' : 'worker.arrived_dropoff';
            if (! $lockedOrder->events()->where('event_type', $requiredEvent)->exists()) {
                throw ValidationException::withMessages(['status' => $isGrocery ? 'shopping_prerequisite_required' : 'arrival_at_dropoff_required']);
            }

            $proof = OrderCompletionProof::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'submitted')
                ->latest('id')
                ->lockForUpdate()
                ->first();
            if (! $proof) {
                throw ValidationException::withMessages(['proof' => 'completion_proof_required']);
            }

            $from = $lockedOrder->status->value;
            $lockedOrder->update(['status' => OrderStatus::Completed, 'completed_at' => now()]);
            $lockedOrder->events()->create([
                'event_type' => $eventType,
                'from_status' => $from,
                'to_status' => OrderStatus::Completed->value,
                'note' => $note,
                'actor_type' => User::class,
                'actor_id' => $actor->id,
                'payload' => ['completion_proof_id' => $proof->id, 'actor_context' => $workerContext ? 'worker' : 'admin'],
            ]);

            // This service writes the Completed transition directly (not via
            // OrderEngine::recordEvent), so it fans out the same versioned
            // realtime event + customer notification here — after commit only.
            DB::afterCommit(function () use ($lockedOrder, $from): void {
                event(OrderStatusChanged::fromOrder($lockedOrder, $from, OrderStatus::Completed->value));
                $lockedOrder->customer?->notify(new OrderCompleted($lockedOrder));
            });

            return $lockedOrder->refresh();
        });
    }
}

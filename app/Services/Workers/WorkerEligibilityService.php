<?php

namespace App\Services\Workers;

use App\Enums\OrderStatus;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class WorkerEligibilityService
{
    public function eligibleForScenario(ServiceScenario $scenario): Collection
    {
        return User::with(['workerProfile', 'workerAvailability'])->get()
            ->filter(fn (User $user) => $this->userIsEligibleForScenario($user, $scenario))->values();
    }

    public function eligibleForOrder(Order $order): Collection
    {
        return $order->scenario ? $this->eligibleForScenario($order->scenario) : new Collection();
    }

    public function userIsEligible(User $user, Order $order): bool
    {
        return $order->scenario && $this->userIsEligibleForScenario($user, $order->scenario);
    }

    /**
     * E3.2C: a worker already holding an active assignment (assigned or
     * accepted, on ANY order — not just this one) must not be eligible for a
     * new manual dispatch. Narvik MVP is one active job per worker; no
     * multi-job mode exists yet. Uses the existing DispatchAssignment status
     * values, the same ones Order::activeDispatchAssignment() already keys
     * off — no new status was introduced.
     */
    public function hasActiveJob(User $user): bool
    {
        return DispatchAssignment::query()
            ->where('assigned_user_id', $user->id)
            ->active()
            ->whereHas('order', fn ($query) => $query->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value]))
            ->exists();
    }

    private function userIsEligibleForScenario(User $user, ServiceScenario $scenario): bool
    {
        if (! $user->isEligibleWorker()) return false;
        if ($this->hasActiveJob($user)) return false;
        $key = $scenario->scenario_key;
        $capability = match (true) {
            str_starts_with($key, 'delivery.'), $key === 'classifieds.delivery' => 'can_deliver',
            str_starts_with($key, 'moving.') => 'can_move',
            str_starts_with($key, 'eco.') => 'can_handle_eco',
            str_starts_with($key, 'handyman.') => 'can_do_handyman',
            str_starts_with($key, 'tow.'), str_starts_with($key, 'roadside.') => 'can_tow',
            str_starts_with($key, 'personal-task.') => 'can_run_errands',
            default => null,
        };
        return $capability && (bool) $user->workerProfile->{$capability};
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Jobs\Rewards\CreateCompletedOrderRewardGrant;
use App\Models\Order;
use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardProgramPolicyVersion;
use App\Services\Rewards\CustomerRewardCapabilityResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class ReconcileMissingCompletedOrderRewardGrants extends Command
{
    protected $signature = 'rewards:reconcile-missing-completed-order-grants {--limit=100}';

    protected $description = 'Re-dispatch bounded durable jobs for accepted completed orders missing a reward grant.';

    public function handle(CustomerRewardCapabilityResolver $availability): int
    {
        $limit = max(1, min(1000, (int) $this->option('limit')));
        $resolved = $availability->resolve();
        $earningLive = ($resolved['capabilities']['activation_enabled'] ?? false) === true
            && ($resolved['capabilities']['order_points_enabled'] ?? false) === true;

        if (! $earningLive) {
            $this->info('Rewards grant reconciliation is inactive.');

            return self::SUCCESS;
        }

        $policy = RewardProgramPolicyVersion::query()
            ->where('state', 'active')
            ->whereNotNull('effective_from')
            ->where('effective_from', '<=', now())
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
        if (! $policy instanceof RewardProgramPolicyVersion) {
            $this->info('Rewards grant reconciliation is inactive.');

            return self::SUCCESS;
        }
        $effectiveFrom = $policy->effective_from;

        $grantTable = (new RewardCompletedOrderGrant())->getTable();
        $candidateQuery = static fn () => Order::query()
            ->select(['orders.id', 'orders.customer_id'])
            ->where('orders.status', OrderStatus::Completed->value)
            ->whereNotNull('orders.customer_id')
            ->whereHas('completionProofs', static fn ($query) => $query
                ->where('status', 'accepted')
                ->whereNotNull('accepted_at')
                ->where('accepted_at', '>=', $effectiveFrom))
            ->whereNotExists(static fn ($query) => $query
                ->selectRaw('1')
                ->from($grantTable)
                ->whereColumn($grantTable.'.order_id', 'orders.id'));

        $cursorKey = 'rewards:grant-reconciliation:policy:'.$policy->id.':last-order-id';
        $cursor = max(0, (int) Cache::get($cursorKey, 0));
        $orders = $candidateQuery()
            ->where('orders.id', '>', $cursor)
            ->orderBy('orders.id')
            ->limit($limit)
            ->get();

        if ($orders->isEmpty() && $cursor > 0) {
            Cache::forget($cursorKey);
            $orders = $candidateQuery()
                ->orderBy('orders.id')
                ->limit($limit)
                ->get();
        }

        foreach ($orders as $order) {
            CreateCompletedOrderRewardGrant::dispatch((int) $order->id, (int) $order->customer_id);
            Cache::put($cursorKey, (int) $order->id, now()->addDays(30));
        }

        $this->info(sprintf('Rewards grant reconciliation dispatched=%d limit=%d', $orders->count(), $limit));

        return self::SUCCESS;
    }
}

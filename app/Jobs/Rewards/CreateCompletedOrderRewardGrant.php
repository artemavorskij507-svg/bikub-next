<?php

declare(strict_types=1);

namespace App\Jobs\Rewards;

use App\Models\Order;
use App\Models\User;
use App\Services\Rewards\CompletedOrderGrantService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

final class CreateCompletedOrderRewardGrant implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public int $maxExceptions = 3;

    public int $timeout = 60;


    public function __construct(
        public readonly int $orderId,
        public readonly int $customerId,
    ) {
        $this->onConnection('database');
        $this->onQueue('rewards');
    }

    public function backoff(): array
    {
        return [10, 30, 120, 300];
    }

    public function uniqueId(): string
    {
        return 'rewards:v1:completed-order:'.$this->orderId;
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping($this->uniqueId()))
                ->releaseAfter(10)
                ->expireAfter(90),
        ];
    }

    public function handle(CompletedOrderGrantService $grants): void
    {
        $order = Order::query()->find($this->orderId);
        $customer = User::query()->find($this->customerId);

        if (! $order || ! $customer || (int) $order->customer_id !== (int) $customer->id) {
            Log::warning('Completed-order reward job has invalid ownership.', [
                'order_id' => $this->orderId,
                'customer_id' => $this->customerId,
            ]);

            return;
        }

        $result = $grants->createPendingGrant($order, $customer);

        if (($result['ok'] ?? false) !== true) {
            $reason = (string) ($result['reason'] ?? 'unknown');
            $terminalReasons = [
                'order_missing',
                'customer_missing',
                'order_not_completed',
                'completion_proof_not_accepted',
                'completion_disputed',
                'trusted_snapshot_missing',
                'below_minimum_order',
                'zero_points',
            ];
            $retryable = ! in_array($reason, $terminalReasons, true);

            Log::notice('Completed-order reward grant skipped.', [
                'order_id' => $this->orderId,
                'reason' => $reason,
                'retryable' => $retryable,
            ]);

            if ($retryable) {
                throw new \RuntimeException('Completed-order reward grant temporarily unavailable: '.$reason);
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Completed-order reward job exhausted retries.', [
            'queue' => 'rewards',
            'order_id' => $this->orderId,
            'customer_id' => $this->customerId,
            'exception_class' => $exception?->getMessage() ? $exception::class : null,
        ]);
    }
}

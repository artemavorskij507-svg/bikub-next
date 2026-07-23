<?php

declare(strict_types=1);

namespace App\Jobs\Rewards;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Transport safety shared by Rewards lifecycle jobs.
 *
 * Laravel owns retry accounting and inserts exhausted jobs into failed_jobs;
 * failed() emits structured telemetry only and deliberately does not swallow,
 * delete, release, retry, or duplicate the framework dead-letter record.
 */
abstract class RewardGrantLifecycleJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public const QUEUE = 'rewards';

    public int $tries = 5;
    public int $maxExceptions = 3;
    public int $timeout = 60;
    public int $uniqueFor = 120;
    public bool $failOnTimeout = true;

    public function __construct(public readonly int $grantId)
    {
        $this->onQueue(self::QUEUE);
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 30, 120, 300];
    }

    public function uniqueId(): string
    {
        return $this->identity();
    }

    public function overlapKey(): string
    {
        return $this->identity();
    }

    /** @return list<WithoutOverlapping> */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping($this->overlapKey()))
                ->releaseAfter(30)
                ->expireAfter(90),
        ];
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Rewards queue job exhausted retries', [
            'queue' => self::QUEUE,
            'job' => static::class,
            'transition' => $this->transition(),
            'grant_id' => $this->grantId,
            'unique_id' => $this->uniqueId(),
            'exception_class' => $exception !== null ? $exception::class : null,
            'exception_message' => $exception?->getMessage(),
        ]);
    }

    final protected function identity(): string
    {
        return 'rewards:v1:grant:'.$this->grantId.':'.$this->transition();
    }

    abstract protected function transition(): string;
}

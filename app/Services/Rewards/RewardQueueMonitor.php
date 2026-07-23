<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use Illuminate\Support\Facades\DB;

/** Read-only database-queue/dead-letter health snapshot for Rewards. */
final class RewardQueueMonitor
{
    /** @return array{queued:int,reserved:int,failed:int} */
    public function counts(): array
    {
        $jobsTable = (string) config('queue.connections.database.table', 'jobs');
        $failedTable = (string) config('queue.failed.table', 'failed_jobs');

        return [
            'queued' => DB::table($jobsTable)->where('queue', 'rewards')->whereNull('reserved_at')->count(),
            'reserved' => DB::table($jobsTable)->where('queue', 'rewards')->whereNotNull('reserved_at')->count(),
            'failed' => DB::table($failedTable)->where('queue', 'rewards')->count(),
        ];
    }
}

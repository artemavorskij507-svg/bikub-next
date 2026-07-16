<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UatCleanupUsersCommand extends Command
{
    protected $signature = 'uat:cleanup-users
        {--selector= : Exact fixture email required; wildcard selectors are refused}
        {--execute : Delete candidates; omitted means dry run}
        {--confirm-production : Required with --execute in production}
        {--max=25 : Maximum candidates permitted for an execute run}';

    protected $description = 'Safely report or remove explicitly marked UAT fixture users only.';

    public function handle(): int
    {
        $selector = $this->option('selector');
        if (! is_string($selector) || trim($selector) === '' || str_contains($selector, '%') || str_contains($selector, '_')) {
            $this->error('Selector must be a non-empty exact email without wildcard characters.');
            return self::FAILURE;
        }

        $max = filter_var($this->option('max'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($max === false) {
            $this->error('Maximum candidate threshold must be a positive integer.');
            return self::FAILURE;
        }

        if ($this->option('execute') && app()->environment('production') && ! $this->option('confirm-production')) {
            $this->error('Refusing production execution without --confirm-production.');
            return self::FAILURE;
        }

        $ids = $this->candidateQuery($selector)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->line('Candidate IDs: '.(count($ids) ? implode(',', $ids) : '(none)'));
        $this->line('Candidate count: '.count($ids));

        if (! $this->option('execute')) {
            $this->info('Dry run: no users were deleted.');
            $this->audit('dry_run', $selector, $ids);
            return self::SUCCESS;
        }

        if (count($ids) > $max) {
            $this->error("Refusing execution: candidate count exceeds maximum threshold of {$max}.");
            $this->audit('threshold_refused', $selector, $ids);
            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($selector, $ids): void {
                $verifiedIds = $this->candidateQuery($selector)->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->all();
                if ($verifiedIds !== $ids) {
                    throw new \RuntimeException('Candidate set changed during execution; transaction rolled back.');
                }

                foreach ($verifiedIds as $id) {
                    if ($this->hasProtectedRecords($id)) {
                        throw new \RuntimeException("Candidate {$id} has protected operational records; transaction rolled back.");
                    }

                    User::query()->whereKey($id)->delete();
                }
            });
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            $this->audit('execution_rolled_back', $selector, $ids, ['error' => $exception->getMessage()]);
            return self::FAILURE;
        }

        $this->info('Deleted '.count($ids).' explicitly marked fixture user(s).');
        $this->audit('executed', $selector, $ids);
        return self::SUCCESS;
    }

    private function candidateQuery(string $selector)
    {
        return User::query()
            ->where('email', $selector)
            ->where('is_test_fixture', true)
            ->whereKeyNot(2)
            ->whereDoesntHave('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin', 'owner']));
    }

    private function hasProtectedRecords(int $userId): bool
    {
        $references = [
            'orders' => ['customer_id', 'worker_id'],
            'support_tickets' => ['customer_id', 'created_by_id', 'assigned_to_id', 'resolved_by_id'],
            'payment_records' => ['customer_id', 'requested_by_id', 'captured_by_id', 'refunded_by_id'],
            'payment_events' => ['actor_id'],
            'notifications' => ['notifiable_id'],
        ];

        foreach ($references as $table => $columns) {
            if (! \Illuminate\Support\Facades\Schema::hasTable($table)) {
                continue;
            }

            $available = \Illuminate\Support\Facades\Schema::getColumnListing($table);
            foreach ($columns as $column) {
                if (in_array($column, $available, true) && DB::table($table)->where($column, $userId)->exists()) {
                    return true;
                }
            }
        }

        return false;
    }

    private function audit(string $event, string $selector, array $ids, array $extra = []): void
    {
        Log::info('uat_cleanup_users', array_merge([
            'event' => $event,
            'selector' => $selector,
            'candidate_ids' => $ids,
            'candidate_count' => count($ids),
            'executed' => $this->option('execute'),
        ], $extra));
    }
}

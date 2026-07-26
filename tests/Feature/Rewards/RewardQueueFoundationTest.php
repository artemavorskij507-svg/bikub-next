<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Jobs\Rewards\CreateCompletedOrderRewardGrant;
use App\Jobs\Rewards\ProcessRewardGrantExpiry;
use App\Jobs\Rewards\ProcessRewardGrantMaturity;
use App\Services\Rewards\RewardGrantLifecycleService;
use App\Services\Rewards\RewardQueueExecutionGate;
use App\Services\Rewards\RewardQueueMonitor;
use App\Support\Rewards\RewardsScheduleDefinition;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

final class RewardQueueFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_jobs_are_isolated_on_rewards_queue_with_deterministic_unique_and_overlap_identity(): void
    {
        foreach ([new ProcessRewardGrantMaturity(41), new ProcessRewardGrantExpiry(41)] as $job) {
            $jobClass = $job::class;
            $this->assertInstanceOf(ShouldBeUnique::class, $job);
            $this->assertSame('rewards', $job->queue);
            $this->assertSame($job->uniqueId(), (new $jobClass(41))->uniqueId());
            $this->assertNotSame($job->uniqueId(), (new $jobClass(42))->uniqueId());
            $middleware = $job->middleware();
            $this->assertCount(1, $middleware);
            $this->assertInstanceOf(WithoutOverlapping::class, $middleware[0]);
            $this->assertSame($job->overlapKey(), $middleware[0]->key);
        }

        $this->assertNotSame((new ProcessRewardGrantMaturity(41))->uniqueId(), (new ProcessRewardGrantExpiry(41))->uniqueId());
    }

    public function test_completed_order_handoff_job_is_transactional_overlap_protected_and_bounded(): void
    {
        $job = new CreateCompletedOrderRewardGrant(41, 7);

        $this->assertNotInstanceOf(ShouldBeUnique::class, $job);
        $this->assertSame('database', $job->connection);
        $this->assertSame('rewards', $job->queue);
        $this->assertSame('rewards:v1:completed-order:41', $job->uniqueId());
        $this->assertNotSame($job->uniqueId(), (new CreateCompletedOrderRewardGrant(42, 7))->uniqueId());
        $this->assertSame(5, $job->tries);
        $this->assertSame(3, $job->maxExceptions);
        $this->assertSame(60, $job->timeout);
        $this->assertSame([10, 30, 120, 300], $job->backoff());
        $this->assertInstanceOf(WithoutOverlapping::class, $job->middleware()[0]);
    }

    public function test_transaction_rollback_does_not_suppress_the_next_committed_handoff(): void
    {
        try {
            DB::transaction(function (): void {
                CreateCompletedOrderRewardGrant::dispatch(501, 71)->beforeCommit();
                throw new RuntimeException('force rollback');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('force rollback', $exception->getMessage());
        }

        $this->assertSame(0, DB::table('jobs')->where('queue', 'rewards')->count());

        DB::transaction(static function (): void {
            CreateCompletedOrderRewardGrant::dispatch(501, 71)->beforeCommit();
        });

        $this->assertSame(1, DB::table('jobs')->where('queue', 'rewards')->count());
    }

    public function test_execution_time_gate_blocks_lifecycle_and_economic_writes(): void
    {
        $before = $this->economicCounts();
        $gate = $this->mock(RewardQueueExecutionGate::class);
        $gate->shouldReceive('allows')->once()->with(77, 'pending_maturity')->andReturnFalse();
        $lifecycle = $this->app->make(RewardGrantLifecycleService::class);

        (new ProcessRewardGrantMaturity(77))->handle($gate, $lifecycle);

        $this->assertSame($before, $this->economicCounts());
    }

    public function test_expiry_rechecks_gate_at_execution_before_lifecycle(): void
    {
        $gate = $this->mock(RewardQueueExecutionGate::class);
        $gate->shouldReceive('allows')->once()->with(88, 'expiry_accounting')->andReturnFalse();
        $lifecycle = $this->app->make(RewardGrantLifecycleService::class);

        (new ProcessRewardGrantExpiry(88))->handle($gate, $lifecycle);
    }

    public function test_retry_configuration_is_bounded_and_terminal_failure_is_structurally_logged(): void
    {
        foreach ([new ProcessRewardGrantMaturity(9), new ProcessRewardGrantExpiry(9)] as $job) {
            $this->assertSame(5, $job->tries);
            $this->assertSame(3, $job->maxExceptions);
            $this->assertSame(60, $job->timeout);
            $this->assertSame([10, 30, 120, 300], $job->backoff());
        }

        $gate = $this->mock(RewardQueueExecutionGate::class);
        $gate->shouldReceive('allows')->once()->andReturnTrue();
        $lifecycle = $this->app->make(RewardGrantLifecycleService::class);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new ProcessRewardGrantMaturity(9))->handle($gate, $lifecycle);
    }

    public function test_failed_hook_logs_context_and_leaves_dead_letter_persistence_to_laravel(): void
    {
        Log::shouldReceive('error')->once()->withArgs(fn (string $message, array $context): bool =>
            $message === 'Rewards queue job exhausted retries'
            && $context['queue'] === 'rewards'
            && $context['transition'] === 'maturity'
            && $context['grant_id'] === 13
            && $context['exception_class'] === RuntimeException::class
            && $context['exception_message'] === 'terminal'
        );

        (new ProcessRewardGrantMaturity(13))->failed(new RuntimeException('terminal'));

        $this->assertTrue(is_subclass_of(ProcessRewardGrantMaturity::class, \Illuminate\Contracts\Queue\ShouldQueue::class));
    }

    public function test_rewards_lifecycle_dispatcher_is_registered_every_minute(): void
    {
        Queue::fake();

        $entries = RewardsScheduleDefinition::entries();

        $this->assertSame([
            ['transition' => 'maturity', 'cadence' => '* * * * *', 'queue' => 'rewards', 'job' => ProcessRewardGrantMaturity::class],
            ['transition' => 'expiry', 'cadence' => '* * * * *', 'queue' => 'rewards', 'job' => ProcessRewardGrantExpiry::class],
        ], $entries);
        Queue::assertNothingPushed();

        $contents = file_get_contents(base_path('routes/console.php'));
        $this->assertIsString($contents);
        $this->assertStringContainsString("Schedule::command('rewards:dispatch-due-lifecycle --limit=500')", $contents);
        $this->assertStringContainsString('->everyMinute()', $contents);
        $this->assertStringContainsString('->onOneServer()', $contents);
        $this->assertStringContainsString('->withoutOverlapping(5)', $contents);
    }

    public function test_dispatcher_fails_closed_without_live_customer_availability(): void
    {
        Queue::fake();

        $this->artisan('rewards:dispatch-due-lifecycle --limit=25')
            ->expectsOutputToContain('earning_live=no maturity=0 expiry=0')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_monitor_reports_only_rewards_queued_reserved_and_failed_rows(): void
    {
        DB::table('jobs')->insert([
            ['queue' => 'rewards', 'payload' => '{}', 'attempts' => 0, 'reserved_at' => null, 'available_at' => now()->timestamp, 'created_at' => now()->timestamp],
            ['queue' => 'rewards', 'payload' => '{}', 'attempts' => 1, 'reserved_at' => now()->timestamp, 'available_at' => now()->timestamp, 'created_at' => now()->timestamp],
            ['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'reserved_at' => null, 'available_at' => now()->timestamp, 'created_at' => now()->timestamp],
        ]);
        DB::table('failed_jobs')->insert([
            ['uuid' => fake()->uuid(), 'connection' => 'database', 'queue' => 'rewards', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()],
            ['uuid' => fake()->uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()],
        ]);

        $this->assertSame(['queued' => 1, 'reserved' => 1, 'failed' => 1], app(RewardQueueMonitor::class)->counts());
    }

    /** @return array<string,int> */
    private function economicCounts(): array
    {
        return [
            'balances' => DB::table('reward_loyalty_balances')->count(),
            'ledgers' => DB::table('reward_point_ledger')->count(),
            'grants' => DB::table('reward_completed_order_grants')->count(),
            'redemptions' => DB::table('reward_point_redemptions')->count(),
        ];
    }

}

<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\RewardPilotParticipant;
use App\Models\RewardProgramMonthlyBudget;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\RewardSafetyEvent;
use App\Models\RewardUserMonthlyEarningCounter;
use App\Services\Rewards\RewardPilotCohortService;
use App\Services\Rewards\RewardSafetyStateService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Real PostgreSQL external-process coverage for reward safety serialization.
 *
 * This suite owns the isolated bikube_test database while it runs. Do not run
 * it in parallel with any suite that uses migrate:fresh on the same database.
 */
#[Group('pg')]
#[Group('reward-safety-concurrency')]
final class RewardSafetyConcurrencyTest extends TestCase
{
    /** @var list<string> */
    private array $barrierFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('testing', app()->environment(), 'Concurrency tests require APP_ENV=testing.');
        $this->assertSame('pgsql', DB::getDriverName(), 'Concurrency tests require the pgsql connection.');
        $this->assertSame('bikube_test', DB::connection()->getDatabaseName(), 'Concurrency tests may only use bikube_test.');

        $this->artisan('migrate:fresh', ['--database' => 'pgsql', '--force' => true])->assertSuccessful();
    }

    protected function tearDown(): void
    {
        foreach ($this->barrierFiles as $file) {
            @unlink($file);
        }

        if (DB::getDriverName() === 'pgsql' && DB::connection()->getDatabaseName() === 'bikube_test') {
            $this->artisan('migrate:fresh', ['--database' => 'pgsql', '--force' => true])->run();
        }

        parent::tearDown();
    }

    public function test_two_earnings_racing_at_monthly_budget_boundary_do_not_overshoot(): void
    {
        [$policy, $owner] = $this->safetyFixture(budgetOre: 50, userCapPoints: 1000, cohortLimit: 2);
        [$first, $second] = [$this->newUser(), $this->newUser()];
        $cohort = app(RewardPilotCohortService::class);
        $this->assertTrue($cohort->approve($policy, $first, $owner, 'fixture', 'cohort-1')['ok']);
        $this->assertTrue($cohort->approve($policy, $second, $owner, 'fixture', 'cohort-2')['ok']);

        $results = $this->race([
            ['reserve', $policy->id, $first->id, 100, 91001, 0],
            ['reserve', $policy->id, $second->id, 100, 91002, 0],
        ]);

        $this->assertRaceOutcomes($results, 1, 'monthly_budget_exceeded');
        $budget = RewardProgramMonthlyBudget::sole();
        $this->assertSame(50, (int) $budget->liability_ore_used);
        $this->assertSame(100, (int) $budget->points_issued);
        $this->assertSame(1, (int) $budget->grants_issued);
        $this->assertSame(1, RewardProgramMonthlyBudget::count());
        $this->assertSame(2, RewardUserMonthlyEarningCounter::count());
        $this->assertSame(100, (int) RewardUserMonthlyEarningCounter::sum('points_issued'));
        $this->assertSame(1, RewardSafetyEvent::where('event_type', 'earning_safety_reserved')->count());
        $this->assertSame(1, RewardSafetyEvent::where('reason_code', 'monthly_budget_exceeded')->count());
    }

    public function test_same_user_earnings_racing_at_cap_do_not_overshoot(): void
    {
        [$policy, $owner] = $this->safetyFixture(budgetOre: 1000, userCapPoints: 100, cohortLimit: 1);
        $participant = $this->newUser();
        $this->assertTrue(app(RewardPilotCohortService::class)->approve($policy, $participant, $owner, 'fixture', 'cohort-user')['ok']);

        $results = $this->race([
            ['reserve', $policy->id, $participant->id, 100, 92001, 0],
            ['reserve', $policy->id, $participant->id, 100, 92002, 0],
        ]);

        $this->assertRaceOutcomes($results, 1, 'per_user_monthly_earning_cap_exceeded');
        $counter = RewardUserMonthlyEarningCounter::sole();
        $this->assertSame(100, (int) $counter->points_issued);
        $this->assertSame(1, (int) $counter->grants_issued);
        $this->assertSame(1, RewardUserMonthlyEarningCounter::count());
        $this->assertSame(50, (int) RewardProgramMonthlyBudget::value('liability_ore_used'));
        $this->assertSame(1, RewardSafetyEvent::where('event_type', 'earning_safety_reserved')->count());
        $this->assertSame(1, RewardSafetyEvent::where('reason_code', 'per_user_monthly_earning_cap_exceeded')->count());
    }

    public function test_two_owner_approvals_racing_for_final_cohort_slot_do_not_overshoot(): void
    {
        [$policy, $owner] = $this->safetyFixture(budgetOre: 1000, userCapPoints: 1000, cohortLimit: 1);
        [$first, $second] = [$this->newUser(), $this->newUser()];

        $results = $this->race([
            ['approve', $policy->id, $first->id, $owner->id, 'cohort-race-1', 0],
            ['approve', $policy->id, $second->id, $owner->id, 'cohort-race-2', 0],
        ]);

        $this->assertRaceOutcomes($results, 1, 'pilot_participant_limit_exceeded');
        $this->assertSame(1, RewardPilotParticipant::where('state', 'approved')->count());
        $this->assertSame(1, RewardPilotParticipant::count());
        $this->assertSame(1, RewardSafetyEvent::where('event_type', 'cohort_participant_approved')->count());
        $this->assertSame(1, RewardSafetyEvent::where('reason_code', 'pilot_participant_limit_exceeded')->count());
    }

    public function test_kill_switch_engagement_serializes_before_new_earning(): void
    {
        [$policy, $owner] = $this->safetyFixture(budgetOre: 1000, userCapPoints: 1000, cohortLimit: 1);
        $participant = $this->newUser();
        $this->assertTrue(app(RewardPilotCohortService::class)->approve($policy, $participant, $owner, 'fixture', 'cohort-kill-earning')['ok']);

        $results = $this->race([
            ['engage', $policy->id, $owner->id, 'kill-new-earning', 0],
            ['reserve', $policy->id, $participant->id, 100, 93001, 150],
        ]);

        $this->assertTrue($results[0]['ok'], $this->formatResults($results));
        $this->assertFalse($results[1]['ok'], $this->formatResults($results));
        $this->assertSame('kill_switch_engaged', $results[1]['reason']);
        $state = RewardProgramSafetyState::sole();
        $this->assertTrue($state->kill_switch_engaged);
        $this->assertSame(3, (int) $state->generation);
        $this->assertSame(0, RewardProgramMonthlyBudget::count());
        $this->assertSame(0, RewardUserMonthlyEarningCounter::count());
        $this->assertSame(0, RewardSafetyEvent::where('event_type', 'earning_safety_reserved')->count());
        $this->assertSame(1, RewardSafetyEvent::where('operation', 'new_earnings')->where('reason_code', 'kill_switch_engaged')->count());
        $this->assertSame(1, RewardSafetyEvent::where('event_type', 'kill_switch_engaged')->count());
    }

    public function test_kill_switch_engagement_serializes_before_pending_maturity_gate(): void
    {
        [$policy, $owner] = $this->safetyFixture(budgetOre: 1000, userCapPoints: 1000, cohortLimit: 1);

        $results = $this->race([
            ['engage', $policy->id, $owner->id, 'kill-pending-maturity', 0],
            ['check', $policy->id, 'pending_maturity', 150],
        ]);

        $this->assertTrue($results[0]['ok'], $this->formatResults($results));
        $this->assertFalse($results[1]['ok'], $this->formatResults($results));
        $this->assertSame('kill_switch_engaged', $results[1]['reason']);
        $state = RewardProgramSafetyState::sole();
        $this->assertTrue($state->kill_switch_engaged);
        $this->assertSame(3, (int) $state->generation);
        $this->assertSame(1, RewardSafetyEvent::where('operation', 'pending_maturity')->where('reason_code', 'kill_switch_engaged')->count());
        $this->assertSame(1, RewardSafetyEvent::where('event_type', 'kill_switch_engaged')->count());
    }

    /** @return array{0:RewardProgramPolicyVersion,1:object} */
    private function safetyFixture(int $budgetOre, int $userCapPoints, int $cohortLimit): array
    {
        $owner = $this->newUser();
        Permission::findOrCreate('rewards.approve', 'web');
        Role::findOrCreate('owner', 'web')->givePermissionTo('rewards.approve');
        $owner->assignRole('owner');

        $policy = RewardProgramPolicyVersion::create([
            'version' => 1,
            'rules' => $this->rules($budgetOre, $userCapPoints, $cohortLimit),
            'created_by' => $owner->id,
            'creation_reason' => 'safety concurrency fixture',
        ]);
        $states = app(RewardSafetyStateService::class);
        $states->initialize($policy, $owner, 'safe_default', 'fixture-init');
        $states->setKillSwitch($policy, $owner, false, 'concurrency_window', 'fixture-off');

        return [$policy, $owner];
    }

    private function newUser(): object
    {
        $userClass = 'App\\Models\\User';

        return $userClass::factory()->create();
    }

    /** @return array<string,mixed> */
    private function rules(int $budgetOre, int $userCapPoints, int $cohortLimit): array
    {
        return [
            'program_enabled' => true, 'earning_enabled' => true,
            'redemption_enabled' => false, 'referrals_enabled' => false,
            'points_per_nok' => 1, 'points_per_completed_order' => 20,
            'minimum_order_ore' => 0, 'pending_days' => 14,
            'expiry_days' => 365, 'expiring_window_days' => 30,
            'points_per_nok_redemption' => 200, 'maximum_redemption_percent' => 10,
            'earning_reversal_mode' => 'block', 'max_reward_debt_points' => 0,
            'block_redemption_while_in_debt' => true,
            'program_budget_monthly_ore' => $budgetOre,
            'safety' => [
                'budget_timezone' => 'Europe/Oslo', 'budget_liability_rounding' => 'ceil',
                'per_user_monthly_earning_cap_points' => $userCapPoints,
                'pilot_cohort_enforced' => true, 'pilot_participant_limit' => $cohortLimit,
                'initial_kill_switch_engaged' => true,
                'reversal_releases_budget' => false, 'reversal_releases_user_cap' => false,
                'kill_switch' => [
                    'new_earnings' => 'block', 'pending_maturity' => 'block',
                    'new_redemption_reservations' => 'block',
                    'reserved_redemption_release' => 'allow', 'reserved_redemption_spend' => 'allow',
                    'reversal_accounting' => 'allow', 'expiry_accounting' => 'allow',
                ],
            ],
            'referrals' => [
                'referrer_points' => 0, 'referred_customer_points' => 0,
                'qualification_order_count' => 1, 'minimum_qualifying_order_ore' => 0,
                'monthly_referrer_reward_cap_points' => 1,
                'reward_delay_days' => 30, 'reverse_rewards_on_refund' => true,
            ],
        ];
    }

    /** @param list<list<int|string>> $commands @return list<array<string,mixed>> */
    private function race(array $commands): array
    {
        $token = bin2hex(random_bytes(8));
        $start = sys_get_temp_dir().'/reward-safety-'.$token.'.start';
        $this->barrierFiles[] = $start;
        $workers = [];

        foreach ($commands as $index => $arguments) {
            $ready = sys_get_temp_dir().'/reward-safety-'.$token.'.ready-'.$index;
            $this->barrierFiles[] = $ready;
            $workers[] = $this->spawnWorker($start, $ready, $arguments);
        }

        $deadline = microtime(true) + 10;
        do {
            $allReady = true;
            foreach ($this->barrierFiles as $file) {
                if (str_contains($file, '.ready-') && ! is_file($file)) {
                    $allReady = false;
                }
            }
            if (! $allReady) {
                usleep(10_000);
            }
        } while (! $allReady && microtime(true) < $deadline);
        $this->assertTrue($allReady, 'Workers did not reach the external-process start barrier.');
        touch($start);

        return array_map(fn (array $worker): array => $this->drainWorker($worker), $workers);
    }

    /** @param list<int|string> $arguments @return array{0:resource,1:array<int,resource>,2:string} */
    private function spawnWorker(string $start, string $ready, array $arguments): array
    {
        $parts = array_merge([$start, $ready], array_map(static fn ($value): string => (string) $value, $arguments));
        $command = 'php '.escapeshellarg(base_path('tests/Feature/Rewards/reward_safety_concurrency_worker.php'));
        foreach ($parts as $part) {
            $command .= ' '.escapeshellarg($part);
        }
        $pipes = [];
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
        $this->assertIsResource($process, 'Failed to start reward safety worker.');
        fclose($pipes[0]);

        return [$process, $pipes, $command];
    }

    /** @param array{0:resource,1:array<int,resource>,2:string} $worker @return array<string,mixed> */
    private function drainWorker(array $worker): array
    {
        [$process, $pipes, $command] = $worker;
        $deadline = microtime(true) + 20;
        do {
            $status = proc_get_status($process);
            if (! $status['running']) {
                break;
            }
            usleep(10_000);
        } while (microtime(true) < $deadline);

        if ($status['running']) {
            proc_terminate($process, 9);
            $this->fail('Reward safety worker deadlocked or timed out: '.$command);
        }
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);
        $decoded = json_decode(trim($stdout), true);
        $this->assertIsArray($decoded, "Worker returned invalid JSON. stderr={$stderr}; stdout={$stdout}");
        $this->assertSame('testing', $decoded['environment'] ?? null, $stderr);
        $this->assertSame('pgsql', $decoded['driver'] ?? null, $stderr);
        $this->assertSame('bikube_test', $decoded['database'] ?? null, $stderr);

        return $decoded;
    }

    /** @param list<array<string,mixed>> $results */
    private function assertRaceOutcomes(array $results, int $successes, string $denialReason): void
    {
        $this->assertCount(2, $results);
        $this->assertSame($successes, count(array_filter($results, static fn (array $result): bool => $result['ok'] === true)), $this->formatResults($results));
        $this->assertSame(1, count(array_filter($results, static fn (array $result): bool => ($result['reason'] ?? null) === $denialReason)), $this->formatResults($results));
        foreach ($results as $result) {
            $this->assertNotSame('exception', $result['reason'] ?? null, $this->formatResults($results));
        }
    }

    /** @param list<array<string,mixed>> $results */
    private function formatResults(array $results): string
    {
        return json_encode($results, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}

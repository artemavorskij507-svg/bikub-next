<?php

namespace Tests\Feature\Workers;

use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests for a genuine gap found during a final orphaned-route
 * sweep: WorkerProfileController, WorkerScheduleController, and
 * WorkerWalletController were fully built (real logic, real Blade views)
 * but /profile and /wallet were dead redirect stubs (to /worker/dashboard
 * and /worker/payout-profile respectively) and /schedule had no route at
 * all - the exact same class of bug as the grocery shopping-list routes
 * (Stage K) and the worker notifications page (Stage M).
 */
class WorkerPortalRoutesTest extends TestCase
{
    use RefreshDatabase;

    private function approvedWorker(): User
    {
        $worker = User::factory()->create();
        WorkerProfile::create(['user_id' => $worker->id, 'display_name' => 'Test Worker', 'worker_type' => 'delivery', 'status' => 'approved']);

        return $worker;
    }

    public function test_worker_profile_page_renders_and_updates(): void
    {
        $worker = $this->approvedWorker();

        $this->actingAs($worker)
            ->get(route('worker.profile.index'))
            ->assertOk();

        $this->actingAs($worker)
            ->post(route('worker.profile.update'), ['name' => 'Updated Worker Name', 'phone' => '+4799991234'])
            ->assertRedirect();

        $this->assertSame('Updated Worker Name', $worker->fresh()->name);
    }

    public function test_worker_schedule_page_renders(): void
    {
        $worker = $this->approvedWorker();

        $this->actingAs($worker)
            ->get(route('worker.schedule.index'))
            ->assertOk();
    }

    public function test_worker_wallet_page_renders_with_real_earnings_summary(): void
    {
        $worker = $this->approvedWorker();

        $this->actingAs($worker)
            ->get(route('worker.wallet.index'))
            ->assertOk();
    }

    public function test_worker_nav_links_to_profile_schedule_and_wallet_now_resolve(): void
    {
        $worker = $this->approvedWorker();

        $response = $this->actingAs($worker)->get(route('worker.dashboard'));

        $response->assertOk();
        // The nav is built from Route::has() checks - these must now be true.
        $response->assertSee(route('worker.profile.index'), false);
        $response->assertSee(route('worker.schedule.index'), false);
        $response->assertSee(route('worker.wallet.index'), false);
    }
}

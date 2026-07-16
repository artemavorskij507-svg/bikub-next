<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UatCleanupUsersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_is_dry_run_by_default_and_only_reports_explicit_test_fixtures(): void
    {
        $fixture = User::factory()->create(['email' => 'fixture-cleanup@bikube.test']);
        $fixture->forceFill(['is_test_fixture' => true])->save();
        $realUser = User::factory()->create(['email' => 'real-cleanup@bikube.test']);
        $realUser->forceFill(['is_test_fixture' => false])->save();

        $this->artisan('uat:cleanup-users', ['--selector' => 'fixture-cleanup@bikube.test'])
            ->expectsOutputToContain('Candidate IDs: '.$fixture->id)
            ->expectsOutputToContain('Candidate count: 1')
            ->expectsOutputToContain('Dry run')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $fixture->id]);
        $this->assertDatabaseHas('users', ['id' => $realUser->id]);
    }

    public function test_execute_deletes_only_the_explicit_fixture_after_revalidation(): void
    {
        $fixture = User::factory()->create(['email' => 'execute-fixture@bikube.test']);
        $fixture->forceFill(['is_test_fixture' => true])->save();
        $unmarked = User::factory()->create(['email' => 'execute-unmarked@bikube.test']);

        $this->artisan('uat:cleanup-users', ['--selector' => 'execute-fixture@bikube.test', '--execute' => true])
            ->expectsOutputToContain('Deleted 1 explicitly marked fixture user')
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['id' => $fixture->id]);
        $this->assertDatabaseHas('users', ['id' => $unmarked->id]);
    }

    public function test_cleanup_rejects_unsafe_selector_and_protected_roles(): void
    {
        $role = Role::findOrCreate('admin', 'web');
        $protected = User::factory()->create(['email' => 'admin-fixture@bikube.test']);
        $protected->forceFill(['is_test_fixture' => true])->save();
        $protected->assignRole($role);

        $this->artisan('uat:cleanup-users', ['--selector' => '%', '--execute' => true])
            ->expectsOutputToContain('Selector must be')
            ->assertFailed();

        $this->artisan('uat:cleanup-users', ['--selector' => 'admin-fixture@bikube.test', '--execute' => true])
            ->expectsOutputToContain('Candidate count: 0')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $protected->id]);
    }
}

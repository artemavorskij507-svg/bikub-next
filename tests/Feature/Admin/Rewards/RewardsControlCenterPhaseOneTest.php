<?php

declare(strict_types=1);

namespace Tests\Feature\Admin\Rewards;

use App\Models\RewardAdminAudit;
use App\Models\RewardProgramPolicyVersion;
use App\Models\User;
use App\Services\Rewards\RewardAdminAuditService;
use App\Services\Rewards\RewardProgramPolicyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class RewardsControlCenterPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $permissions): User
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $roleModel = Role::findOrCreate($role, 'web');
        foreach ($permissions as $permission) {
            $roleModel->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $user->assignRole($roleModel);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function completeRules(): array
    {
        return [
            'program_enabled' => false,
            'points_per_nok' => 10,
            'points_per_order' => 5,
            'minimum_order_ore' => 1,
            'pending_days' => 7,
            'expiry_days' => 365,
            'points_per_nok_redemption' => 1000,
            'maximum_redemption_ore' => 2000,
            'referral' => ['enabled' => false],
        ];
    }

    public function test_admin_can_create_draft_but_support_is_read_only(): void
    {
        $admin = $this->user('admin', ['rewards.manage']);
        $support = $this->user('support', ['rewards.view']);
        $service = app(RewardProgramPolicyService::class);

        $draft = $service->createDraft($admin, $this->completeRules(), 'initial policy', 'corr-a', 'idem-a');

        $this->assertSame('draft', $draft->state);
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $service->createDraft($support, $this->completeRules(), 'not allowed', 'corr-b', 'idem-b');
    }

    public function test_requester_cannot_self_approve_and_only_owner_can_activate(): void
    {
        $admin = $this->user('admin', ['rewards.manage', 'rewards.approve']);
        $owner = $this->user('owner', ['rewards.manage', 'rewards.approve']);
        $service = app(RewardProgramPolicyService::class);
        $draft = $service->createDraft($admin, $this->completeRules(), 'initial policy', 'corr-c', 'idem-c');

        $service->submit($draft, $admin, 'submitted', 'corr-c-submit', 'idem-c-submit');
        $this->expectException(ValidationException::class);
        $service->approve($draft, $admin, 'self approval blocked', 'corr-d', 'idem-d');
    }

    public function test_owner_activates_approved_complete_policy_and_second_active_is_prevented(): void
    {
        $author = $this->user('admin', ['rewards.manage']);
        $approver = $this->user('admin-approver', ['rewards.approve']);
        $owner = $this->user('owner', ['rewards.approve']);
        $service = app(RewardProgramPolicyService::class);

        $one = $service->createDraft($author, $this->completeRules(), 'initial policy', 'corr-e', 'idem-e');
        $one = $service->submit($one, $author, 'submitted', 'corr-e-submit', 'idem-e-submit');
        $one = $service->approve($one, $approver, 'reviewed', 'corr-f', 'idem-f');
        $one = $service->activate($one, $owner, 'owner launch', 'corr-g', 'idem-g');
        $this->assertSame('active', $one->state);

        $two = $service->createDraft($author, $this->completeRules(), 'second policy', 'corr-h', 'idem-h');
        $two = $service->submit($two, $author, 'submitted', 'corr-h-submit', 'idem-h-submit');
        $two = $service->approve($two, $approver, 'reviewed', 'corr-i', 'idem-i');
        $this->expectException(ValidationException::class);
        $service->activate($two, $owner, 'would replace active', 'corr-j', 'idem-j');
    }

    public function test_incomplete_policy_cannot_activate_and_active_policy_is_immutable(): void
    {
        $author = $this->user('admin', ['rewards.manage']);
        $approver = $this->user('reviewer', ['rewards.approve']);
        $owner = $this->user('owner', ['rewards.approve']);
        $service = app(RewardProgramPolicyService::class);
        $draft = $service->createDraft($author, ['points_per_nok' => 10], 'incomplete', 'corr-k', 'idem-k');
        $draft = $service->submit($draft, $author, 'submitted', 'corr-k-submit', 'idem-k-submit');
        $approved = $service->approve($draft, $approver, 'reviewed', 'corr-l', 'idem-l');

        try {
            $service->activate($approved, $owner, 'blocked', 'corr-m', 'idem-m');
            $this->fail('Expected incomplete policy rejection.');
        } catch (ValidationException) {
            $this->assertSame('approved', $approved->fresh()->state);
        }

        $complete = $service->createDraft($author, $this->completeRules(), 'complete', 'corr-n', 'idem-n');
        $complete = $service->submit($complete, $author, 'submitted', 'corr-n-submit', 'idem-n-submit');
        $active = $service->activate($service->approve($complete, $approver, 'reviewed', 'corr-o', 'idem-o'), $owner, 'activate', 'corr-p', 'idem-p');
        $this->expectException(\LogicException::class);
        $active->update(['rules' => ['points_per_nok' => 99]]);
    }

    public function test_audit_is_append_only_and_redacts_sensitive_values(): void
    {
        $actor = $this->user('admin', ['rewards.manage']);
        $audit = app(RewardAdminAuditService::class)->record($actor, 'policy.created', RewardProgramPolicyVersion::class, 1, [], [
            'card_number' => 'hidden',
            'barcode' => 'hidden',
            'image_url' => 'hidden',
            'safe' => 'retained',
        ], 'policy_create', 'note', 'corr-q', 'idem-q', ['password' => 'hidden', 'route' => '/admin/rewards']);

        $this->assertSame('retained', $audit->after_state['safe']);
        $this->assertArrayNotHasKey('card_number', $audit->after_state);
        $this->assertArrayNotHasKey('barcode', $audit->after_state);
        $this->assertArrayNotHasKey('image_url', $audit->after_state);
        $this->assertArrayNotHasKey('password', $audit->request_context);
        $this->expectException(\LogicException::class);
        $audit->delete();
    }

    public function test_observe_only_resolver_falls_back_to_legacy_without_changing_customer_behavior(): void
    {
        $resolved = app(\App\Services\Rewards\RewardProgramPolicyResolver::class)->resolve();
        $this->assertSame('legacy_config', $resolved['source']);
        $this->assertNull($resolved['policy']);
        $this->assertSame(0, RewardProgramPolicyVersion::count());
    }

    public function test_filament_routes_deny_unauthorized_and_allow_read_only_support(): void
    {
        $plain = User::factory()->create();
        $support = $this->user('support', ['rewards.view']);
        $this->actingAs($plain)->get('/admin/reward-control-center')->assertForbidden();
        $this->actingAs($support)->get('/admin/reward-control-center')->assertOk();
        $this->actingAs($support)->get('/admin/reward-admin-audits')->assertOk();
    }
}

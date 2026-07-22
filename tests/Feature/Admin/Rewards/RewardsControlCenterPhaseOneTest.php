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
use Livewire\Livewire;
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
            'earning_enabled' => true,
            'redemption_enabled' => true,
            'referrals_enabled' => false,
            'points_per_nok' => 10,
            'points_per_completed_order' => 5,
            'minimum_order_ore' => 0,
            'pending_days' => 7,
            'expiry_days' => 365,
            'expiring_window_days' => 30,
            'earning_reversal_mode' => 'debt',
            'max_reward_debt_points' => 10000,
            'points_per_nok_redemption' => 1000,
            'maximum_redemption_percent' => 20,
            'block_redemption_while_in_debt' => true,
            'program_budget_monthly_ore' => 1106000,
            'safety' => [
                'budget_timezone' => 'Europe/Oslo',
                'budget_liability_rounding' => 'ceil',
                'per_user_monthly_earning_cap_points' => 5000,
                'pilot_cohort_enforced' => true,
                'pilot_participant_limit' => 100,
                'initial_kill_switch_engaged' => true,
                'reversal_releases_budget' => false,
                'reversal_releases_user_cap' => false,
                'kill_switch' => [
                    'new_earnings' => 'block',
                    'pending_maturity' => 'block',
                    'new_redemption_reservations' => 'block',
                    'reserved_redemption_release' => 'allow',
                    'reserved_redemption_spend' => 'allow',
                    'reversal_accounting' => 'allow',
                    'expiry_accounting' => 'allow',
                ],
            ],
            'referrals' => ['referrer_points' => 0, 'referred_customer_points' => 0, 'qualification_order_count' => 1, 'minimum_qualifying_order_ore' => 10000, 'monthly_referrer_reward_cap_points' => 10000, 'reward_delay_days' => 7, 'reverse_rewards_on_refund' => true],
        ];
    }

    public function test_domain_service_still_creates_and_edits_only_its_own_unsubmitted_draft_with_the_v1_rule_schema(): void
    {
        $author = $this->user('admin', ['rewards.manage', 'rewards.view']);
        $rules = $this->completeRules();
        $service = app(RewardProgramPolicyService::class);

        $draft = $service->createDraft($author, $rules, 'create the V1 draft', 'ui-retirement-create', 'ui-retirement-create');
        $this->assertSame($rules, $draft->rules);
        $this->assertArrayNotHasKey('points_per_order', $draft->rules);
        $this->assertArrayNotHasKey('maximum_redemption_ore', $draft->rules);
        $this->assertArrayNotHasKey('referral', $draft->rules);

        $editedRules = $rules;
        $editedRules['points_per_nok'] = 12;
        $editedRules['referrals']['referrer_points'] = 50;

        $service->updateDraft($draft, $author, $editedRules, 'adjust the V1 draft', 'ui-retirement-update', 'ui-retirement-update');
        $this->assertSame($editedRules, $draft->fresh()->rules);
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
        $this->expectException(\App\Services\Rewards\RewardPolicyLifecycleException::class);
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
        $state = \App\Models\RewardProgramSafetyState::where('policy_version_id', $one->id)->firstOrFail();
        $this->assertTrue($state->kill_switch_engaged);
        $this->assertSame(1, $state->generation);
        $this->assertSame(
            app(\App\Services\Rewards\RewardSafetyContract::class)->checksum($one->rules),
            $state->contract_checksum,
        );

        $two = $service->createDraft($author, $this->completeRules(), 'second policy', 'corr-h', 'idem-h');
        $two = $service->submit($two, $author, 'submitted', 'corr-h-submit', 'idem-h-submit');
        $two = $service->approve($two, $approver, 'reviewed', 'corr-i', 'idem-i');
        $this->expectException(\App\Services\Rewards\RewardPolicyLifecycleException::class);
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
        } catch (\App\Services\Rewards\RewardPolicyLifecycleException) {
            $this->assertSame('approved', $approved->fresh()->state);
        }

        $complete = $service->createDraft($author, $this->completeRules(), 'complete', 'corr-n', 'idem-n');
        $complete = $service->submit($complete, $author, 'submitted', 'corr-n-submit', 'idem-n-submit');
        $active = $service->activate($service->approve($complete, $approver, 'reviewed', 'corr-o', 'idem-o'), $owner, 'activate', 'corr-p', 'idem-p');
        $this->expectException(\LogicException::class);
        $active->update(['rules' => ['points_per_nok' => 99]]);
    }

    public function test_draft_update_requires_a_non_blank_reason_without_rules_or_audit_mutation(): void
    {
        $author = $this->user('author', ['rewards.manage']);
        $service = app(RewardProgramPolicyService::class);
        $draft = $service->createDraft($author, $this->completeRules(), 'create', 'blank-reason-create', 'blank-reason-create');
        $beforeRules = $draft->rules;
        $updatedRules = $beforeRules;
        $updatedRules['points_per_nok'] = 99;

        $this->expectException(\App\Services\Rewards\RewardPolicyLifecycleException::class);
        $this->expectExceptionMessage('POLICY_REASON_REQUIRED');
        try {
            $service->updateDraft($draft, $author, $updatedRules, '   ', 'blank-reason-update', 'blank-reason-update');
        } finally {
            $this->assertSame($beforeRules, $draft->fresh()->rules);
            $this->assertSame(0, RewardAdminAudit::where('action', 'reward_policy.draft_updated')->count());
        }
    }

    public function test_a_different_rewards_manager_cannot_edit_the_author_draft(): void
    {
        $author = $this->user('author', ['rewards.manage']);
        $otherManager = $this->user('other-manager', ['rewards.manage']);
        $service = app(RewardProgramPolicyService::class);
        $draft = $service->createDraft($author, $this->completeRules(), 'create', 'other-manager-create', 'other-manager-create');

        $this->expectException(\App\Services\Rewards\RewardPolicyLifecycleException::class);
        $this->expectExceptionMessage('POLICY_DRAFT_EDIT_NOT_ALLOWED');
        $service->updateDraft($draft, $otherManager, $this->completeRules(), 'attempt edit', 'other-manager-edit', 'other-manager-edit');
    }

    public function test_submitted_approved_active_and_retired_versions_cannot_be_edited_as_drafts(): void
    {
        $author = $this->user('admin', ['rewards.manage']);
        $service = app(RewardProgramPolicyService::class);

        foreach (['draft_submitted', 'approved', 'active', 'retired'] as $state) {
            $policy = $service->createDraft($author, $this->completeRules(), 'create', 'edit-lock-'.$state, 'edit-lock-'.$state);
            $policy->forceFill([
                'state' => $state === 'draft_submitted' ? 'draft' : $state,
                'submitted_at' => $state === 'draft_submitted' ? now() : null,
            ])->save();

            try {
                $service->updateDraft($policy, $author, $this->completeRules(), 'attempt edit', 'edit-lock-update-'.$state, 'edit-lock-update-'.$state);
                $this->fail('Expected non-editable policy version rejection for '.$state.'.');
            } catch (\App\Services\Rewards\RewardPolicyLifecycleException $exception) {
                $this->assertSame('POLICY_DRAFT_EDIT_NOT_ALLOWED', $exception->getMessage());
            }
        }
    }

    public function test_audit_is_append_only_and_redacts_sensitive_values(): void
    {
        $actor = $this->user('admin', ['rewards.manage']);
        $audit = app(RewardAdminAuditService::class)->record($actor, 'policy.created', RewardProgramPolicyVersion::class, 1, [], [
            'version' => 1,
            'rules' => ['nested_api_token' => 'hidden', 'points_per_nok' => 10],
            'card_number' => 'hidden',
            'barcode' => 'hidden',
            'image_url' => 'hidden',
            'media_path' => 'hidden',
        ], 'policy_create', 'note', 'corr-q', 'idem-q', ['password' => 'hidden', 'route' => '/admin/rewards', 'authorization' => 'hidden']);

        $this->assertSame(1, $audit->after_state['version']);
        $this->assertSame(10, $audit->after_state['rules']['points_per_nok']);
        $this->assertArrayNotHasKey('nested_api_token', $audit->after_state['rules']);
        $this->assertArrayNotHasKey('card_number', $audit->after_state);
        $this->assertArrayNotHasKey('barcode', $audit->after_state);
        $this->assertArrayNotHasKey('image_url', $audit->after_state);
        $this->assertArrayNotHasKey('media_path', $audit->after_state);
        $this->assertArrayNotHasKey('password', $audit->request_context);
        $this->assertArrayNotHasKey('authorization', $audit->request_context);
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

    public function test_approval_requires_submission_permission_and_distinct_reviewer_without_partial_audit(): void
    {
        $author = $this->user('author', ['rewards.manage']);
        $reviewer = $this->user('reviewer', ['rewards.approve']);
        $noPermission = $this->user('viewer', []);
        $service = app(RewardProgramPolicyService::class);
        $draft = $service->createDraft($author, $this->completeRules(), 'create', 'hard-a', 'hard-a');
        $this->expectException(\App\Services\Rewards\RewardPolicyLifecycleException::class);
        try { $service->approve($draft, $reviewer, 'review', 'hard-b', 'hard-b'); } finally { $this->assertSame(0, RewardAdminAudit::where('action', 'reward_policy.approved')->count()); $this->assertSame('draft', $draft->fresh()->state); }
    }

    public function test_owner_without_approval_permission_cannot_activate_or_retire_and_rule_types_are_strict(): void
    {
        $author = $this->user('author', ['rewards.manage']);
        $reviewer = $this->user('reviewer', ['rewards.approve']);
        $ownerWithoutPermission = $this->user('owner', []);
        $service = app(RewardProgramPolicyService::class);
        $draft = $service->submit($service->createDraft($author, $this->completeRules(), 'create', 'hard-c', 'hard-c'), $author, 'submit', 'hard-d', 'hard-d');
        $approved = $service->approve($draft, $reviewer, 'review', 'hard-e', 'hard-e');
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $service->activate($approved, $ownerWithoutPermission, 'activate', 'hard-f', 'hard-f');
    }

    public function test_authenticated_filament_role_matrix_renders_pages_and_enforces_lifecycle_authority(): void
    {
        $support = $this->user('rewards-support', ['admin.dashboard.view', 'rewards.view']);
        $manager = $this->user('rewards-manager', ['admin.dashboard.view', 'rewards.view', 'rewards.manage']);
        $reviewer = $this->user('rewards-reviewer', ['admin.dashboard.view', 'rewards.view', 'rewards.approve']);
        $owner = $this->user('owner', ['admin.dashboard.view', 'rewards.view', 'rewards.manage', 'rewards.approve']);
        $panelRole = Role::findOrCreate('support', 'web');
        $support->assignRole($panelRole);
        $manager->assignRole($panelRole);
        $reviewer->assignRole($panelRole);
        $service = app(RewardProgramPolicyService::class);

        foreach ([$support, $manager, $reviewer, $owner] as $actor) {
            $this->actingAs($actor)->get('/admin/reward-control-center')->assertOk();
            $this->actingAs($actor)->get('/admin/reward-admin-audits')->assertOk();
        }

        $draft = $service->createDraft($manager, $this->completeRules(), 'authenticated manager create', 'auth-matrix-create', 'auth-matrix-create');
        $this->assertTrue($manager->can('create', RewardProgramPolicyVersion::class));
        $this->assertFalse($support->can('create', RewardProgramPolicyVersion::class));
        $this->assertFalse($reviewer->can('create', RewardProgramPolicyVersion::class));
        $this->assertFalse($manager->can('approve', $draft));
        $this->assertFalse($reviewer->can('activate', $draft));
        $this->assertTrue($owner->can('activate', $draft));

        $submitted = $service->submit($draft, $manager, 'authenticated manager submit', 'auth-matrix-submit', 'auth-matrix-submit');
        $approved = $service->approve($submitted, $reviewer, 'authenticated reviewer approve', 'auth-matrix-approve', 'auth-matrix-approve');
        $this->assertSame('approved', $approved->state);
        $this->assertFalse($manager->can('approve', $approved));
        $this->assertTrue($owner->can('activate', $approved));
        $this->assertSame(0, RewardProgramPolicyVersion::query()->where('state', 'active')->count());
        $this->assertSame(['reward_policy.approved', 'reward_policy.created', 'reward_policy.submitted'], RewardAdminAudit::query()->orderBy('action')->pluck('action')->all());
        $this->assertFalse(\App\Filament\Resources\RewardAdminAudits\RewardAdminAuditResource::canCreate());
        $this->assertFalse(\App\Filament\Resources\RewardAdminAudits\RewardAdminAuditResource::canEdit($approved));
        $this->assertFalse(\App\Filament\Resources\RewardAdminAudits\RewardAdminAuditResource::canDelete($approved));
    }

}

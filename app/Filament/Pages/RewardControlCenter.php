<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\RewardProgramPolicyVersion;
use App\Services\Rewards\RewardPolicyLifecycleException;
use App\Services\Rewards\RewardProgramPolicyResolver;
use App\Services\Rewards\RewardProgramPolicyService;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

final class RewardControlCenter extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationLabel = 'Control Center';
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $title = 'Rewards Control Center';
    protected string $view = 'filament.pages.reward-control-center';

    public string $reason = '';
    public array $data = [];
    public ?int $editingPolicyId = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('viewAny', RewardProgramPolicyVersion::class);
    }

    public function mount(): void
    {
        $this->form->fill($this->defaultRules());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Program modules')->columns(2)->schema([
                    Toggle::make('program_enabled')->label('Program enabled'),
                    Toggle::make('earning_enabled')->label('Earning enabled'),
                    Toggle::make('redemption_enabled')->label('Redemption enabled'),
                    Toggle::make('referrals_enabled')->label('Referrals enabled'),
                ]),
                Section::make('Earning')->columns(2)->schema([
                    $this->integer('points_per_nok', 'Points per NOK', 0),
                    $this->integer('points_per_completed_order', 'Points per completed order', 0),
                    $this->integer('minimum_order_ore', 'Minimum order (øre)', 0),
                    $this->integer('pending_days', 'Pending days', 0),
                    $this->integer('expiry_days', 'Expiry days', 1),
                    $this->integer('expiring_window_days', 'Expiring-soon window (days)', 1),
                    Select::make('earning_reversal_mode')->options(['block' => 'Block reversal after spend', 'debt' => 'Create bounded points debt'])->required(),
                    $this->integer('max_reward_debt_points', 'Maximum reward debt (points)', 0),
                ]),
                Section::make('Redemption')->columns(2)->schema([
                    $this->integer('points_per_nok_redemption', 'Points per NOK redemption', 1),
                    $this->integer('maximum_redemption_percent', 'Maximum redemption percent', 0, 100),
                    Toggle::make('block_redemption_while_in_debt')->label('Block redemption while in debt'),
                ]),
                Section::make('Referrals')->columns(2)->schema([
                    $this->integer('referrals.referrer_points', 'Referrer points', 0),
                    $this->integer('referrals.referred_customer_points', 'Referred customer points', 0),
                    $this->integer('referrals.qualification_order_count', 'Qualification order count', 1),
                    $this->integer('referrals.minimum_qualifying_order_ore', 'Minimum qualifying order (øre)', 0),
                    $this->integer('referrals.monthly_referrer_reward_cap_points', 'Monthly per-referrer cap (points)', 0),
                    $this->integer('referrals.reward_delay_days', 'Reward delay days', 0),
                    Toggle::make('referrals.reverse_rewards_on_refund')->label('Reverse referral rewards on refund'),
                ]),
                Section::make('Budget guardrail')->schema([
                    $this->integer('program_budget_monthly_ore', 'Advisory monthly program budget (øre)', 0),
                ]),
            ])
            ->statePath('data');
    }

    public function createDraft(): void
    {
        Gate::authorize('create', RewardProgramPolicyVersion::class);

        app(RewardProgramPolicyService::class)->createDraft(
            auth()->user(),
            $this->form->getState(),
            $this->reason,
            (string) str()->uuid(),
            'policy-draft:'.str()->uuid(),
        );

        $this->resetDraftEditor('Draft policy created. It remains inactive until separately approved and activated.');
    }

    public function editDraft(int $id): void
    {
        Gate::authorize('create', RewardProgramPolicyVersion::class);

        $policy = RewardProgramPolicyVersion::findOrFail($id);
        if (! $this->canEditDraft($policy)) {
            throw new RewardPolicyLifecycleException('POLICY_DRAFT_EDIT_NOT_ALLOWED');
        }

        $this->editingPolicyId = $policy->id;
        $this->reason = '';
        $this->form->fill($policy->rules ?? $this->defaultRules());
    }

    public function saveDraft(): void
    {
        Gate::authorize('create', RewardProgramPolicyVersion::class);

        if (! $this->editingPolicyId) {
            throw new RewardPolicyLifecycleException('POLICY_DRAFT_EDIT_NOT_SELECTED');
        }

        app(RewardProgramPolicyService::class)->updateDraft(
            RewardProgramPolicyVersion::findOrFail($this->editingPolicyId),
            auth()->user(),
            $this->form->getState(),
            $this->reason,
            (string) str()->uuid(),
            'policy-draft-update:'.$this->editingPolicyId.':'.str()->uuid(),
        );

        $this->resetDraftEditor('Draft policy updated. It remains inactive until separately approved and activated.');
    }

    public function cancelEdit(): void
    {
        $this->editingPolicyId = null;
        $this->reason = '';
        $this->form->fill($this->defaultRules());
    }

    public function submit(int $id): void { $this->lifecycleTransition('submit', $id); }
    public function approve(int $id): void { $this->lifecycleTransition('approve', $id); }
    public function activate(int $id): void { $this->lifecycleTransition('activate', $id); }
    public function retire(int $id): void { $this->lifecycleTransition('retire', $id); }

    public function lifecycleTransition(string $action, int $id): void
    {
        $policy = RewardProgramPolicyVersion::findOrFail($id);
        $actor = auth()->user();
        $service = app(RewardProgramPolicyService::class);

        match ($action) {
            'submit' => $service->submit($policy, $actor, $this->reason, (string) str()->uuid(), 'policy-submit:'.$id.':'.str()->uuid()),
            'approve' => (function () use ($policy, $actor, $service, $id): void { Gate::authorize('approve', $policy); $service->approve($policy, $actor, $this->reason, (string) str()->uuid(), 'policy-approve:'.$id.':'.str()->uuid()); })(),
            'activate' => (function () use ($policy, $actor, $service, $id): void { Gate::authorize('activate', $policy); $service->activate($policy, $actor, $this->reason, (string) str()->uuid(), 'policy-activate:'.$id.':'.str()->uuid()); })(),
            'retire' => (function () use ($policy, $actor, $service, $id): void { Gate::authorize('retire', $policy); $service->retire($policy, $actor, $this->reason, (string) str()->uuid(), 'policy-retire:'.$id.':'.str()->uuid()); })(),
            default => throw new RewardPolicyLifecycleException('POLICY_UNKNOWN_LIFECYCLE_ACTION'),
        };

        $this->reason = '';
        Notification::make()->title('Policy lifecycle updated.')->success()->send();
    }

    protected function getViewData(): array
    {
        return [
            'resolved' => app(RewardProgramPolicyResolver::class)->resolve(),
            'policies' => RewardProgramPolicyVersion::with(['creator', 'approver', 'activator'])->latest('version')->get(),
            'can_manage' => (bool) auth()->user()?->can('create', RewardProgramPolicyVersion::class),
            'can_approve' => (bool) auth()->user()?->can('rewards.approve'),
            'is_owner' => (bool) (auth()->user()?->hasRole('owner') && auth()->user()?->can('rewards.approve')),
            'legacy' => config('rewards'),
        ];
    }

    private function integer(string $name, string $label, int $minimum, ?int $maximum = null): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->integer()
            ->minValue($minimum)
            ->maxValue($maximum)
            ->required();
    }

    private function canEditDraft(RewardProgramPolicyVersion $policy): bool
    {
        return $policy->state === 'draft'
            && $policy->created_by === auth()->id()
            && ! $policy->submitted_at;
    }

    private function defaultRules(): array
    {
        return [
            'program_enabled' => false,
            'earning_enabled' => false,
            'redemption_enabled' => false,
            'referrals_enabled' => false,
            'points_per_nok' => 0,
            'points_per_completed_order' => 0,
            'minimum_order_ore' => 0,
            'pending_days' => 7,
            'expiry_days' => 365,
            'expiring_window_days' => 30,
            'points_per_nok_redemption' => 1,
            'maximum_redemption_percent' => 0,
            'earning_reversal_mode' => 'block',
            'max_reward_debt_points' => 0,
            'block_redemption_while_in_debt' => true,
            'program_budget_monthly_ore' => 0,
            'referrals' => [
                'referrer_points' => 0,
                'referred_customer_points' => 0,
                'qualification_order_count' => 1,
                'minimum_qualifying_order_ore' => 0,
                'monthly_referrer_reward_cap_points' => 0,
                'reward_delay_days' => 0,
                'reverse_rewards_on_refund' => true,
            ],
        ];
    }

    private function resetDraftEditor(string $message): void
    {
        $this->editingPolicyId = null;
        $this->reason = '';
        $this->form->fill($this->defaultRules());
        Notification::make()->title($message)->success()->send();
    }
}

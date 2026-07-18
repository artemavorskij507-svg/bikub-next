<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\RewardProgramPolicyVersion;
use App\Services\Rewards\RewardProgramPolicyResolver;
use App\Services\Rewards\RewardProgramPolicyService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

final class RewardControlCenter extends Page
{
    protected static ?string $navigationLabel = 'Control Center';
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $title = 'Rewards Control Center';
    protected string $view = 'filament.pages.reward-control-center';
    public string $reason = '';

    public static function canAccess(): bool { return (bool) auth()->user()?->can('rewards.view'); }
    public function createDraft(): void
    {
        abort_unless(auth()->user()?->can('rewards.manage'), 403);
        $rules = ['program_enabled'=>false,'points_per_nok'=>10,'points_per_order'=>5,'minimum_order_ore'=>1,'pending_days'=>7,'expiry_days'=>365,'points_per_nok_redemption'=>1000,'maximum_redemption_ore'=>2000,'referral'=>['enabled'=>false]];
        app(RewardProgramPolicyService::class)->createDraft(auth()->user(), $rules, $this->reason, (string) str()->uuid(), 'policy-draft:'.str()->uuid());
        $this->reason = ''; Notification::make()->title('Draft policy created. It is inactive.')->success()->send();
    }
    public function submit(int $id): void { $this->lifecycleTransition('submit', $id); }
    public function approve(int $id): void { $this->lifecycleTransition('approve', $id); }
    public function activate(int $id): void { $this->lifecycleTransition('activate', $id); }
    public function retire(int $id): void { $this->lifecycleTransition('retire', $id); }
    public function lifecycleTransition(string $action, int $id): void
    {
        $policy = RewardProgramPolicyVersion::findOrFail($id); $service = app(RewardProgramPolicyService::class); $actor = auth()->user();
        if ($action === 'submit') $service->submit($policy, $actor, $this->reason, (string) str()->uuid(), 'policy-submit:'.$id.':'.str()->uuid());
        elseif ($action === 'approve') $service->approve($policy, $actor, $this->reason, (string) str()->uuid(), 'policy-approve:'.$id.':'.str()->uuid());
        elseif ($action === 'activate') $service->activate($policy, $actor, $this->reason, (string) str()->uuid(), 'policy-activate:'.$id.':'.str()->uuid());
        else $service->retire($policy, $actor, $this->reason, (string) str()->uuid(), 'policy-retire:'.$id.':'.str()->uuid());
        $this->reason = ''; Notification::make()->title('Policy lifecycle updated.')->success()->send();
    }
    protected function getViewData(): array { return ['resolved'=>app(RewardProgramPolicyResolver::class)->resolve(),'policies'=>RewardProgramPolicyVersion::with(['creator','approver','activator'])->latest('version')->get(),'can_manage'=>(bool)auth()->user()?->can('rewards.manage'),'can_approve'=>(bool)auth()->user()?->can('rewards.approve'),'is_owner'=>(bool)auth()->user()?->hasRole('owner'),'legacy'=>config('rewards')]; }
}

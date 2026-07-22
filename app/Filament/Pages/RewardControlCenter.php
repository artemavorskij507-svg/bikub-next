<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\RewardAdminAudit;
use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardGrantReversal;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardPointRedemption;
use App\Models\RewardProgramPolicyVersion;
use App\Models\User;
use App\Services\Rewards\RewardProgramPolicyResolver;
use App\Services\Rewards\RewardReconciliationService;
use App\Services\Rewards\RewardSafetyControlReadModel;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

final class RewardControlCenter extends Page
{
    protected static ?string $navigationLabel = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-gift';
    protected static ?string $title = 'Rewards Control Center';
    protected static ?string $slug = 'rewards-control-center';
    protected string $view = 'filament.pages.reward-control-center';

    #[Url]
    public string $activeTab = 'overview';

    #[Url]
    public string $txnType = 'all';

    #[Url]
    public int $page = 1;

    // Public properties surfaced to the Blade view.
    /** @var array<string, mixed> */
    public array $resolved = [];
    /** @var array<string, mixed> */
    public array $safety = [];
    /** @var array<string, mixed> */
    public array $kpis = [];
    /** @var array<int, mixed> */
    public array $recent = [];
    /** @var \Illuminate\Database\Eloquent\Collection<int, RewardProgramPolicyVersion> */
    public $policies;
    /** @var array<int, string> */
    public array $actors = [];
    /** @var mixed */
    public $legacy = null;
    /** @var array<string, mixed> */
    public array $control = [];
    /** @var array<int, mixed> */
    public array $balancesItems = [];
    public int $balancesPage = 1;
    public int $balancesLastPage = 1;
    public string $type = 'all';
    /** @var array<int, mixed> */
    public array $rowsItems = [];
    public int $rowsPage = 1;
    public int $rowsLastPage = 1;
    /** @var mixed */
    public $report = null;
    /** @var \Illuminate\Database\Eloquent\Collection<int, RewardAdminAudit> */
    public $audits;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('rewards.view');
    }

    public function getTabs(): array
    {
        return [
            'overview' => 'Overview',
            'policies' => 'Policies',
            'safety' => 'Safety',
            'customers' => 'Customers',
            'transactions' => 'Transactions',
            'reconciliation' => 'Reconciliation',
            'audit' => 'Audit',
        ];
    }

    public function mount(): void
    {
        if (! array_key_exists($this->activeTab, $this->getTabs())) {
            $this->activeTab = 'overview';
        }

        match ($this->activeTab) {
            'policies' => $this->loadPolicies(),
            'safety' => $this->loadSafety(),
            'customers' => $this->loadCustomers(),
            'transactions' => $this->loadTransactions(),
            'reconciliation' => $this->report = app(RewardReconciliationService::class)->reconcile(),
            'audit' => $this->audits = RewardAdminAudit::query()->latest('created_at')->limit(200)->get(),
            default => $this->loadOverview(),
        };
    }

    private function loadOverview(): void
    {
        $this->safety = app(RewardSafetyControlReadModel::class)->snapshot();
        $report = app(RewardReconciliationService::class)->reconcile();
        $this->policies = RewardProgramPolicyVersion::query()->latest('version')->get();
        $this->resolved = app(RewardProgramPolicyResolver::class)->resolve();

        $this->kpis = [
            'grants' => RewardCompletedOrderGrant::query()->count(),
            'active_customers' => RewardLoyaltyBalance::query()->count(),
            'ledger_entries' => RewardPointLedger::query()->count(),
            'redemptions' => RewardPointRedemption::query()->count(),
            'reversals' => RewardGrantReversal::query()->count(),
            'anomalies' => $report['summary']['anomalies'] ?? 0,
        ];

        $this->recent = $this->unifiedTransactions()->take(12)->values()->all();
    }

    private function loadPolicies(): void
    {
        $this->policies = RewardProgramPolicyVersion::query()->latest('version')->get();
        $actorIds = $this->policies->flatMap(fn (RewardProgramPolicyVersion $policy): array => [
            $policy->created_by, $policy->submitted_by, $policy->approved_by,
            $policy->activated_by, $policy->retired_by,
        ])->filter()->unique()->values();

        $this->resolved = app(RewardProgramPolicyResolver::class)->resolve();
        $this->actors = User::query()->whereIn('id', $actorIds)->pluck('name', 'id')->all();
        $this->legacy = config('rewards');
    }

    private function loadSafety(): void
    {
        $this->control = app(RewardSafetyControlReadModel::class)->snapshot();
    }

    private function loadCustomers(): void
    {
        $perPage = 50;
        $this->balancesPage = max(1, $this->page);
        $all = RewardLoyaltyBalance::query()->with('user')->orderByDesc('points_balance')->get();
        $this->balancesLastPage = max(1, (int) ceil($all->count() / $perPage));
        $this->balancesItems = $all->forPage($this->balancesPage, $perPage)->values()->all();
    }

    private function loadTransactions(): void
    {
        if (! in_array($this->txnType, ['all', 'grant', 'ledger', 'redemption', 'reversal'], true)) {
            $this->txnType = 'all';
        }
        $perPage = 50;
        $this->rowsPage = max(1, $this->page);
        $all = $this->unifiedTransactions($this->txnType === 'all' ? null : $this->txnType);
        $this->rowsLastPage = max(1, (int) ceil($all->count() / $perPage));
        $this->rowsItems = $all->forPage($this->rowsPage, $perPage)->values()->all();
    }

    /**
     * @return Collection<int, object>
     */
    private function unifiedTransactions(?string $filter = null): Collection
    {
        $rows = collect();

        if ($filter === null || $filter === 'grant') {
            foreach (RewardCompletedOrderGrant::query()->with('user', 'order')->latest()->get() as $g) {
                $rows->push((object) [
                    'sort' => $g->created_at?->timestamp ?? 0, 'created_at' => $g->created_at,
                    'type' => 'grant', 'customer' => $g->user?->name ?? 'User #'.$g->user_id,
                    'detail' => 'Order '.($g->order?->order_number ?? '#'.$g->order_id).' · '.$g->points_awarded.' pts',
                    'state' => $g->state, 'user_id' => $g->user_id,
                ]);
            }
        }
        if ($filter === null || $filter === 'ledger') {
            foreach (RewardPointLedger::query()->with('user')->latest()->get() as $l) {
                $rows->push((object) [
                    'sort' => $l->created_at?->timestamp ?? 0, 'created_at' => $l->created_at,
                    'type' => 'ledger', 'customer' => $l->user?->name ?? 'User #'.$l->user_id,
                    'detail' => $l->entry_type.' · '.($l->points_delta > 0 ? '+' : '').$l->points_delta.' pts',
                    'state' => null, 'user_id' => $l->user_id,
                ]);
            }
        }
        if ($filter === null || $filter === 'redemption') {
            foreach (RewardPointRedemption::query()->with('user', 'order')->latest()->get() as $r) {
                $rows->push((object) [
                    'sort' => $r->created_at?->timestamp ?? 0, 'created_at' => $r->created_at,
                    'type' => 'redemption', 'customer' => $r->user?->name ?? 'User #'.$r->user_id,
                    'detail' => 'Order '.($r->order?->order_number ?? '#'.$r->order_id).' · '.$r->requested_points.' pts',
                    'state' => $r->status, 'user_id' => $r->user_id,
                ]);
            }
        }
        if ($filter === null || $filter === 'reversal') {
            foreach (RewardGrantReversal::query()->with('user')->latest()->get() as $v) {
                $rows->push((object) [
                    'sort' => $v->created_at?->timestamp ?? 0, 'created_at' => $v->created_at,
                    'type' => 'reversal', 'customer' => $v->user?->name ?? 'User #'.$v->user_id,
                    'detail' => $v->basis_type.' · '.$v->points_reversed.' pts reversed',
                    'state' => null, 'user_id' => $v->user_id,
                ]);
            }
        }

        return $rows->sortByDesc('sort')->values();
    }
}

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
use App\Services\Rewards\RewardCockpitReadModel;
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

    /** @var array<string, mixed> */
    public array $cockpit = [];
    /** @var array<string, mixed> */
    public array $resolved = [];
    /** @var array<string, mixed> */
    public array $totals = [];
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
            'customers' => 'Customers',
            'operations' => 'Operations',
            'control' => 'Control & Audit',
        ];
    }

    public function mount(): void
    {
        if (! array_key_exists($this->activeTab, $this->getTabs())) {
            $this->activeTab = 'overview';
        }

        $this->cockpit = app(RewardCockpitReadModel::class)->snapshot();

        match ($this->activeTab) {
            'customers' => $this->loadCustomers(),
            'operations' => $this->loadOperations(),
            'control' => $this->loadControl(),
            default => $this->loadOverview(),
        };
    }

    private function loadOverview(): void
    {
        $this->policies = RewardProgramPolicyVersion::query()->latest('version')->get();

        $report = app(RewardReconciliationService::class)->reconcile();
        $this->totals = [
            'available' => (int) ($report['summary']['points_balance'] ?? 0),
            'pending' => (int) ($report['summary']['points_pending'] ?? 0),
            'debt' => (int) ($report['summary']['points_debt'] ?? 0),
            'anomalies' => (int) ($report['summary']['anomalies'] ?? 0),
            'users' => (int) ($report['summary']['users'] ?? 0),
        ];

        $this->loadRecentEvents();
    }

    private function loadControl(): void
    {
        $this->policies = RewardProgramPolicyVersion::query()->latest('version')->get();
        $actorIds = $this->policies->flatMap(fn (RewardProgramPolicyVersion $policy): array => [
            $policy->created_by, $policy->submitted_by, $policy->approved_by,
            $policy->activated_by, $policy->retired_by,
        ])->filter()->unique()->values();
        $this->actors = User::query()->whereIn('id', $actorIds)->pluck('name', 'id')->all();
        $this->legacy = config('rewards');
        $this->control = app(RewardSafetyControlReadModel::class)->snapshot();
        $this->report = app(RewardReconciliationService::class)->reconcile();
        $this->audits = RewardAdminAudit::query()->latest('created_at')->limit(200)->get();
    }

    private function loadCustomers(): void
    {
        $perPage = 50;
        $this->balancesPage = max(1, $this->page);
        $all = RewardLoyaltyBalance::query()->with('user')->orderByDesc('points_balance')->get();
        $this->balancesLastPage = max(1, (int) ceil($all->count() / $perPage));
        $this->balancesItems = $all->forPage($this->balancesPage, $perPage)->values()->all();
    }

    private function loadOperations(): void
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

    private function loadRecentEvents(): void
    {
        $this->audits = RewardAdminAudit::query()
            ->where('action', 'like', 'reward_%')
            ->with('actor:id,name,email')
            ->latest('created_at')
            ->limit(15)
            ->get()
            ->map(function (RewardAdminAudit $audit): object {
                return (object) [
                    'created_at' => $audit->created_at,
                    'type' => $audit->action,
                    'customer' => $audit->actor?->name ?? 'User #'.$audit->actor_id,
                    'detail' => ($audit->entity_type ? class_basename($audit->entity_type).' #'.$audit->entity_id : '—')
                        .($audit->reason_code ? ' · '.$audit->reason_code : ''),
                ];
            });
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
                    'created_at' => $g->created_at, 'type' => 'grant',
                    'customer' => $g->user?->name ?? 'User #'.$g->user_id,
                    'detail' => 'Order '.($g->order?->order_number ?? '#'.$g->order_id).' · '.$g->points_awarded.' pts',
                    'state' => $g->state,
                ]);
            }
        }
        if ($filter === null || $filter === 'ledger') {
            foreach (RewardPointLedger::query()->with('user')->latest()->get() as $l) {
                $rows->push((object) [
                    'created_at' => $l->created_at, 'type' => 'ledger',
                    'customer' => $l->user?->name ?? 'User #'.$l->user_id,
                    'detail' => $l->entry_type.' · '.($l->points_delta > 0 ? '+' : '').$l->points_delta.' pts',
                    'state' => null,
                ]);
            }
        }
        if ($filter === null || $filter === 'redemption') {
            foreach (RewardPointRedemption::query()->with('user', 'order')->latest()->get() as $r) {
                $rows->push((object) [
                    'created_at' => $r->created_at, 'type' => 'redemption',
                    'customer' => $r->user?->name ?? 'User #'.$r->user_id,
                    'detail' => 'Order '.($r->order?->order_number ?? '#'.$r->order_id).' · '.$r->requested_points.' pts',
                    'state' => $r->status,
                ]);
            }
        }
        if ($filter === null || $filter === 'reversal') {
            foreach (RewardGrantReversal::query()->with('user')->latest()->get() as $v) {
                $rows->push((object) [
                    'created_at' => $v->created_at, 'type' => 'reversal',
                    'customer' => $v->user?->name ?? 'User #'.$v->user_id,
                    'detail' => $v->basis_type.' · '.$v->points_reversed.' pts reversed',
                    'state' => null,
                ]);
            }
        }

        return $rows->sortByDesc(fn ($r) => $r->created_at?->timestamp ?? 0)->values();
    }
}

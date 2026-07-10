<?php
namespace App\Filament\Resources\WorkerApplications\Pages;

use App\Filament\Resources\WorkerApplications\WorkerApplicationResource;
use App\Models\WorkerApplication;
use App\Services\Workers\WorkerApplicantHandoffService;
use App\Services\Workers\WorkerOnboardingNotificationService;
use App\Services\Workers\WorkerOnboardingRecommendationService;
use App\Services\Workers\WorkerOnboardingService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ListWorkerApplications extends Page
{
    protected static string $resource = WorkerApplicationResource::class;

    protected string $view = 'filament.pages.worker-applications-board';

    public string $search = '';

    public string $tab = 'all';

    public ?int $selectedId = null;

    public string $detailTab = 'overview';

    /** '', 'review', 'checklist', 'handoff', 'email', 'ready', 'reject', 'withdraw' */
    public string $modal = '';

    public string $modalText = '';

    public string $emailKind = 'application_received';

    public string $rejectTemplate = '';

    public function mount(): void
    {
        abort_unless(WorkerApplicationResource::canAccess(), 403);
        $this->selectedId = $this->filteredQuery()->value('id');
    }

    public function updatedSearch(): void
    {
        $this->ensureSelectionVisible();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['all', 'new', 'review', 'missing', 'ready', 'closed'], true) ? $tab : 'all';
        $this->ensureSelectionVisible();
    }

    public function selectRecord(int $id): void
    {
        $this->selectedId = $id;
        $this->detailTab = 'overview';
        $this->modal = '';
    }

    public function setDetailTab(string $t): void
    {
        $this->detailTab = in_array($t, ['overview', 'documents', 'activity'], true) ? $t : 'overview';
    }

    public function openModal(string $m): void
    {
        $this->modal = $m;
        $this->modalText = '';
        $this->emailKind = 'application_received';
        $this->rejectTemplate = '';
    }

    public function updatedRejectTemplate(string $v): void
    {
        if ($v !== '') {
            $this->modalText = $v;
        }
    }

    public function closeModal(): void
    {
        $this->modal = '';
        $this->modalText = '';
    }

    protected function ensureSelectionVisible(): void
    {
        $ids = $this->filteredQuery()->limit(60)->pluck('id');
        if (! $ids->contains($this->selectedId)) {
            $this->selectedId = $ids->first();
        }
    }

    protected function filteredQuery()
    {
        $q = WorkerApplication::query()->withCount('documents');
        $s = trim($this->search);
        if ($s !== '') {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('desired_service_area', 'like', "%{$s}%"));
        }
        match ($this->tab) {
            'new' => $q->whereIn('status', ['application_submitted', 'submitted']),
            'review' => $q->where('status', 'under_admin_review'),
            'missing' => $q->whereHas('documents', fn ($d) => $d->whereIn('status', ['pending', 'rejected', 'expired'])),
            'ready' => $q->where('metadata->owner_activation_status', 'ready_for_owner_approval'),
            'closed' => $q->whereIn('status', ['rejected', 'withdrawn']),
            default => null,
        };

        return $q->latest('submitted_at');
    }

    protected function tabCounts(): array
    {
        return [
            'all' => WorkerApplication::count(),
            'new' => WorkerApplication::whereIn('status', ['application_submitted', 'submitted'])->count(),
            'review' => WorkerApplication::where('status', 'under_admin_review')->count(),
            'missing' => WorkerApplication::whereHas('documents', fn ($d) => $d->whereIn('status', ['pending', 'rejected', 'expired']))->count(),
            'ready' => WorkerApplication::where('metadata->owner_activation_status', 'ready_for_owner_approval')->count(),
            'closed' => WorkerApplication::whereIn('status', ['rejected', 'withdrawn'])->count(),
        ];
    }

    protected function tileScopes(): array
    {
        return [
            'new' => fn ($q) => $q->whereIn('status', ['application_submitted', 'submitted']),
            'review' => fn ($q) => $q->where('status', 'under_admin_review'),
            'missing' => fn ($q) => $q->whereHas('documents', fn ($d) => $d->whereIn('status', ['pending', 'rejected', 'expired'])),
            'ready' => fn ($q) => $q->where('metadata->owner_activation_status', 'ready_for_owner_approval'),
            'closed' => fn ($q) => $q->whereIn('status', ['rejected', 'withdrawn']),
        ];
    }

    /** Real daily counts for the last 7 days, oldest first. */
    protected function sparkSeries(\Closure $scope): array
    {
        $from = now()->subDays(6)->startOfDay();
        $rows = $scope(WorkerApplication::query())->where('submitted_at', '>=', $from)->selectRaw('date(submitted_at) as d, count(*) as c')->groupBy('d')->pluck('c', 'd');

        return collect(range(6, 0))->map(fn ($i) => (int) ($rows[now()->subDays($i)->toDateString()] ?? 0))->all();
    }

    protected function stats(array $tabs): array
    {
        $weekAgo = now()->subDays(7);
        $meta = [
            'new' => ['#0b7cff', '#003b95', 'heroicon-o-inbox-arrow-down'],
            'review' => ['#ffb020', '#5a3100', 'heroicon-o-clock'],
            'missing' => ['#ff3d75', '#5b1028', 'heroicon-o-document-minus'],
            'ready' => ['#33e26f', '#053d1d', 'heroicon-o-shield-check'],
            'closed' => ['#00e5ff', '#003f52', 'heroicon-o-archive-box'],
        ];
        $out = [];
        foreach ($this->tileScopes() as $key => $scope) {
            [$hue, $hue2, $icon] = $meta[$key];
            $out[] = ['key' => $key, 'count' => $tabs[$key], 'delta' => $scope(WorkerApplication::query())->where('submitted_at', '>=', $weekAgo)->count(), 'spark' => $this->sparkSeries($scope), 'hue' => $hue, 'hue2' => $hue2, 'icon' => $icon];
        }

        return $out;
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $rows = $this->filteredQuery()->with('documents')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Name', 'Email', 'Phone', 'Area', 'Vehicle', 'Status', 'Submitted at', 'Documents total', 'Documents approved']);
            foreach ($rows as $a) {
                fputcsv($out, [$a->id, $a->name, $a->email, $a->phone, $a->desired_service_area, $a->vehicle_type, $a->status, $a->submitted_at?->toDateTimeString(), $a->documents->count(), $a->documents->where('status', 'approved')->count()]);
            }
            fclose($out);
        }, 'worker-applications-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    /** 7-step pipeline; contract + cockpit are honestly locked in current scope. */
    public function steps(WorkerApplication $a): array
    {
        $docsTotal = $a->documents_count ?? $a->documents()->count();
        $docsMissing = $a->documents()->whereIn('status', ['pending', 'rejected', 'expired'])->exists();
        $ready = ($a->metadata['owner_activation_status'] ?? 'blocked') === 'ready_for_owner_approval';
        $closed = in_array($a->status, ['rejected', 'withdrawn'], true);
        $inReview = $a->status === 'under_admin_review';

        return [
            ['label' => __('bikube.worker_board.step_submitted'), 'state' => 'done'],
            ['label' => __('bikube.worker_board.step_profile'), 'state' => $a->user_id ? 'done' : 'pending'],
            ['label' => __('bikube.worker_board.step_documents'), 'state' => $docsTotal === 0 ? 'pending' : ($docsMissing ? 'current' : 'done')],
            ['label' => __('bikube.worker_board.step_admin_review'), 'state' => $closed ? 'danger' : ($ready ? 'done' : ($inReview ? 'current' : 'pending'))],
            ['label' => __('bikube.worker_board.step_owner_approval'), 'state' => $closed ? 'pending' : ($ready ? 'current' : 'pending')],
            ['label' => __('bikube.worker_board.step_contract'), 'state' => 'locked'],
            ['label' => __('bikube.worker_board.step_cockpit'), 'state' => 'locked'],
        ];
    }

    public function docProgress(WorkerApplication $a): array
    {
        $total = $a->documents_count ?? $a->documents()->count();
        $ok = $a->documents()->where('status', 'approved')->count();

        return ['ok' => $ok, 'total' => $total, 'pct' => $total > 0 ? (int) round($ok * 100 / $total) : 0];
    }

    protected function getViewData(): array
    {
        $tabs = $this->tabCounts();
        $sel = $this->selectedId ? WorkerApplication::withCount('documents')->with(['documents' => fn ($q) => $q->orderBy('document_type'), 'events' => fn ($q) => $q->latest('created_at')->limit(12)])->find($this->selectedId) : null;

        return [
            'stats' => $this->stats($tabs),
            'tabs' => $tabs,
            'apps' => $this->filteredQuery()->limit(60)->get(),
            'sel' => $sel,
            'selEval' => $sel ? app(WorkerOnboardingRecommendationService::class)->evaluate($sel) : null,
            'canManage' => auth()->user()?->can('admin.people.manage') ?? false,
            'emailKinds' => WorkerOnboardingNotificationService::KINDS,
        ];
    }

    protected function selected(): ?WorkerApplication
    {
        return $this->selectedId ? WorkerApplication::find($this->selectedId) : null;
    }

    protected function guardManage(): bool
    {
        if (! (auth()->user()?->can('admin.people.manage') ?? false)) {
            Notification::make()->title(__('bikube.worker_board.n_forbidden'))->danger()->send();

            return false;
        }

        return true;
    }

    protected function runAction(callable $fn, string $successKey = 'bikube.worker_board.n_done'): void
    {
        try {
            $fn();
            $this->closeModal();
            Notification::make()->title(__($successKey))->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first() ?? $e->getMessage())->danger()->send();
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title(__('bikube.worker_board.n_failed'))->danger()->send();
        }
    }

    public function actMarkReview(): void
    {
        if (! $this->guardManage() || ! ($a = $this->selected())) {
            return;
        }
        $this->runAction(fn () => app(WorkerOnboardingService::class)->markUnderReview($a, auth()->user(), $this->modalText ?: null));
    }

    public function actPrepareChecklist(): void
    {
        if (! $this->guardManage() || ! ($a = $this->selected())) {
            return;
        }
        $this->runAction(fn () => app(WorkerOnboardingService::class)->prepareW2DocumentChecklist($a, auth()->user(), $this->modalText ?: null));
    }

    public function actHandoff(): void
    {
        if (! $this->guardManage() || ! ($a = $this->selected())) {
            return;
        }
        $this->runAction(fn () => app(WorkerApplicantHandoffService::class)->completeInitialHandoff($a, auth()->user(), true));
    }

    public function actSendEmail(): void
    {
        if (! $this->guardManage() || ! ($a = $this->selected())) {
            return;
        }
        $kind = in_array($this->emailKind, WorkerOnboardingNotificationService::KINDS, true) ? $this->emailKind : 'application_received';
        $this->runAction(fn () => app(WorkerOnboardingNotificationService::class)->send($a, auth()->user(), $kind, $this->modalText ?: null), 'bikube.worker_board.n_email_sent');
    }

    public function actRefresh(): void
    {
        if (! $this->guardManage() || ! ($a = $this->selected())) {
            return;
        }
        $this->runAction(fn () => app(WorkerOnboardingRecommendationService::class)->refreshMetadata($a, auth()->user()));
    }

    public function actMarkReady(): void
    {
        if (! $this->guardManage() || ! ($a = $this->selected())) {
            return;
        }
        $this->runAction(fn () => app(WorkerOnboardingRecommendationService::class)->markReadyForOwnerApproval($a, auth()->user(), $this->modalText));
    }

    public function actReject(): void
    {
        if (! $this->guardManage() || ! ($a = $this->selected())) {
            return;
        }
        $this->runAction(fn () => app(WorkerOnboardingService::class)->reject($a, auth()->user(), $this->modalText));
    }

    public function actWithdraw(): void
    {
        if (! $this->guardManage() || ! ($a = $this->selected())) {
            return;
        }
        $this->runAction(fn () => app(WorkerOnboardingService::class)->withdraw($a, auth()->user(), $this->modalText ?: null));
    }

    public function getTitle(): string
    {
        return __('bikube.worker_board.title');
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }
}

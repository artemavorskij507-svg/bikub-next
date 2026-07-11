<?php

namespace App\Filament\Resources\WorkerDocuments\Pages;

use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Filament\Resources\WorkerDocuments\WorkerDocumentResource;
use App\Models\WorkerDocument;
use App\Services\Support\SupportTicketService;
use App\Services\Workers\WorkerDocumentReviewService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Validation\ValidationException;

class ListWorkerDocuments extends Page
{
    protected static string $resource = WorkerDocumentResource::class;

    protected string $view = 'filament.pages.worker-documents-board';

    public string $search = '';

    public string $tab = 'all';

    public ?int $selectedId = null;

    /** '', 'approve', 'reject', 'replace', 'notrequired', 'ticket' */
    public string $modal = '';

    public string $modalText = '';

    public string $mCompliance = 'controlled_pilot_verified';

    public string $mRisk = 'low';

    public string $mExpires = '';

    public string $mSubject = '';

    public string $mSummary = '';

    private ?array $countsCache = null;

    private ?array $statsCache = null;

    public function mount(): void
    {
        abort_unless(WorkerDocumentResource::canAccess(), 403);
        $this->selectedId = $this->filteredQuery()->value('id');
    }

    public function updatedSearch(): void
    {
        $this->ensureSelectionVisible();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['all', 'review', 'requested', 'approved', 'issues'], true) ? $tab : 'all';
        $this->ensureSelectionVisible();
    }

    public function selectRecord(int $id): void
    {
        $this->selectedId = $id;
        $this->modal = '';
    }

    public function openModal(string $modal): void
    {
        $this->modal = in_array($modal, ['approve', 'reject', 'replace', 'notrequired', 'ticket'], true) ? $modal : '';
        $this->modalText = '';
        $this->mCompliance = 'controlled_pilot_verified';
        $this->mRisk = 'low';
        $this->mExpires = '';
        $doc = $this->selected();
        $this->mSubject = $doc ? __('bikube.worker_docs.ticket_subject_default', ['id' => $doc->id]) : '';
        $this->mSummary = '';
    }

    public function closeModal(): void
    {
        $this->modal = '';
    }

    public function filteredQuery()
    {
        return WorkerDocument::query()
            ->with(['application', 'media'])
            ->when(trim($this->search) !== '', function ($q) {
                // "ilike": PostgreSQL "like" is case-sensitive; search must not be.
                $s = '%'.trim($this->search).'%';
                $q->where(function ($q) use ($s) {
                    $q->where('document_type', 'ilike', $s)
                        ->orWhereHas('application', fn ($a) => $a->where('name', 'ilike', $s)->orWhere('email', 'ilike', $s));
                });
            })
            ->when($this->tab === 'review', fn ($q) => $q->where('status', 'submitted'))
            ->when($this->tab === 'requested', fn ($q) => $q->where('status', 'pending'))
            ->when($this->tab === 'approved', fn ($q) => $q->where('status', 'approved'))
            ->when($this->tab === 'issues', fn ($q) => $q->whereIn('status', ['rejected', 'expired']))
            ->orderByRaw("case status when 'submitted' then 0 when 'rejected' then 1 when 'expired' then 2 when 'pending' then 3 else 4 end")
            ->orderByDesc('updated_at');
    }

    public function tabCounts(): array
    {
        if ($this->countsCache !== null) {
            return $this->countsCache;
        }

        // One aggregate query instead of five separate count() round-trips.
        $r = WorkerDocument::query()->toBase()->selectRaw("
            count(*) as c_all,
            sum(case when status = 'submitted' then 1 else 0 end) as c_review,
            sum(case when status = 'pending' then 1 else 0 end) as c_requested,
            sum(case when status = 'approved' then 1 else 0 end) as c_approved,
            sum(case when status in ('rejected','expired') then 1 else 0 end) as c_issues
        ")->first();

        return $this->countsCache = [
            'all' => (int) ($r->c_all ?? 0),
            'review' => (int) ($r->c_review ?? 0),
            'requested' => (int) ($r->c_requested ?? 0),
            'approved' => (int) ($r->c_approved ?? 0),
            'issues' => (int) ($r->c_issues ?? 0),
        ];
    }

    public function stats(): array
    {
        if ($this->statsCache !== null) {
            return $this->statsCache;
        }

        $counts = $this->tabCounts();

        // One grouped query for all status sparklines instead of one per tile.
        $rows = WorkerDocument::query()->toBase()
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('date(created_at) as d, status, count(*) as c')
            ->groupBy('d', 'status')->get();

        $series = function (array $statuses) use ($rows): array {
            $byDate = [];
            foreach ($rows as $row) {
                if (in_array($row->status, $statuses, true)) {
                    $byDate[$row->d] = ($byDate[$row->d] ?? 0) + (int) $row->c;
                }
            }
            $out = [];
            for ($i = 6; $i >= 0; $i--) {
                $out[] = (int) ($byDate[now()->subDays($i)->toDateString()] ?? 0);
            }

            return $out;
        };

        $evidenceRows = WorkerDocument::query()->whereHas('media')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('date(created_at) as d, count(*) as c')
            ->groupBy('d')->pluck('c', 'd');
        $evidenceSpark = [];
        for ($i = 6; $i >= 0; $i--) {
            $evidenceSpark[] = (int) ($evidenceRows[now()->subDays($i)->toDateString()] ?? 0);
        }

        return $this->statsCache = [
            ['key' => 'review', 'label' => __('bikube.worker_docs.tile_review'), 'value' => $counts['review'], 'spark' => $series(['submitted']), 'h' => '#0b7cff', 'h2' => '#003b95'],
            ['key' => 'requested', 'label' => __('bikube.worker_docs.tile_requested'), 'value' => $counts['requested'], 'spark' => $series(['pending']), 'h' => '#ffb020', 'h2' => '#5a3100'],
            ['key' => 'approved', 'label' => __('bikube.worker_docs.tile_approved'), 'value' => $counts['approved'], 'spark' => $series(['approved']), 'h' => '#33e26f', 'h2' => '#053d1d'],
            ['key' => 'issues', 'label' => __('bikube.worker_docs.tile_issues'), 'value' => $counts['issues'], 'spark' => $series(['rejected', 'expired']), 'h' => '#ff3d75', 'h2' => '#5b1028'],
            ['key' => 'evidence', 'label' => __('bikube.worker_docs.tile_evidence'), 'value' => WorkerDocument::whereHas('media')->count(), 'spark' => $evidenceSpark, 'h' => '#00e5ff', 'h2' => '#003f52'],
        ];
    }

    public function selected(): ?WorkerDocument
    {
        return $this->selectedId
            ? WorkerDocument::with(['application', 'media', 'supportTickets'])->find($this->selectedId)
            : null;
    }

    public static function docTypeLabel(?string $type): string
    {
        $key = 'bikube.worker_admin.doc_'.$type;
        $label = __($key);

        return $label === $key ? str((string) $type)->replace('_', ' ')->title()->toString() : $label;
    }

    /** Never render a raw "bikube." key: fall back to humanized value for historical free-form states. */
    public static function complianceLabel(?string $value): string
    {
        if (blank($value)) {
            return __('bikube.worker_docs.not_evaluated');
        }
        $key = 'bikube.worker_docs.c_'.$value;
        $label = __($key);

        return $label === $key ? str((string) $value)->replace('_', ' ')->ucfirst()->toString() : $label;
    }

    public static function riskLabel(?string $value): string
    {
        if (blank($value)) {
            return __('bikube.worker_docs.not_evaluated');
        }
        $key = 'bikube.worker_docs.r_'.$value;
        $label = __($key);

        return $label === $key ? str((string) $value)->replace('_', ' ')->ucfirst()->toString() : $label;
    }

    public static function statusHex(?string $status): array
    {
        return match ($status) {
            'submitted' => ['#38bdf8', 'rgba(56,189,248,.14)'],
            'approved' => ['#34d399', 'rgba(52,211,153,.14)'],
            'rejected' => ['#f87171', 'rgba(248,113,113,.14)'],
            'expired' => ['#94a3b8', 'rgba(148,163,184,.14)'],
            default => ['#fbbf24', 'rgba(251,191,36,.14)'],
        };
    }

    private function runAction(\Closure $fn): void
    {
        if (! (auth()->user()?->can('admin.people.manage') ?? false)) {
            Notification::make()->title(__('bikube.worker_board.n_forbidden'))->danger()->send();

            return;
        }

        try {
            $fn();
            $this->modal = '';
            $this->modalText = '';
            // Keep list and detail consistent: if the action moved the document
            // out of the current tab filter, advance selection to the next visible item.
            $this->countsCache = $this->statsCache = null;
            $this->ensureSelectionVisible();
            Notification::make()->title(__('bikube.worker_board.n_done'))->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();
        }
    }

    public function actApprove(): void
    {
        $doc = $this->selected();
        if (! $doc) {
            return;
        }
        if (trim($this->mExpires) !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($this->mExpires))) {
            Notification::make()->title(__('bikube.worker_docs.n_bad_date'))->danger()->send();

            return;
        }
        $this->runAction(fn () => app(WorkerDocumentReviewService::class)->approve($doc, auth()->user(), [
            'verification_note' => $this->modalText,
            'compliance_status' => $this->mCompliance,
            'risk_level' => $this->mRisk,
            'expires_at' => trim($this->mExpires) !== '' ? $this->mExpires : null,
        ]));
    }

    public function actReject(): void
    {
        $doc = $this->selected();
        if (! $doc) {
            return;
        }
        $this->runAction(fn () => app(WorkerDocumentReviewService::class)->reject($doc, auth()->user(), ['rejection_reason' => $this->modalText]));
    }

    public function actReplace(): void
    {
        $doc = $this->selected();
        if (! $doc) {
            return;
        }
        $this->runAction(fn () => app(WorkerDocumentReviewService::class)->requestReplacement($doc, auth()->user(), ['reason' => $this->modalText]));
    }

    public function actNotRequired(): void
    {
        $doc = $this->selected();
        if (! $doc || ! in_array($doc->document_type, ['driver_license', 'vehicle_registration', 'insurance', 'other'], true)) {
            return;
        }
        $this->runAction(fn () => app(WorkerDocumentReviewService::class)->markNotRequired($doc, auth()->user(), ['reason' => $this->modalText]));
    }

    public function actTicket(): void
    {
        $doc = $this->selected();
        if (! $doc) {
            return;
        }
        if (trim($this->mSubject) === '') {
            Notification::make()->title(__('bikube.worker_docs.n_subject_required'))->danger()->send();

            return;
        }
        $service = app(SupportTicketService::class);
        $ticket = $service->createTicket([
            'subject' => $this->mSubject,
            'summary' => filled($this->mSummary) ? $this->mSummary : null,
            'category' => 'document_issue',
            'priority' => 'normal',
            'source' => 'admin',
            'visibility' => 'internal',
            'worker_document_id' => $doc->id,
            'worker_profile_id' => $doc->worker_profile_id,
        ], auth()->user());
        if (trim($this->modalText) !== '') {
            $service->addMessage($ticket, ['body' => $this->modalText, 'message_type' => 'internal_note', 'visibility' => 'internal'], auth()->user());
        }
        $this->modal = '';
        Notification::make()->title(__('bikube.worker_docs.n_ticket_created', ['number' => $ticket->ticket_number]))->success()->send();
        $this->redirect(SupportTicketResource::getUrl('view', ['record' => $ticket]));
    }

    public function exportCsv()
    {
        $rows = $this->filteredQuery()->get();

        return response()->streamDownload(function () use ($rows) {
            echo "\xEF\xBB\xBF";
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', __('bikube.worker_docs.csv_applicant'), __('bikube.worker_docs.csv_type'), __('bikube.worker_docs.csv_status'), __('bikube.worker_docs.csv_required'), __('bikube.worker_docs.csv_evidence'), __('bikube.worker_docs.csv_compliance'), __('bikube.worker_docs.csv_risk'), __('bikube.worker_docs.csv_expires'), __('bikube.worker_docs.csv_updated')]);
            foreach ($rows as $d) {
                $applicant = $d->application?->name.' <'.($d->application?->email ?? '—').'>';
                if (preg_match('/^[=+\-@]/', $applicant)) {
                    $applicant = "'".$applicant; // spreadsheet formula-injection guard
                }
                fputcsv($out, [
                    $d->id,
                    $applicant,
                    self::docTypeLabel($d->document_type),
                    __('bikube.worker_docs.st_'.$d->status),
                    $d->required ? '1' : '0',
                    $d->hasMedia('worker_documents') ? '1' : '0',
                    filled($d->compliance_status) ? self::complianceLabel($d->compliance_status) : '',
                    filled($d->risk_level) ? self::riskLabel($d->risk_level) : '',
                    $d->expires_at?->toDateString() ?? '',
                    $d->updated_at?->toDateTimeString() ?? '',
                ]);
            }
            fclose($out);
        }, 'worker-documents-'.now()->format('Y-m-d-Hi').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function ensureSelectionVisible(): void
    {
        $ids = $this->filteredQuery()->pluck('id');
        if (! $ids->contains($this->selectedId)) {
            $this->selectedId = $ids->first();
        }
    }

    public function getTitle(): string
    {
        return __('bikube.worker_docs.title');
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

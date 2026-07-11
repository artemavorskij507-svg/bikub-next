<?php
namespace App\Filament\Resources\WorkerDocuments\Pages;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Filament\Resources\WorkerDocuments\WorkerDocumentResource;
use App\Services\Support\SupportTicketService;
use App\Services\Workers\WorkerDocumentReviewService;
use Filament\Actions\Action;
use Filament\Forms\Components\{DatePicker,Select,Textarea,TextInput};
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditWorkerDocument extends EditRecord
{
    protected static string $resource = WorkerDocumentResource::class;

    public function getTitle(): string
    {
        return __('bikube.worker_docs.edit_title');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (array_key_exists('metadata', $data)) {
            $data['metadata'] = array_merge($this->record->metadata ?? [], array_filter($data['metadata'], fn ($v) => $v !== null));
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $changed = collect($this->record->getChanges())->except(['updated_at'])->keys()->values()->all();
        if ($changed === []) {
            return;
        }
        // Mirrors WorkerDocumentReviewService::record(): audit event on the parent application.
        $application = $this->record->application;
        if ($application) {
            $application->events()->create([
                'actor_type' => get_class(auth()->user()),
                'actor_id' => auth()->id(),
                'event_type' => 'worker_document.updated_by_admin',
                'from_status' => $this->record->status,
                'to_status' => $this->record->status,
                'payload' => ['worker_document_id' => $this->record->id, 'document_type' => $this->record->document_type, 'fields' => $changed, 'not_activation' => true, 'not_dispatch' => true, 'not_payout' => true],
                'note' => implode(', ', $changed),
                'created_at' => now(),
            ]);
        }
        Notification::make()->title(__('bikube.worker_docs.n_saved'))->success()->send();
    }

    private function canManage(): bool
    {
        return auth()->user()?->can('admin.people.manage') ?? false;
    }

    /** Run a review-service call with ValidationException -> danger notification, then refresh the page state. */
    private function review(\Closure $fn): void
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

            return;
        }
        $this->record = $this->record->fresh(['application', 'media', 'supportTickets']);
        $this->fillForm();
        Notification::make()->title(__('bikube.worker_board.n_done'))->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')->label(fn () => __('bikube.worker_docs.act_approve'))->icon('heroicon-o-check-circle')->color('success')
                ->visible(fn () => $this->canManage() && in_array($this->record->status, ['pending', 'submitted', 'rejected', 'expired'], true))
                ->modalDescription(fn () => __('bikube.worker_docs.approve_desc'))
                ->schema([
                    Textarea::make('verification_note')->label(fn () => __('bikube.worker_docs.f_note'))->required(),
                    Select::make('compliance_status')->label(fn () => __('bikube.worker_docs.f_compliance'))->options([
                        'controlled_pilot_verified' => __('bikube.worker_docs.c_controlled_pilot_verified'),
                        'verified' => __('bikube.worker_docs.c_verified'),
                        'needs_legal_review' => __('bikube.worker_docs.c_needs_legal_review'),
                        'needs_insurance_review' => __('bikube.worker_docs.c_needs_insurance_review'),
                    ])->default('controlled_pilot_verified')->required()->native(false),
                    Select::make('risk_level')->label(fn () => __('bikube.worker_docs.f_risk'))->options([
                        'low' => __('bikube.worker_docs.r_low'),
                        'medium' => __('bikube.worker_docs.r_medium'),
                        'high' => __('bikube.worker_docs.r_high'),
                        'blocked' => __('bikube.worker_docs.r_blocked'),
                    ])->default('low')->required()->native(false),
                    DatePicker::make('expires_at')->label(fn () => __('bikube.worker_docs.f_expires_opt'))->native(false),
                ])
                ->action(fn (array $data) => $this->review(fn () => app(WorkerDocumentReviewService::class)->approve($this->record, auth()->user(), [
                    'verification_note' => $data['verification_note'] ?? '',
                    'compliance_status' => $data['compliance_status'] ?? 'controlled_pilot_verified',
                    'risk_level' => $data['risk_level'] ?? 'low',
                    'expires_at' => $data['expires_at'] ?? null,
                ]))),
            Action::make('reject')->label(fn () => __('bikube.worker_docs.act_reject'))->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn () => $this->canManage() && $this->record->status !== 'rejected')
                ->modalDescription(fn () => __('bikube.worker_docs.reject_desc'))
                ->schema([Textarea::make('rejection_reason')->label(fn () => __('bikube.worker_board.m_reason_required'))->required()])
                ->action(fn (array $data) => $this->review(fn () => app(WorkerDocumentReviewService::class)->reject($this->record, auth()->user(), ['rejection_reason' => $data['rejection_reason'] ?? '']))),
            Action::make('requestReplacement')->label(fn () => __('bikube.worker_docs.act_replace'))->icon('heroicon-o-arrow-path')->color('warning')
                ->visible(fn () => $this->canManage() && $this->record->status !== 'rejected')
                ->modalDescription(fn () => __('bikube.worker_docs.replace_desc'))
                ->schema([Textarea::make('reason')->label(fn () => __('bikube.worker_board.m_reason_required'))->required()])
                ->action(fn (array $data) => $this->review(fn () => app(WorkerDocumentReviewService::class)->requestReplacement($this->record, auth()->user(), ['reason' => $data['reason'] ?? '']))),
            Action::make('markNotRequired')->label(fn () => __('bikube.worker_docs.act_not_required'))->icon('heroicon-o-no-symbol')->color('gray')
                ->visible(fn () => $this->canManage()
                    && in_array($this->record->document_type, ['driver_license', 'vehicle_registration', 'insurance', 'other'], true)
                    && ! ($this->record->status === 'approved' && $this->record->compliance_status === 'not_required'))
                ->modalDescription(fn () => __('bikube.worker_docs.not_required_desc'))
                ->schema([Textarea::make('reason')->label(fn () => __('bikube.worker_board.m_reason_required'))->required()])
                ->action(fn (array $data) => $this->review(fn () => app(WorkerDocumentReviewService::class)->markNotRequired($this->record, auth()->user(), ['reason' => $data['reason'] ?? '']))),
            Action::make('download')->label(fn () => __('bikube.worker_docs.act_download'))->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->url(fn () => route('admin.worker-documents.download', $this->record))->openUrlInNewTab()
                ->visible(fn () => (auth()->user()?->can('admin.people.documents.download') ?? false) && $this->record->hasMedia('worker_documents')),
            Action::make('supportTicket')->label(fn () => __('bikube.worker_docs.act_ticket'))->icon('heroicon-o-lifebuoy')->color('gray')
                ->schema([
                    TextInput::make('subject')->label(fn () => __('bikube.worker_docs.t_subject'))->default(fn () => __('bikube.worker_docs.ticket_subject_default', ['id' => $this->record->id]))->required(),
                    Textarea::make('summary')->label(fn () => __('bikube.worker_docs.t_summary')),
                    Textarea::make('internal_note')->label(fn () => __('bikube.worker_docs.t_internal_note')),
                ])
                ->action(function (array $data) {
                    $service = app(SupportTicketService::class);
                    $ticket = $service->createTicket([
                        'subject' => $data['subject'],
                        'summary' => filled($data['summary'] ?? null) ? $data['summary'] : null,
                        'category' => 'document_issue',
                        'priority' => 'normal',
                        'source' => 'admin',
                        'visibility' => 'internal',
                        'worker_document_id' => $this->record->id,
                        'worker_profile_id' => $this->record->worker_profile_id,
                    ], auth()->user());
                    if (filled($data['internal_note'] ?? null)) {
                        $service->addMessage($ticket, ['body' => $data['internal_note'], 'message_type' => 'internal_note', 'visibility' => 'internal'], auth()->user());
                    }
                    Notification::make()->title(__('bikube.worker_docs.n_ticket_created', ['number' => $ticket->ticket_number]))->success()->send();
                    $this->redirect(SupportTicketResource::getUrl('view', ['record' => $ticket]));
                }),
        ];
    }
}

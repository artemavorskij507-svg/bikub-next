<?php
namespace App\Filament\Resources\WorkerApplications\Pages;
use App\Filament\Resources\WorkerApplications\WorkerApplicationResource;
use App\Services\Workers\WorkerOnboardingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
class EditWorkerApplication extends EditRecord {
 protected static string $resource=WorkerApplicationResource::class;
 public function getTitle(): string { return __('bikube.worker_edit.title'); }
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
  if ($changed !== []) {
   app(WorkerOnboardingService::class)->recordApplicationEvent($this->record, 'application.updated_by_admin', $this->record->status, $this->record->status, ['fields' => $changed]);
   Notification::make()->title(__('bikube.worker_edit.n_saved'))->success()->send();
  }
 }
 protected function getHeaderActions():array{return [

  Action::make('recordTypedAcceptance')->label(fn()=>__('bikube.worker_edit.act_typed_acceptance'))->color('warning')->icon('heroicon-o-pencil-square')->visible(fn()=>in_array($this->record->status,['application_submitted','submitted','under_admin_review'],true)&&!($this->record->metadata['typed_acceptance_recorded']??false)&&(auth()->user()?->can('admin.people.manage')??false))->schema([TextInput::make('typed_worker_full_name')->label(fn()=>__('bikube.worker_edit.ta_full_name'))->required(),TextInput::make('terms_version')->label(fn()=>__('bikube.worker_edit.ta_terms_version'))->default('BIKUBE_V1_WORKER_AGREEMENT_DRAFT')->required(),TextInput::make('sop_version')->label(fn()=>__('bikube.worker_edit.ta_sop_version'))->default('BIKUBE_V1_WORKER_SOP')->required(),TextInput::make('safety_rules_version')->label(fn()=>__('bikube.worker_edit.ta_safety_version'))->default('BIKUBE_V1_DELIVERY_BULKY_PILOT_SOP')->required(),Checkbox::make('accepted_terms')->label(fn()=>__('bikube.worker_edit.ta_accept_terms'))->required(),Checkbox::make('accepted_sop')->label(fn()=>__('bikube.worker_edit.ta_accept_sop'))->required(),Checkbox::make('understands_not_bankid')->label(fn()=>__('bikube.worker_edit.ta_not_bankid'))->required(),Textarea::make('admin_note')->label(fn()=>__('bikube.worker_edit.ta_admin_note'))->required()])->modalDescription(fn()=>__('bikube.worker_edit.ta_desc'))->action(function(array $data){app(WorkerOnboardingService::class)->recordTypedAcceptance($this->record,auth()->user(),$data);Notification::make()->title(__('bikube.worker_edit.n_ta_recorded'))->success()->send();$this->refreshFormData(['metadata']);}),
  Action::make('markUnderReview')->label(fn()=>__('bikube.worker_board.act_mark_review'))->icon('heroicon-o-eye')->visible(fn()=>in_array($this->record->status,['application_submitted','submitted'],true))->schema([Textarea::make('note')->label(fn()=>__('bikube.worker_board.m_note_optional'))->nullable()])->action(function(array $data){app(WorkerOnboardingService::class)->markUnderReview($this->record,auth()->user(),$data['note']??null);Notification::make()->title(__('bikube.worker_edit.n_marked_review'))->success()->send();$this->refreshFormData(['status','decision_reason','reviewed_at','reviewed_by_user_id']);}),
  Action::make('prepareW2Checklist')->label(fn()=>__('bikube.worker_board.act_prepare_checklist'))->icon('heroicon-o-clipboard-document-list')->color('info')->visible(fn()=>($this->record->status==='under_admin_review')&&$this->record->documents()->count()===0)->schema([Textarea::make('note')->label(fn()=>__('bikube.worker_board.m_note_optional'))->helperText(fn()=>__('bikube.worker_edit.scope_note'))->nullable()])->action(function(array $data){$docs=app(WorkerOnboardingService::class)->prepareW2DocumentChecklist($this->record,auth()->user(),$data['note']??null);Notification::make()->title(__('bikube.worker_edit.n_checklist_prepared'))->body(__('bikube.worker_edit.n_checklist_body',['count'=>count($docs)]))->success()->send();$this->refreshFormData(['metadata']);}),
  Action::make('reject')->label(fn()=>__('bikube.worker_board.act_reject'))->icon('heroicon-o-x-circle')->color('danger')->visible(fn()=>in_array($this->record->status,['application_submitted','submitted','under_admin_review'],true))->schema([Textarea::make('reason')->label(fn()=>__('bikube.worker_board.m_reason_required'))->required()])->action(function(array $data){app(WorkerOnboardingService::class)->reject($this->record,auth()->user(),$data['reason']);Notification::make()->title(__('bikube.worker_edit.n_rejected'))->warning()->send();$this->refreshFormData(['status','decision_reason','reviewed_at','reviewed_by_user_id']);}),
  Action::make('withdraw')->label(fn()=>__('bikube.worker_board.act_withdraw'))->icon('heroicon-o-archive-box')->color('gray')->visible(fn()=>in_array($this->record->status,['application_submitted','submitted','under_admin_review'],true))->schema([Textarea::make('reason')->label(fn()=>__('bikube.worker_board.m_note_optional'))->nullable()])->action(function(array $data){app(WorkerOnboardingService::class)->withdraw($this->record,auth()->user(),$data['reason']??null);Notification::make()->title(__('bikube.worker_edit.n_withdrawn'))->success()->send();$this->refreshFormData(['status','decision_reason','reviewed_at','reviewed_by_user_id']);}),
 ];}}

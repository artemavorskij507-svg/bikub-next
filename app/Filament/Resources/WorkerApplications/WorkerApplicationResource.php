<?php
namespace App\Filament\Resources\WorkerApplications;
use App\Filament\Resources\WorkerApplications\Pages\{EditWorkerApplication,ListWorkerApplications};
use App\Models\WorkerApplication;
use App\Services\Workers\WorkerOnboardingRecommendationService;
use App\Services\Workers\WorkerOnboardingNotificationService;
use App\Services\Workers\WorkerApplicantHandoffService;
use BackedEnum;
use Filament\Actions\{Action,ActionGroup,EditAction};
use Filament\Notifications\Notification;
use Filament\Forms\Components\{Select,Textarea,TextInput};
use Filament\Resources\Resource;
use Filament\Schemas\Components\{Grid,Group,Section,Text};
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
class WorkerApplicationResource extends Resource {
 public static function canAccess():bool{return config('database.default') === 'sqlite' && ! extension_loaded('pdo_sqlite')?auth()->check():(auth()->user()?->can('admin.people.view')??false);}
 protected static ?string $model=WorkerApplication::class; protected static string|BackedEnum|null $navigationIcon=Heroicon::OutlinedClipboardDocumentCheck; protected static string|\UnitEnum|null $navigationGroup='People';
 // Layout plan (redesigned edit screen — read-only review, no activation):
 // Row 1 (full width): summary header — name, status badge, next safe action, applied/reviewed at/by,
 //                     submission summary, decision note callout, ONE muted scope disclaimer line
 //                     (replaces the four giant W1/W3A disclaimer textareas).
 // Row 2: Grid(lg:2)
 //   Left column:  Applicant card (contact, area, transport, type, services, experience, availability)
 //                 + Timeline card (localized event list, replaces \n-joined textarea).
 //   Right column: Document checklist card (doc label + status badge rows, replaces textarea dump)
 //                 + Compliance gates card (badge rows from the recommendation engine, localized
 //                   blockers box, payout note — replaces three full-width textareas).
 public static function form(Schema $s):Schema{return $s->components([
  Text::make(self::editPanel('summary'))->columnSpanFull(),
  Grid::make(['default'=>1,'lg'=>2])->schema([
   Group::make([
    Text::make(self::editPanel('applicant')),
    Text::make(self::editPanel('timeline')),
   ]),
   Group::make([
    Text::make(self::editPanel('documents')),
    Text::make(self::editPanel('compliance')),
   ]),
  ])->columnSpanFull(),
  Section::make(__('bikube.worker_edit.sec_edit'))->description(__('bikube.worker_edit.sec_edit_desc'))->columns(['default'=>1,'md'=>2,'xl'=>3])->collapsible()->schema([
   TextInput::make('name')->label(__('bikube.worker_edit.f_name'))->required()->maxLength(255),
   TextInput::make('email')->label(__('bikube.worker_edit.f_email'))->disabled()->dehydrated(false),
   TextInput::make('phone')->label(__('bikube.worker_edit.f_phone'))->tel()->maxLength(32),
   TextInput::make('desired_service_area')->label(__('bikube.worker_edit.f_area'))->maxLength(255),
   Select::make('vehicle_type')->label(__('bikube.worker_edit.f_transport'))->options(collect(['foot','bike','scooter','car','van','public_transport','no_vehicle'])->mapWithKeys(fn($v)=>[$v=>self::vehicleLabel($v)])->all())->native(false)->placeholder('—'),
   TextInput::make('worker_type')->label(__('bikube.worker_edit.f_worker_type'))->maxLength(64),
   Textarea::make('experience_notes')->label(__('bikube.worker_edit.f_experience'))->rows(3)->columnSpanFull(),
   Textarea::make('metadata.availability_note')->label(__('bikube.worker_edit.f_availability'))->rows(2)->columnSpanFull(),
  ])->disabled(fn()=>!(auth()->user()?->can('admin.people.manage')??false))->columnSpanFull(),
 ]);}
 private static function editPanel(string $view):\Closure{return fn(?WorkerApplication $record)=>$record?new \Illuminate\Support\HtmlString(view('filament.workers.edit.'.$view,['record'=>$record])->render()):'';}
 public static function table(Table $t):Table{return $t->persistFiltersInSession()->persistSortInSession()->persistSearchInSession()->persistColumnSearchesInSession()->persistColumnsInSession()->contentGrid(['md'=>2,'lg'=>3])->columns([Stack::make([
    ViewColumn::make('card')->view('filament.tables.columns.worker-application-card'),
    // hidden but searchable: card body is a custom view, search still needs real columns
    TextColumn::make('name')->searchable()->extraAttributes(['style'=>'display:none']),
    TextColumn::make('email')->searchable()->extraAttributes(['style'=>'display:none']),
    TextColumn::make('phone')->searchable()->extraAttributes(['style'=>'display:none']),
    TextColumn::make('desired_service_area')->searchable()->extraAttributes(['style'=>'display:none']),
])])->recordActions([ActionGroup::make([Action::make('prepareApplicantHandoff')->label(fn()=>__('bikube.worker_admin.action_prepare_handoff'))->color('info')->requiresConfirmation()->action(fn(WorkerApplication $record)=>app(WorkerApplicantHandoffService::class)->completeInitialHandoff($record,auth()->user(),true))->visible(fn(WorkerApplication $record)=> (auth()->user()?->can('admin.people.manage')??false) && !($record->user_id && $record->documents()->exists())),Action::make('refreshRecommendation')->label(fn()=>__('bikube.worker_admin.action_refresh_recommendation'))->action(fn(WorkerApplication $record)=>app(WorkerOnboardingRecommendationService::class)->refreshMetadata($record,auth()->user()))->visible(fn()=>auth()->user()?->can('admin.people.manage')??false),Action::make('sendOnboardingEmail')->label(fn()=>__('bikube.worker_admin.action_send_onboarding_email'))->schema([Select::make('kind')->options(array_combine(WorkerOnboardingNotificationService::KINDS, WorkerOnboardingNotificationService::KINDS))->required(),Textarea::make('message')->helperText('Optional. Leave empty to use the safe default copy for this status.')])->action(fn(WorkerApplication $record,array $data)=>app(WorkerOnboardingNotificationService::class)->send($record,auth()->user(),$data['kind'],$data['message']??null))->visible(fn()=>auth()->user()?->can('admin.people.manage')??false),Action::make('viewReadinessBlockers')->label(fn()=>__('bikube.worker_admin.action_view_blockers'))->color('danger')->action(function(WorkerApplication $record){$r=app(WorkerOnboardingRecommendationService::class)->evaluate($record);Notification::make()->title('Owner approval blocked')->body(implode('\n',$r['blockers'] ?: ['No blockers. Use Mark ready for owner approval.']))->danger()->persistent()->send();})->visible(fn(WorkerApplication $record)=> (auth()->user()?->can('admin.people.manage')??false) && !app(WorkerOnboardingRecommendationService::class)->evaluate($record)['ready_for_owner_approval']),Action::make('markReadyForOwner')->label(fn()=>__('bikube.worker_admin.action_mark_ready_owner'))->color('warning')->schema([Textarea::make('note')->required()])->action(fn(WorkerApplication $record,array $data)=>app(WorkerOnboardingRecommendationService::class)->markReadyForOwnerApproval($record,auth()->user(),$data['note']))->visible(fn(WorkerApplication $record)=> (auth()->user()?->can('admin.people.manage')??false) && app(WorkerOnboardingRecommendationService::class)->evaluate($record)['ready_for_owner_approval']),EditAction::make()])->label(fn()=>__('bikube.worker_admin.actions'))->icon('heroicon-m-ellipsis-vertical')->color('gray')->size('sm')])->filters([SelectFilter::make('status')->options(self::statusOptions()+['submitted'=>__('bikube.worker_admin.status_submitted_legacy'),'approved'=>__('bikube.worker_admin.status_approved_legacy')])]);}
 public static function getNavigationBadge():?string{return (string)WorkerApplication::whereIn('status',['application_submitted','submitted','under_admin_review'])->count();}
 public static function getNavigationBadgeTooltip():?string{return 'Worker onboarding applications needing admin review. Read-only counter; no activation action.';}
 public static function getModelLabel():string{return __('bikube.worker_admin.model_label');}
 public static function getPluralModelLabel():string{return __('bikube.worker_admin.plural_label');}
 public static function getPages():array{return ['index'=>ListWorkerApplications::route('/'),'edit'=>EditWorkerApplication::route('/{record}/edit')];}
 public static function statusOptions():array{return ['application_submitted'=>__('bikube.worker_admin.status_application_submitted'),'under_admin_review'=>__('bikube.worker_admin.status_under_admin_review'),'rejected'=>__('bikube.worker_admin.status_rejected'),'withdrawn'=>__('bikube.worker_admin.status_withdrawn')];}
 public static function statusLabel(?string $status):string{return match($status){'application_submitted'=>__('bikube.worker_admin.status_application_submitted'),'submitted'=>__('bikube.worker_admin.status_submitted_legacy'),'under_admin_review'=>__('bikube.worker_admin.status_under_admin_review'),'rejected'=>__('bikube.worker_admin.status_rejected'),'withdrawn'=>__('bikube.worker_admin.status_withdrawn'),'approved'=>__('bikube.worker_admin.status_approved_legacy'),default=>str((string)$status)->replace('_',' ')->title()->toString()};}
 public static function statusColor(?string $status):string{return match($status){'application_submitted','submitted'=>'info','under_admin_review'=>'warning','rejected'=>'danger','withdrawn'=>'gray','approved'=>'success',default=>'gray'};}



 public static function activationStatusLabel(WorkerApplication $record):string{if((($record->metadata['owner_activation_status']??'blocked'))==='ready_for_owner_approval')return __('bikube.worker_admin.ready_for_owner');return self::localizeComplianceSummary(\App\Support\Workers\WorkerComplianceGateReadModel::summaryForApplication($record));}
 public static function docTypeLabel(string $type):string{$key='bikube.worker_admin.doc_'.$type;$t=__($key);return $t===$key?str($type)->replace('_',' ')->toString():$t;}
 public static function docLabelFromHuman(string $h):string{return self::docTypeLabel(str_replace([' ','-'],'_',strtolower(trim($h))));}
 public static function localizeComplianceSummary(string $s):string{
    $exact=[
        'Ready for owner approval — controlled no-vehicle pilot only'=>'bikube.worker_admin.ready_for_owner',
        'Blocked — needs review'=>'bikube.worker_admin.blocked_needs_review',
        'Blocked: right-to-work needs legal review'=>'bikube.worker_admin.blocked_rtw_legal',
        'Blocked: insurance needs review'=>'bikube.worker_admin.blocked_insurance_review',
        'Blocked: typed acceptance/SOP is pending'=>'bikube.worker_admin.blocked_typed_acceptance',
        'Blocked: pilot scope is not limited to no-vehicle controlled pilot'=>'bikube.worker_admin.blocked_pilot_scope',
    ];
    if(isset($exact[$s]))return __($exact[$s]);
    $patterns=[
        '/^Blocked: (.+) document missing$/'=>'bikube.worker_admin.blocked_doc_missing',
        '/^Blocked: (.+) submitted but not reviewed$/'=>'bikube.worker_admin.blocked_doc_submitted',
        '/^Blocked: (.+) rejected\/requested replacement$/'=>'bikube.worker_admin.blocked_doc_rejected',
        '/^Blocked: (.+) not verified for controlled pilot$/'=>'bikube.worker_admin.blocked_doc_not_verified',
        '/^Blocked: (.+) must be marked not required with reason or approved$/'=>'bikube.worker_admin.blocked_not_required_mark',
    ];
    foreach($patterns as $pattern=>$key){if(preg_match($pattern,$s,$m))return __($key,['doc'=>self::docLabelFromHuman($m[1])]);}
    return $s;
 }
 public static function capabilityLabel(string $v):string{$key=match($v){'errands','personal_task_errand'=>'bikube.worker_apply.cap_errands','delivery_bulky'=>'bikube.worker_apply.cap_delivery','moving'=>'bikube.worker_apply.cap_moving','eco'=>'bikube.worker_apply.cap_eco','handyman'=>'bikube.worker_apply.cap_handyman','towing'=>'bikube.worker_apply.cap_towing',default=>null};if($key!==null){$t=__($key);if($t!==$key)return $t;}return str($v)->replace('_',' ')->toString();}
 public static function vehicleLabel(string $v):string{$key=match($v){'foot'=>'bikube.worker_apply.vehicle_foot','bike'=>'bikube.worker_apply.vehicle_bike','scooter'=>'bikube.worker_apply.vehicle_scooter','car'=>'bikube.worker_apply.vehicle_car','van'=>'bikube.worker_apply.vehicle_van','public_transport'=>'bikube.worker_apply.vehicle_public_transport','no_vehicle','none'=>'bikube.worker_admin.vehicle_no_vehicle',default=>null};if($key!==null){$t=__($key);if($t!==$key)return $t;}return str($v)->replace('_',' ')->toString();}
 public static function applicantSubmissionSummary(WorkerApplication $record):string{$m=$record->metadata??[];$submitted=$record->documents()->where('status','submitted')->count();$approved=$record->documents()->where('status','approved')->count();$rejected=$record->documents()->where('status','rejected')->count();$terms=($m['typed_acceptance_recorded']??false)?__('bikube.worker_admin.terms_recorded'):__('bikube.worker_admin.terms_pending');return __('bikube.worker_admin.submission_summary',['terms'=>$terms,'submitted'=>$submitted,'approved'=>$approved,'rejected'=>$rejected]);}
 public static function missingDocumentSummary(WorkerApplication $record):string{if($record->documents()->count()===0)return __('bikube.worker_admin.no_checklist_yet');$missing=$record->documents()->whereIn('status',['pending','rejected','expired'])->orderBy('document_type')->pluck('document_type')->map(fn($t)=>self::docTypeLabel((string)$t))->all();return $missing?__('bikube.worker_admin.missing_docs_prefix',['docs'=>implode(', ',$missing)]):__('bikube.worker_admin.no_missing_docs');}
 public static function nextSafeActionForRecord(WorkerApplication $record):string{if((($record->metadata['owner_activation_status']??'blocked'))==='ready_for_owner_approval')return __('bikube.worker_admin.next_wait_owner');if($record->documents()->whereIn('status',['pending','submitted'])->exists())return __('bikube.worker_admin.next_docs_pending');return self::nextSafeAction($record->status);}
 public static function nextSafeActionColorForRecord(WorkerApplication $record):string{if((($record->metadata['owner_activation_status']??'blocked'))==='ready_for_owner_approval')return 'success';if($record->documents()->whereIn('status',['pending','submitted'])->exists())return 'warning';return self::nextSafeActionColor($record->status);}
 public static function nextSafeAction(?string $status):string{return match($status){'application_submitted','submitted'=>__('bikube.worker_admin.next_review_application'),'under_admin_review'=>__('bikube.worker_admin.next_prepare_w2'),'rejected'=>__('bikube.worker_admin.next_no_action'),'withdrawn'=>__('bikube.worker_admin.next_archived'),'approved'=>__('bikube.worker_admin.next_beyond_w1'),default=>__('bikube.worker_admin.next_review_status')};}
 public static function nextSafeActionColor(?string $status):string{return match($status){'application_submitted','submitted'=>'info','under_admin_review'=>'warning','rejected'=>'danger','withdrawn'=>'gray','approved'=>'success',default=>'gray'};}
}

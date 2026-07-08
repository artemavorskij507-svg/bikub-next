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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
class WorkerApplicationResource extends Resource {
 public static function canAccess():bool{return config('database.default') === 'sqlite' && ! extension_loaded('pdo_sqlite')?auth()->check():(auth()->user()?->can('admin.people.view')??false);}
 protected static ?string $model=WorkerApplication::class; protected static string|BackedEnum|null $navigationIcon=Heroicon::OutlinedClipboardDocumentCheck; protected static string|\UnitEnum|null $navigationGroup='People';
 public static function form(Schema $s):Schema{return $s->components([Section::make('W1/W2A application review — no activation')->description('W1/W2A is application review and admin-only document checklist readiness. Public upload, contract, e-sign, payout, user linking and worker activation are intentionally not performed here.')->columns(2)->schema([TextInput::make('name')->disabled(),TextInput::make('email')->disabled(),TextInput::make('phone')->disabled(),TextInput::make('desired_service_area')->label('City / area')->disabled(),TextInput::make('vehicle_type')->label('Transport')->disabled(),TextInput::make('worker_type')->disabled(),Select::make('status')->options(self::statusOptions())->disabled(),Textarea::make('capabilities')->formatStateUsing(fn($record)=>implode(', ',$record?->capabilities??[]))->label('Service interests')->disabled(),Textarea::make('experience_notes')->disabled(),Textarea::make('metadata.availability_note')->label('Availability note')->disabled(),Textarea::make('decision_reason')->label('Admin review note / rejection reason')->disabled(),Textarea::make('w1_truth')->label('W1 application truth')->formatStateUsing(fn($record)=>'Application only. Not platform activation. No worker role, WorkerProfile, payout, contract, e-sign, or dispatch eligibility is granted from this review screen.')->disabled()->dehydrated(false),Textarea::make('w2a_documents')->label('W2A document checklist')->formatStateUsing(fn($record)=>$record?->documents()->exists()?($record->documents()->orderBy('document_type')->get()->map(fn($d)=>str($d->document_type)->replace('_',' ')->title().' — '.$d->status)->implode("\n")):'No W2A checklist prepared yet.')->disabled()->dehydrated(false),Textarea::make('blockers')->label('Blocked beyond-W2A actions')->formatStateUsing(fn()=> 'Disabled in current scope: approve worker, activate worker, invite/link account, create WorkerProfile, payout setup, dispatch eligibility, contract/e-sign/BankID.')->disabled()->dehydrated(false),Textarea::make('timeline')->label('Application timeline')->formatStateUsing(fn($record)=>$record?->events()->latest()->limit(8)->get()->map(fn($e)=>$e->created_at?->format('Y-m-d H:i').' — '.$e->event_type.' — '.($e->to_status??$e->from_status??'same status'))->implode("\n") ?: 'No events recorded.')->disabled()->dehydrated(false),Textarea::make('w3a_invitation_preview')->label('W3A invitation draft preview — not enabled')->formatStateUsing(fn($record)=>"Invitation not enabled in W3A.\n\nLater invitation copy may explain: BiKuBe is reviewing your worker partner application and may request document upload in a later approved phase. This invitation would not clear you for jobs, create an account automatically, activate a worker profile, enable dispatch, guarantee payout, confirm insurance, or confirm legal/tax eligibility.\n\nBlockers: account invitation not approved; public upload not enabled; no worker activation; no dispatch eligibility.")->disabled()->dehydrated(false),Textarea::make('w3a_disabled_action')->label('Disabled W3A action')->formatStateUsing(fn()=>"Invitation not enabled in W3A — preview only. No email, no token, no applicant access link, no account creation, no role assignment, no profile link.")->disabled()->dehydrated(false),Textarea::make('compliance_gate_readiness')->label('MAX compliance gates — read-only')->formatStateUsing(fn($record)=>\App\Support\Workers\WorkerComplianceGateReadModel::forApplication($record))->disabled()->dehydrated(false)->columnSpanFull(),Textarea::make('typed_acceptance_mvp_gate')->label('Typed acceptance MVP gate — preview only')->formatStateUsing(fn($record)=>\App\Support\Workers\WorkerComplianceGateReadModel::typedAcceptancePreview($record))->disabled()->dehydrated(false)->columnSpanFull(),Textarea::make('v1f_recommendation')->label('V1-F recommendation engine — no activation')->formatStateUsing(fn($record)=>app(WorkerOnboardingRecommendationService::class)->renderText($record))->disabled()->dehydrated(false)->columnSpanFull()])]);}
 public static function table(Table $t):Table{return $t->persistFiltersInSession()->persistSortInSession()->persistSearchInSession()->persistColumnSearchesInSession()->persistColumnsInSession()->contentGrid(['md'=>2,'xl'=>3])->columns([Stack::make([
    // Header: applicant name (prominent) + status badge top-right
    Split::make([
        TextColumn::make('name')->label('Applicant')->searchable()->weight('bold')->size('lg')->grow(),
        TextColumn::make('status')->badge()->formatStateUsing(fn($state)=>self::statusLabel($state))->color(fn($state)=>self::statusColor($state)),
    ])->extraAttributes(['class'=>'items-start']),
    // Meta line: contact + location + transport, small muted text with icons — not badges (secondary info)
    Split::make([
        TextColumn::make('email')->searchable()->color('gray')->icon('heroicon-m-envelope')->size('xs'),
        TextColumn::make('phone')->searchable()->color('gray')->icon('heroicon-m-phone')->size('xs')->visible(fn(?WorkerApplication $record)=>filled($record?->phone)),
        TextColumn::make('desired_service_area')->label('City / area')->searchable()->color('gray')->icon('heroicon-m-map-pin')->size('xs')->visible(fn(?WorkerApplication $record)=>filled($record?->desired_service_area)),
        TextColumn::make('vehicle_type')->label('Transport')->formatStateUsing(fn($state)=>self::vehicleLabel((string)$state))->color('gray')->icon('heroicon-m-truck')->size('xs')->visible(fn(?WorkerApplication $record)=>filled($record?->vehicle_type)),
    ])->extraAttributes(['class'=>'flex-wrap gap-y-1']),
    TextColumn::make('capabilities')->label('Interests')->formatStateUsing(fn($state)=>collect(is_array($state)?$state:[(string)$state])->filter()->map(fn($v)=>self::capabilityLabel((string)$v))->implode(', '))->wrap()->size('xs')->color('gray'),
    // Body: documents & compliance grouped in one visually distinct panel instead of scattered same-weight badges
    Panel::make([
        Stack::make([
            TextColumn::make('documents_heading')->state(fn()=>__('bikube.worker_admin.docs_compliance'))->weight('semibold')->size('xs')->color('gray')->extraAttributes(['class'=>'uppercase tracking-wide']),
            Stack::make([
                TextColumn::make('applicant_submissions')->label('Submissions')->state(fn(WorkerApplication $record)=>self::applicantSubmissionSummary($record))->badge()->color('info')->wrap()->extraAttributes(['class'=>'whitespace-normal !h-auto max-w-full']),
                TextColumn::make('missing_documents')->label('Missing/rejected')->state(fn(WorkerApplication $record)=>self::missingDocumentSummary($record))->size('xs')->weight('medium')->color(fn(WorkerApplication $record)=>$record->documents()->count()===0?'gray':($record->documents()->whereIn('status',['pending','rejected','expired'])->exists()?'warning':'success'))->wrap(),
            ])->space(1),
            TextColumn::make('compliance_gate_summary')->label('Activation status')->state(fn(WorkerApplication $record)=>self::activationStatusLabel($record))->size('xs')->weight('medium')->wrap()->color(fn(WorkerApplication $record)=>(($record->metadata['owner_activation_status']??'blocked')==='ready_for_owner_approval')?'success':'danger'),
        ])->space(2),
    ])->extraAttributes(['class'=>'mt-1']),
    // Footer: next action, submitted date, doc count, actions
    Split::make([
        TextColumn::make('next_safe_action')->label('Next safe action')->state(fn(WorkerApplication $record)=>self::nextSafeActionForRecord($record))->badge()->color(fn(WorkerApplication $record)=>self::nextSafeActionColorForRecord($record))->wrap()->extraAttributes(['class'=>'whitespace-normal !h-auto']),
    ])->extraAttributes(['class'=>'pt-2 mt-2 border-t border-gray-100 dark:border-white/10']),
    Split::make([
        TextColumn::make('submitted_at')->dateTime()->size('xs')->color('gray')->icon('heroicon-m-clock'),
        TextColumn::make('documents_count')->counts('documents')->label('Docs')->size('xs')->icon('heroicon-m-paper-clip')->color('gray'),
    ]),
])->space(3)])->recordActions([ActionGroup::make([Action::make('prepareApplicantHandoff')->label(fn()=>__('bikube.worker_admin.action_prepare_handoff'))->color('info')->requiresConfirmation()->action(fn(WorkerApplication $record)=>app(WorkerApplicantHandoffService::class)->completeInitialHandoff($record,auth()->user(),true))->visible(fn(WorkerApplication $record)=> (auth()->user()?->can('admin.people.manage')??false) && !($record->user_id && $record->documents()->exists())),Action::make('refreshRecommendation')->label(fn()=>__('bikube.worker_admin.action_refresh_recommendation'))->action(fn(WorkerApplication $record)=>app(WorkerOnboardingRecommendationService::class)->refreshMetadata($record,auth()->user()))->visible(fn()=>auth()->user()?->can('admin.people.manage')??false),Action::make('sendOnboardingEmail')->label(fn()=>__('bikube.worker_admin.action_send_onboarding_email'))->schema([Select::make('kind')->options(array_combine(WorkerOnboardingNotificationService::KINDS, WorkerOnboardingNotificationService::KINDS))->required(),Textarea::make('message')->helperText('Optional. Leave empty to use the safe default copy for this status.')])->action(fn(WorkerApplication $record,array $data)=>app(WorkerOnboardingNotificationService::class)->send($record,auth()->user(),$data['kind'],$data['message']??null))->visible(fn()=>auth()->user()?->can('admin.people.manage')??false),Action::make('viewReadinessBlockers')->label(fn()=>__('bikube.worker_admin.action_view_blockers'))->color('danger')->action(function(WorkerApplication $record){$r=app(WorkerOnboardingRecommendationService::class)->evaluate($record);Notification::make()->title('Owner approval blocked')->body(implode('\n',$r['blockers'] ?: ['No blockers. Use Mark ready for owner approval.']))->danger()->persistent()->send();})->visible(fn(WorkerApplication $record)=> (auth()->user()?->can('admin.people.manage')??false) && !app(WorkerOnboardingRecommendationService::class)->evaluate($record)['ready_for_owner_approval']),Action::make('markReadyForOwner')->label(fn()=>__('bikube.worker_admin.action_mark_ready_owner'))->color('warning')->schema([Textarea::make('note')->required()])->action(fn(WorkerApplication $record,array $data)=>app(WorkerOnboardingRecommendationService::class)->markReadyForOwnerApproval($record,auth()->user(),$data['note']))->visible(fn(WorkerApplication $record)=> (auth()->user()?->can('admin.people.manage')??false) && app(WorkerOnboardingRecommendationService::class)->evaluate($record)['ready_for_owner_approval']),EditAction::make()])->label(fn()=>__('bikube.worker_admin.actions'))->icon('heroicon-m-ellipsis-vertical')->color('gray')->size('sm')])->filters([SelectFilter::make('status')->options(self::statusOptions()+['submitted'=>__('bikube.worker_admin.status_submitted_legacy'),'approved'=>__('bikube.worker_admin.status_approved_legacy')])]);}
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

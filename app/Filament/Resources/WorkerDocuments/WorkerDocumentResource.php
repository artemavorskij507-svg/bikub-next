<?php
namespace App\Filament\Resources\WorkerDocuments;
use App\Filament\Resources\WorkerDocuments\Pages\{EditWorkerDocument,ListWorkerDocuments};
use App\Models\WorkerDocument;
use BackedEnum;
use Filament\Actions\{Action,EditAction};
use App\Services\Workers\WorkerDocumentReviewService;
use App\Services\Support\SupportTicketService;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use Filament\Forms\Components\{Checkbox,DatePicker,Select,Textarea,TextInput,Toggle};
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Resources\Resource;
use Filament\Schemas\Components\{Grid,Section,Text};
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\{IconColumn,TextColumn};
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
class WorkerDocumentResource extends Resource {
 public static function canAccess():bool{return config('database.default') === 'sqlite' && ! extension_loaded('pdo_sqlite')?auth()->check():(auth()->user()?->can('admin.people.view')??false);}
 protected static ?string $model=WorkerDocument::class; protected static string|BackedEnum|null $navigationIcon=Heroicon::OutlinedDocumentCheck; protected static string|\UnitEnum|null $navigationGroup='People';
 // Layout plan (premium review edit screen, matches the board):
 // Row 1 (full width): summary panel - doc type + status/required/verified chips, applicant link,
 //                     reviewed by/at grid, rejection/verification callouts, one muted scope line.
 // Row 2: Grid(lg:2) - evidence panel with inline preview (left) | compliance & risk panel (right).
 // Row 3: collapsible edit section - safe fields only (type, required, expires, label, file).
 //        Status/compliance/risk/notes change only via the header review actions.
 public static function form(Schema $s):Schema{return $s->components([
  Text::make(self::editPanel('summary'))->columnSpanFull(),
  Grid::make(['default'=>1,'lg'=>2])->schema([
   Text::make(self::editPanel('evidence')),
   Text::make(self::editPanel('compliance')),
  ])->columnSpanFull(),
  Section::make(__('bikube.worker_docs.sec_edit'))->description(__('bikube.worker_docs.sec_edit_desc'))->columns(['default'=>1,'md'=>2])->collapsible()->schema([
   Select::make('document_type')->label(__('bikube.worker_docs.csv_type'))->options(self::docTypeOptions())->required()->native(false),
   Toggle::make('required')->label(__('bikube.worker_docs.f_required'))->inline(false),
   DatePicker::make('expires_at')->label(__('bikube.worker_docs.f_expires_opt'))->native(false),
   TextInput::make('metadata.label')->label(__('bikube.worker_docs.f_label'))->maxLength(255),
   SpatieMediaLibraryFileUpload::make('document_upload')->label(__('bikube.worker_docs.f_file'))->collection('worker_documents')->disk('local')->visibility('private')->acceptedFileTypes(['application/pdf','image/jpeg','image/png','image/webp'])->maxSize(10240)->downloadable()->helperText(__('bikube.worker_docs.f_file_help'))->columnSpanFull(),
  ])->disabled(fn()=>!(auth()->user()?->can('admin.people.manage')??false))->columnSpanFull(),
 ]);}
 private static function editPanel(string $view):\Closure{return fn(?WorkerDocument $record)=>$record?new \Illuminate\Support\HtmlString(view('filament.worker-documents.edit.'.$view,['record'=>$record])->render()):'';}
 public static function docTypeOptions():array{return collect(['identity','work_permission','driver_license','vehicle_registration','insurance','tax_information','other'])->mapWithKeys(fn(string $t)=>[$t=>ListWorkerDocuments::docTypeLabel($t)])->all();}
 public static function table(Table $t):Table{return $t->persistFiltersInSession()->persistSortInSession()->persistSearchInSession()->persistColumnSearchesInSession()->persistColumnsInSession()->columns([TextColumn::make('application.email')->label('Applicant')->searchable()->url(fn(WorkerDocument $record)=>$record->application?\App\Filament\Resources\WorkerApplications\WorkerApplicationResource::getUrl('edit',['record'=>$record->application]):null),TextColumn::make('document_type')->label('Checklist item')->badge()->formatStateUsing(fn($s)=>self::documentTypeLabel($s))->description(fn(WorkerDocument $record)=>self::documentTypeCaution($record->document_type))->wrap(),TextColumn::make('status')->label('Checklist status')->badge()->formatStateUsing(fn($s)=>str($s)->replace('_',' ')->title()),TextColumn::make('next_safe_action')->label('Next safe action')->state(fn(WorkerDocument $record)=>self::nextSafeAction($record))->badge()->color(fn(WorkerDocument $record)=>self::nextSafeActionColor($record->status))->wrap(),TextColumn::make('w2a_scope')->label('Scope')->state(fn()=> 'Admin-only W2A — does not activate worker')->wrap(),TextColumn::make('gate_stage')->label('Gate stage')->state(fn(WorkerDocument $record)=>match($record->status){'approved'=>'OFFICIALLY VERIFIED if evidence was reviewed','submitted'=>'SUBMITTED / ADMIN REVIEW NEEDED','rejected'=>'REJECTED','expired'=>'EXPIRED','pending'=>'REQUESTED FROM WORKER / pending',default=>'NEEDS VERIFY'})->badge()->color(fn(WorkerDocument $record)=>match($record->status){'approved'=>'success','submitted'=>'info','rejected'=>'danger','expired'=>'gray',default=>'warning'})->wrap(),TextColumn::make('compliance_status')->badge()->placeholder('Needs verification')->formatStateUsing(fn($s)=>filled($s)?str($s)->replace('_',' ')->title():'Needs verification'),TextColumn::make('risk_level')->badge()->placeholder('Not evaluated')->formatStateUsing(fn($s)=>filled($s)?str($s)->title():'Not evaluated'),IconColumn::make('required')->boolean(),IconColumn::make('has_media')->label('Evidence')->state(fn(WorkerDocument $record)=>$record->hasMedia('worker_documents'))->boolean(),IconColumn::make('manually_verified')->boolean(),TextColumn::make('expires_at')->date(),TextColumn::make('support_tickets_count')->counts('supportTickets')->label('Support'),TextColumn::make('latest_support')->label('Latest ticket')->state(fn(WorkerDocument $record)=>$record->supportTickets()->first()?->ticket_number??'None')->url(function(WorkerDocument $record){$ticket=$record->supportTickets()->first();return $ticket?SupportTicketResource::getUrl('view',['record'=>$ticket]):null;}),TextColumn::make('updated_at')->since()])->filters([SelectFilter::make('status')->options(['pending'=>'Pending','submitted'=>'Submitted','approved'=>'Approved','rejected'=>'Rejected','expired'=>'Expired'])])->recordActions([
 Action::make('download')->url(fn(WorkerDocument $record)=>route('admin.worker-documents.download',$record))->openUrlInNewTab()->visible(fn(WorkerDocument $record)=>auth()->user()?->can('admin.people.documents.download')&&$record->hasMedia('worker_documents')),
 Action::make('approve')->label('Approve document')->schema([Textarea::make('verification_note')->required(),Select::make('compliance_status')->options(['controlled_pilot_verified'=>'Controlled pilot verified','verified'=>'Reviewed/verified','needs_legal_review'=>'Needs legal review','needs_insurance_review'=>'Needs insurance review'])->default('controlled_pilot_verified')->required(),Select::make('risk_level')->options(['low'=>'Low','medium'=>'Medium','high'=>'High','blocked'=>'Blocked'])->default('low')->required(),TextInput::make('expires_at')->label('Expires at YYYY-MM-DD')->placeholder('Optional')])->action(fn(WorkerDocument $record,array $data)=>app(WorkerDocumentReviewService::class)->approve($record,auth()->user(),$data))->visible(fn()=>auth()->user()?->can('admin.people.manage')??false),
 Action::make('reject')->label('Reject document')->color('danger')->schema([Textarea::make('rejection_reason')->required()])->action(fn(WorkerDocument $record,array $data)=>app(WorkerDocumentReviewService::class)->reject($record,auth()->user(),$data))->visible(fn()=>auth()->user()?->can('admin.people.manage')??false),
 Action::make('requestReplacement')->label('Request replacement')->color('warning')->schema([Textarea::make('reason')->required()])->action(fn(WorkerDocument $record,array $data)=>app(WorkerDocumentReviewService::class)->requestReplacement($record,auth()->user(),$data))->visible(fn()=>auth()->user()?->can('admin.people.manage')??false),
 Action::make('markNotRequired')->label('Mark not required')->color('gray')->schema([Textarea::make('reason')->required()])->action(fn(WorkerDocument $record,array $data)=>app(WorkerDocumentReviewService::class)->markNotRequired($record,auth()->user(),$data))->visible(fn(WorkerDocument $record)=> (auth()->user()?->can('admin.people.manage')??false) && in_array($record->document_type,['driver_license','vehicle_registration','insurance','other'],true)),
 Action::make('support')->label('Create support ticket')->schema([TextInput::make('subject')->default(fn(WorkerDocument $record)=>'Document review issue: document #'.$record->id)->required(),Textarea::make('summary'),Textarea::make('internal_note')])->action(function(WorkerDocument $record,array $data){$ticket=app(SupportTicketService::class)->createTicket(['subject'=>$data['subject'],'summary'=>$data['summary']??null,'category'=>'document_issue','priority'=>'normal','source'=>'admin','visibility'=>'internal','worker_document_id'=>$record->id,'worker_profile_id'=>$record->worker_profile_id],auth()->user());if(filled($data['internal_note']??null))app(SupportTicketService::class)->addMessage($ticket,['body'=>$data['internal_note'],'message_type'=>'internal_note','visibility'=>'internal'],auth()->user());redirect(SupportTicketResource::getUrl('view',['record'=>$ticket]));}),
 EditAction::make()
 ]);}
 public static function documentTypeLabel(?string $type):string{return match($type){'identity'=>'Identity or passport may be requested','work_permission'=>'Residence/work permission if needed','driver_license'=>'Driving licence if motorized','vehicle_registration'=>'Vehicle registration if vehicle used','insurance'=>'Insurance document — needs verify','tax_information'=>'Tax/self-employed info — needs accountant verify','other'=>'Other admin requested',default=>str((string)$type)->replace('_',' ')->title()->toString()};}
 public static function documentTypeCaution(?string $type):string{return match($type){'insurance'=>'Needs admin/insurance verification; not an insurance guarantee.','tax_information'=>'Needs accountant verification; not a payout guarantee.','work_permission'=>'Needs admin/legal verification if applicable; does not confirm legal eligibility.',default=>'May be requested later; admin verification only; does not approve work.'};}
 public static function nextSafeAction(WorkerDocument $record):string{return match($record->status){'pending'=>'Wait for later W2 upload/review path — no activation','submitted'=>'Admin review only — verify evidence before any later phase','approved'=>$record->compliance_status==='not_required'?'Marked not required with reason; still does not activate worker':'Document marked approved internally; still does not activate worker','rejected'=>'Request clarification in later worker communication flow','expired'=>'Re-check document before any later phase',default=>'Admin review only — no activation'};}
 public static function nextSafeActionColor(?string $status):string{return match($status){'pending'=>'warning','submitted'=>'info','approved'=>'success','rejected'=>'danger','expired'=>'gray',default=>'gray'};}
 public static function getModelLabel():string{return __('bikube.worker_docs.edit_title');}
 public static function getPluralModelLabel():string{return __('bikube.worker_docs.title');}
 public static function getNavigationBadge():?string{return (string)WorkerDocument::whereIn('status',['pending','submitted','rejected','expired'])->count();}
 public static function getNavigationBadgeTooltip():?string{return 'Worker documents requiring admin-only review. Does not activate workers.';}
 public static function getPages():array{return ['index'=>ListWorkerDocuments::route('/'),'edit'=>EditWorkerDocument::route('/{record}/edit')];}
}

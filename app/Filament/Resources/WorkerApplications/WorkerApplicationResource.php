<?php
namespace App\Filament\Resources\WorkerApplications;
use App\Filament\Resources\WorkerApplications\Pages\{EditWorkerApplication,ListWorkerApplications};
use App\Models\WorkerApplication;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\{Select,Textarea,TextInput};
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
class WorkerApplicationResource extends Resource {
 public static function canAccess():bool{return config('database.default') === 'sqlite' && ! extension_loaded('pdo_sqlite')?auth()->check():(auth()->user()?->can('admin.people.view')??false);}
 protected static ?string $model=WorkerApplication::class; protected static string|BackedEnum|null $navigationIcon=Heroicon::OutlinedClipboardDocumentCheck; protected static string|\UnitEnum|null $navigationGroup='People';
 public static function form(Schema $s):Schema{return $s->components([Section::make('W1/W2A application review — no activation')->description('W1/W2A is application review and admin-only document checklist readiness. Public upload, contract, e-sign, payout, user linking and worker activation are intentionally not performed here.')->columns(2)->schema([TextInput::make('name')->disabled(),TextInput::make('email')->disabled(),TextInput::make('phone')->disabled(),TextInput::make('desired_service_area')->label('City / area')->disabled(),TextInput::make('vehicle_type')->label('Transport')->disabled(),TextInput::make('worker_type')->disabled(),Select::make('status')->options(self::statusOptions())->disabled(),Textarea::make('capabilities')->formatStateUsing(fn($record)=>implode(', ',$record?->capabilities??[]))->label('Service interests')->disabled(),Textarea::make('experience_notes')->disabled(),Textarea::make('metadata.availability_note')->label('Availability note')->disabled(),Textarea::make('decision_reason')->label('Admin review note / rejection reason')->disabled()])]);}
 public static function table(Table $t):Table{return $t->persistFiltersInSession()->persistSortInSession()->persistSearchInSession()->persistColumnSearchesInSession()->persistColumnsInSession()->columns([TextColumn::make('name')->label('Applicant')->searchable(),TextColumn::make('email')->searchable(),TextColumn::make('phone')->searchable()->placeholder('—'),TextColumn::make('desired_service_area')->label('City / area')->searchable()->placeholder('—'),TextColumn::make('vehicle_type')->label('Transport')->badge()->placeholder('—'),TextColumn::make('capabilities')->label('Service interests')->formatStateUsing(fn($state)=>is_array($state)?implode(', ',$state):(string)$state)->wrap(),TextColumn::make('status')->badge()->formatStateUsing(fn($s)=>self::statusLabel($s))->color(fn($s)=>self::statusColor($s)),TextColumn::make('submitted_at')->dateTime(),TextColumn::make('documents_count')->counts('documents')->label('Docs'),TextColumn::make('next_safe_action')->label('Next safe action')->state(fn(WorkerApplication $record)=>self::nextSafeActionForRecord($record))->badge()->color(fn(WorkerApplication $record)=>self::nextSafeActionColor($record->status))])->filters([SelectFilter::make('status')->options(self::statusOptions()+['submitted'=>'Legacy submitted','approved'=>'Legacy approved'])])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>ListWorkerApplications::route('/'),'edit'=>EditWorkerApplication::route('/{record}/edit')];}
 public static function statusOptions():array{return ['application_submitted'=>'Application submitted','under_admin_review'=>'Under admin review','rejected'=>'Rejected','withdrawn'=>'Withdrawn'];}
 public static function statusLabel(?string $status):string{return match($status){'application_submitted'=>'Application submitted','submitted'=>'Legacy submitted','under_admin_review'=>'Under admin review','rejected'=>'Rejected','withdrawn'=>'Withdrawn','approved'=>'Beyond W1 / existing approved profile',default=>str((string)$status)->replace('_',' ')->title()->toString()};}
 public static function statusColor(?string $status):string{return match($status){'application_submitted','submitted'=>'info','under_admin_review'=>'warning','rejected'=>'danger','withdrawn'=>'gray','approved'=>'success',default=>'gray'};}

 public static function nextSafeActionForRecord(WorkerApplication $record):string{if($record->documents()->count()>0)return 'Documents pending admin review — no activation';return self::nextSafeAction($record->status);}
 public static function nextSafeAction(?string $status):string{return match($status){'application_submitted','submitted'=>'Review application','under_admin_review'=>'Prepare W2 document checklist / wait for legal review','rejected'=>'No action unless reopened later','withdrawn'=>'Archived','approved'=>'Beyond W1 / existing approved profile',default=>'Review status'};}
 public static function nextSafeActionColor(?string $status):string{return match($status){'application_submitted','submitted'=>'info','under_admin_review'=>'warning','rejected'=>'danger','withdrawn'=>'gray','approved'=>'success',default=>'gray'};}
}

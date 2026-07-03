<?php
namespace App\Filament\Resources\WorkerApplications\Pages;
use App\Filament\Resources\WorkerApplications\WorkerApplicationResource;
use App\Services\Workers\WorkerOnboardingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
class EditWorkerApplication extends EditRecord {
 protected static string $resource=WorkerApplicationResource::class;
 protected function getHeaderActions():array{return [
  Action::make('markUnderReview')->label('Mark under admin review')->visible(fn()=>in_array($this->record->status,['application_submitted','submitted'],true))->schema([Textarea::make('note')->label('Review note')->nullable()])->action(function(array $data){app(WorkerOnboardingService::class)->markUnderReview($this->record,auth()->user(),$data['note']??null);Notification::make()->title('Application marked under review')->success()->send();$this->refreshFormData(['status','decision_reason','reviewed_at','reviewed_by_user_id']);}),
  Action::make('reject')->label('Reject application')->color('danger')->visible(fn()=>in_array($this->record->status,['application_submitted','submitted','under_admin_review'],true))->schema([Textarea::make('reason')->required()])->action(function(array $data){app(WorkerOnboardingService::class)->reject($this->record,auth()->user(),$data['reason']);Notification::make()->title('Application rejected')->warning()->send();$this->refreshFormData(['status','decision_reason','reviewed_at','reviewed_by_user_id']);}),
  Action::make('withdraw')->label('Mark withdrawn')->color('gray')->visible(fn()=>in_array($this->record->status,['application_submitted','submitted','under_admin_review'],true))->schema([Textarea::make('reason')->label('Reason')->nullable()])->action(function(array $data){app(WorkerOnboardingService::class)->withdraw($this->record,auth()->user(),$data['reason']??null);Notification::make()->title('Application archived as withdrawn')->success()->send();$this->refreshFormData(['status','decision_reason','reviewed_at','reviewed_by_user_id']);}),
 ];}}

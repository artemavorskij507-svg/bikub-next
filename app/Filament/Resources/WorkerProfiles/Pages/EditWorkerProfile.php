<?php
namespace App\Filament\Resources\WorkerProfiles\Pages;
use App\Filament\Resources\WorkerProfiles\WorkerProfileResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
class EditWorkerProfile extends EditRecord { protected static string $resource = WorkerProfileResource::class; protected function getHeaderActions(): array { return [
 Action::make('online')->visible(fn()=> $this->record->status==='approved' && data_get($this->record->metadata,'dispatch_eligibility_intended') !== false)->action(fn()=>app(\App\Services\Workers\WorkerAvailabilityService::class)->setOnline($this->record->user,'Set online by admin.')),
 Action::make('dispatchBlocked')->label('Dispatch blocked')->disabled()->visible(fn()=> data_get($this->record->metadata,'dispatch_eligibility_intended') === false),
 Action::make('offline')->action(fn()=>app(\App\Services\Workers\WorkerAvailabilityService::class)->setOffline($this->record->user,'Set offline by admin.')),
 Action::make('suspendControlledPilot')->label('Suspend controlled pilot')->color('danger')->schema([\Filament\Forms\Components\Textarea::make('reason')->required()->helperText('Suspends the controlled pilot, keeps records, forces offline if needed, and does not touch dispatch/payment/payout.')])->action(fn(array $data)=>app(\App\Services\Workers\WorkerControlledPilotSuspensionService::class)->suspend($this->record,auth()->user(),$data['reason']))->visible(fn()=> data_get($this->record->metadata,'activation_type') === 'controlled_internal_pilot'),
 Action::make('suspend')->schema([\Filament\Forms\Components\Textarea::make('reason')->required()])->action(fn(array $data)=>app(\App\Services\Workers\WorkerOnboardingService::class)->suspendProfile($this->record,auth()->user(),$data['reason']))->visible(fn()=> data_get($this->record->metadata,'activation_type') !== 'controlled_internal_pilot'),
 ]; } }

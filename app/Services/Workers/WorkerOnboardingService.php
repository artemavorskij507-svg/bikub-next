<?php
namespace App\Services\Workers;
use App\Models\{User,WorkerApplication,WorkerApplicationEvent,WorkerProfile,WorkerStatusEvent};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class WorkerOnboardingService {
 public function submitApplication(array $payload): WorkerApplication { return DB::transaction(function()use($payload){$user=User::firstOrCreate(['email'=>$payload['email']],['name'=>$payload['name'],'password'=>filled($payload['password']??null)?bcrypt($payload['password']):Str::password(40)]);$payload['user_id']=$user->id;$payload['status']='application_submitted';$payload['submitted_at']=now();$payload['metadata']=array_merge($payload['metadata']??[],['applicant_account_status'=>'linked','applicant_portal_enabled'=>true,'contract_flow_status'=>'draft_pending','dispatch_eligibility'=>false,'payout_enabled'=>false]);$app=WorkerApplication::create($payload);$this->recordApplicationEvent($app,'application.submitted',null,'application_submitted');return app(WorkerPartnerContractService::class)->ensureApplicationAccountAndChecklist($app);});}
 public function approve(WorkerApplication $app,User $reviewer,?string $note=null):WorkerProfile {if(!$app->user_id)throw ValidationException::withMessages(['application'=>'Cannot approve: no linked user account.']);if($app->documents()->where('required',true)->where('status','!=','approved')->exists())throw ValidationException::withMessages(['documents'=>'Cannot approve: required documents are not approved.']);return DB::transaction(function()use($app,$reviewer,$note){$caps=array_fill_keys(['can_deliver','can_move','can_handle_eco','can_do_handyman','can_tow','can_run_errands'],false);foreach($app->capabilities??[] as $c){$k=['delivery'=>'can_deliver','moving'=>'can_move','eco'=>'can_handle_eco','handyman'=>'can_do_handyman','towing'=>'can_tow','errands'=>'can_run_errands'][$c]??null;if($k)$caps[$k]=true;}$profile=WorkerProfile::updateOrCreate(['user_id'=>$app->user_id],array_merge($caps,['display_name'=>$app->name,'worker_type'=>$app->worker_type,'phone'=>$app->phone,'vehicle_type'=>$app->vehicle_type,'service_area'=>$app->desired_service_area,'status'=>'approved','approved_at'=>now(),'approved_by_user_id'=>$reviewer->id]));
        // SECURITY (owner-gate hardening 2026-07-07): admin review approval MUST NOT
        // enable dispatch or payout. Dispatch eligibility stays explicitly false until
        // an owner-controlled activation flow sets dispatch_eligibility_intended=true.
        $profile->update(['metadata'=>array_merge($profile->metadata ?? [],['admin_review_status'=>'approved','dispatch_eligibility_intended'=>false,'payout_enabled'=>false])]);
$from=$app->status;$app->update(['status'=>'approved','reviewed_at'=>now(),'reviewed_by_user_id'=>$reviewer->id,'decision_reason'=>$note]);$this->recordApplicationEvent($app,'application.approved',$from,'approved',[],$note);return $profile;});}
 public function reject(WorkerApplication $app,User $reviewer,string $reason):WorkerApplication {if(trim($reason)==='')throw ValidationException::withMessages(['reason'=>'Rejection reason is required.']);$from=$app->status;$app->update(['status'=>'rejected','reviewed_at'=>now(),'reviewed_by_user_id'=>$reviewer->id,'decision_reason'=>$reason]);$this->recordApplicationEvent($app,'application.rejected',$from,'rejected',[],$reason);return $app;}
 public function suspendProfile(WorkerProfile $profile,User $actor,string $reason):WorkerProfile {if(trim($reason)==='')throw ValidationException::withMessages(['reason'=>'Suspension reason is required.']);$from=$profile->status;$profile->update(['status'=>'suspended','rejection_reason'=>$reason]);$profile->availability?->update(['status'=>'offline']);WorkerStatusEvent::create(['user_id'=>$profile->user_id,'worker_profile_id'=>$profile->id,'actor_type'=>get_class($actor),'actor_id'=>$actor->id,'event_type'=>'worker.suspended','from_status'=>$from,'to_status'=>'suspended','note'=>$reason,'created_at'=>now()]);return $profile;}
 public function recordTypedAcceptance(WorkerApplication $app,User $actor,array $data):WorkerApplication {
  if($app->metadata['typed_acceptance_recorded']??false)throw ValidationException::withMessages(['typed_acceptance'=>'Typed acceptance is already recorded.']);
  foreach(['accepted_terms','accepted_sop','understands_not_bankid'] as $k){if(empty($data[$k]))throw ValidationException::withMessages([$k=>'This acknowledgement is required.']);}
  if(trim((string)($data['admin_note']??''))==='')throw ValidationException::withMessages(['admin_note'=>'A note describing how the acceptance was confirmed is required.']);
  $meta=array_merge($app->metadata??[],[
   'typed_acceptance_recorded'=>true,
   'typed_acceptance_recorded_at'=>now()->toIso8601String(),
   'typed_full_name'=>trim((string)$data['typed_worker_full_name']),
   'typed_acceptance'=>[
    'channel'=>'admin_attested',
    'terms_version'=>$data['terms_version'],
    'sop_version'=>$data['sop_version'],
    'safety_rules_version'=>$data['safety_rules_version'],
    'recorded_by_user_id'=>$actor->id,
    'admin_note'=>$data['admin_note'],
   ],
  ]);
  $app->forceFill(['metadata'=>$meta])->save();
  $this->recordApplicationEvent($app,'application.typed_acceptance_recorded',$app->status,$app->status,['channel'=>'admin_attested','terms_version'=>$data['terms_version'],'sop_version'=>$data['sop_version']],$data['admin_note']);
  return $app->refresh();
 }
 public function recordApplicationEvent(WorkerApplication $app,string $type,?string $from,?string $to,array $payload=[],?string $note=null):WorkerApplicationEvent{return $app->events()->create(['actor_type'=>auth()->check()?get_class(auth()->user()):null,'actor_id'=>auth()->id(),'event_type'=>$type,'from_status'=>$from,'to_status'=>$to,'payload'=>$payload?:null,'note'=>$note,'created_at'=>now()]);}
}

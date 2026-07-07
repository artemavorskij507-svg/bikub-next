<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
class WorkerApplication extends Model {
 use LogsActivity;

 // Statuses where the applicant is free to start a brand-new application.
 // Everything else (submitted, under review, contract stage, approved...)
 // must show the existing application instead of creating a duplicate.
 public const REAPPLYABLE_STATUSES = ['rejected', 'withdrawn', 'cancelled'];

 public function isActiveOrConcluded(): bool { return ! in_array($this->status, self::REAPPLYABLE_STATUSES, true); }

 public function humanStatusLabel(): string
 {
     $key = match ($this->status) {
         'approved', 'controlled_pilot_approved' => 'status_approved',
         default => 'status_'.$this->status,
     };

     return __('bikube.worker_apply.'.$key) !== 'bikube.worker_apply.'.$key
         ? __('bikube.worker_apply.'.$key)
         : __('bikube.worker_apply.status_default');
 }

 public function nextStepLabel(): string
 {
     $contract = $this->metadata['partner_contract_status'] ?? null;
     $hasUnapprovedDocs = $this->documents()->where('required', true)->where('status', '!=', 'approved')->exists();

     return match (true) {
         in_array($this->status, ['approved', 'controlled_pilot_approved'], true) => __('bikube.worker_apply.next_approved'),
         $contract === 'signed' => __('bikube.worker_apply.next_contract_signed'),
         $hasUnapprovedDocs => __('bikube.worker_apply.next_documents'),
         default => __('bikube.worker_apply.next_default'),
     };
 }
 protected $fillable=['user_id','name','email','phone','worker_type','status','desired_service_area','vehicle_type','capabilities','experience_notes','compliance_notes','submitted_at','reviewed_at','reviewed_by_user_id','decision_reason','metadata'];
 protected function casts(): array{return ['capabilities'=>'array','metadata'=>'array','submitted_at'=>'datetime','reviewed_at'=>'datetime'];}
 public function user(){return $this->belongsTo(User::class);} public function reviewer(){return $this->belongsTo(User::class,'reviewed_by_user_id');}
 public function documents(){return $this->hasMany(WorkerDocument::class);} public function events(){return $this->hasMany(WorkerApplicationEvent::class);}
 public function invitations(){return $this->hasMany(WorkerAccountInvitation::class);}
 public function getActivitylogOptions():LogOptions{return LogOptions::defaults()->logOnly(['user_id','status','reviewed_by_user_id','decision_reason'])->logOnlyDirty();}
}

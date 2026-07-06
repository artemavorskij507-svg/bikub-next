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
     return match ($this->status) {
         'application_submitted' => 'Заявка получена',
         'under_admin_review' => 'На проверке администратора',
         'documents_required' => 'Нужны документы',
         'documents_submitted' => 'Документы отправлены на проверку',
         'under_review' => 'На проверке',
         'contract_required' => 'Нужно подписать договор партнёра',
         'contract_signed' => 'Договор партнёра подписан',
         'ready_for_owner_review' => 'Ожидает решения владельца',
         'approved', 'controlled_pilot_approved' => 'Доступ к закрытому пилоту одобрен',
         'rejected' => 'Заявка отклонена',
         'withdrawn' => 'Заявка отозвана',
         'cancelled' => 'Заявка отменена',
         'suspended' => 'Приостановлено',
         default => 'На рассмотрении',
     };
 }

 public function nextStepLabel(): string
 {
     $contract = $this->metadata['partner_contract_status'] ?? null;
     $hasUnapprovedDocs = $this->documents()->where('required', true)->where('status', '!=', 'approved')->exists();

     return match (true) {
         in_array($this->status, ['approved', 'controlled_pilot_approved'], true) => 'Доступ к порталу открыт — можно пользоваться закрытым пилотом.',
         $contract === 'signed' => 'Договор подписан. Ожидайте проверку владельца.',
         $hasUnapprovedDocs => 'Загрузите документы в портале заявителя.',
         default => 'Проверьте и подпишите договор партнёра в портале заявителя.',
     };
 }
 protected $fillable=['user_id','name','email','phone','worker_type','status','desired_service_area','vehicle_type','capabilities','experience_notes','compliance_notes','submitted_at','reviewed_at','reviewed_by_user_id','decision_reason','metadata'];
 protected function casts(): array{return ['capabilities'=>'array','metadata'=>'array','submitted_at'=>'datetime','reviewed_at'=>'datetime'];}
 public function user(){return $this->belongsTo(User::class);} public function reviewer(){return $this->belongsTo(User::class,'reviewed_by_user_id');}
 public function documents(){return $this->hasMany(WorkerDocument::class);} public function events(){return $this->hasMany(WorkerApplicationEvent::class);}
 public function invitations(){return $this->hasMany(WorkerAccountInvitation::class);}
 public function getActivitylogOptions():LogOptions{return LogOptions::defaults()->logOnly(['user_id','status','reviewed_by_user_id','decision_reason'])->logOnlyDirty();}
}

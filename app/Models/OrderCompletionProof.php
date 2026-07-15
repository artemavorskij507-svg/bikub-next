<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
class OrderCompletionProof extends Model implements HasMedia{use SoftDeletes,InteractsWithMedia;protected $fillable=['order_id','dispatch_assignment_id','worker_id','status','proof_type','worker_note','customer_note','admin_note','submitted_at','accepted_at','disputed_at','rejected_at','reviewed_by_customer_id','reviewed_by_admin_id','metadata','file_checksum','idempotency_key','admin_reviewed_at','revision_requested_at','revision_reason'];protected function casts():array{return ['submitted_at'=>'datetime','accepted_at'=>'datetime','disputed_at'=>'datetime','rejected_at'=>'datetime','admin_reviewed_at'=>'datetime','revision_requested_at'=>'datetime','metadata'=>'array'];}public function order(){return $this->belongsTo(Order::class);}public function events(){return $this->hasMany(OrderCompletionProofEvent::class);}public function worker(){return $this->belongsTo(User::class,"worker_id");}
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('completion_proof_evidence')->useDisk('local');
    }
}

<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CustomerSession extends Model { protected $guarded=[]; protected function casts(): array { return ['last_activity_at'=>'datetime','revoked_at'=>'datetime']; } public function revoke(): void { $this->forceFill(['revoked_at'=>now()])->save(); } }

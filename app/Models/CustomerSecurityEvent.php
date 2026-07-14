<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
class CustomerSecurityEvent extends Model {
 protected $guarded=[];
 public static function record(User $user,string $type,?Request $request=null):self{$agent=(string)$request?->userAgent();return self::query()->create(['user_id'=>$user->id,'type'=>$type,'ip_address'=>$request?->ip(),'device'=>self::deviceLabel($agent)]);}
 public static function deviceLabel(string $agent):?string{if($agent==='')return null;$browser=str_contains($agent,'Firefox')?'Firefox':(str_contains($agent,'Edg/')?'Edge':(str_contains($agent,'Chrome')?'Chrome':(str_contains($agent,'Safari')?'Safari':'Browser')));$os=str_contains($agent,'Windows')?'Windows':(str_contains($agent,'Android')?'Android':(str_contains($agent,'iPhone')||str_contains($agent,'iPad')?'iOS':(str_contains($agent,'Mac OS')?'macOS':(str_contains($agent,'Linux')?'Linux':'device'))));return "$browser · $os";}
}

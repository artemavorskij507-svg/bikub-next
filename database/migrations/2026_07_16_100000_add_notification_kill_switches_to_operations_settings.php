<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Support\Facades\DB;
return new class extends Migration{
    public function up():void{
        foreach(['email_notifications_enabled'=>true,'sms_notifications_enabled'=>true,'push_notifications_enabled'=>true] as $name=>$value){
            DB::table('settings')->insertOrIgnore(['group'=>'operations','name'=>$name,'locked'=>false,'payload'=>json_encode($value),'created_at'=>now(),'updated_at'=>now()]);
        }
    }
    public function down():void{
        DB::table('settings')->where('group','operations')->whereIn('name',['email_notifications_enabled','sms_notifications_enabled','push_notifications_enabled'])->delete();
    }
};

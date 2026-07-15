<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Support\Facades\DB;
return new class extends Migration{
    public function up():void{
        DB::table('settings')->insertOrIgnore(['group'=>'operations','name'=>'mcp_gateway_enabled','locked'=>false,'payload'=>json_encode(true),'created_at'=>now(),'updated_at'=>now()]);
    }
    public function down():void{
        DB::table('settings')->where('group','operations')->where('name','mcp_gateway_enabled')->delete();
    }
};

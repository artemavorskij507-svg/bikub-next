<?php
namespace Tests\Feature\Account;
use App\Models\User;use Illuminate\Foundation\Testing\RefreshDatabase;use Tests\TestCase;
class CustomerProfileApiTest extends TestCase{
 use RefreshDatabase;
 public function test_profile_json_is_customer_safe_and_name_can_be_updated():void{$user=User::factory()->create(['name'=>'Original']);$this->actingAs($user)->getJson('/account/api/profile')->assertOk()->assertJsonPath('data.name','Original')->assertJsonMissing(['password','remember_token']);$this->actingAs($user)->patchJson('/account/api/profile',['name'=>'Changed'])->assertOk()->assertJsonPath('data.name','Changed');$this->assertSame('Changed',$user->fresh()->name);}
 public function test_profile_rejects_invalid_name_and_guests():void{$user=User::factory()->create();$this->actingAs($user)->patchJson('/account/api/profile',['name'=>''])->assertUnprocessable()->assertJsonStructure(['errors'=>['name']]);$this->getJson('/account/api/profile')->assertUnauthorized();}
}

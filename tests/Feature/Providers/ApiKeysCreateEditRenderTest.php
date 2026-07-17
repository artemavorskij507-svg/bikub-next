<?php
namespace Tests\Feature\Providers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKeysCreateEditRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'pgsql']);
        \DB::purge('pgsql');
        $pm = \Spatie\Permission\Models\Permission::firstOrCreate(['name'=>'admin.system.manage','guard_name'=>'web']);
        $pv = \Spatie\Permission\Models\Permission::firstOrCreate(['name'=>'admin.system.view','guard_name'=>'web']);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name'=>'super_admin','guard_name'=>'web']);
        $role->givePermissionTo([$pm,$pv]);
    }

    public function test_create_page_renders_200(): void
    {
        $admin = User::create(['name'=>'C2','email'=>'c2'.uniqid().'@x.io','password'=>bcrypt('x')]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        $resp = $this->get('/admin/api-keys/create');
        $resp->assertStatus(200);
        fwrite(STDERR, "CREATE_200 len=".strlen($resp->getContent())."\n");
    }

    public function test_edit_page_renders_200(): void
    {
        // ensure a provider record exists in TEST db
        $svc = app(\App\Services\ApiKeyService::class);
        $svc->storeProviderCredential('kassal','production','K_EDIT_TEST_1234567890','t',null,3600,'kassal');
        $id = \DB::connection('pgsql')->table('api_keys')->where('provider','kassal')->max('id');

        $admin = User::create(['name'=>'E2','email'=>'e2'.uniqid().'@x.io','password'=>bcrypt('x')]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        $resp = $this->get("/admin/api-keys/$id/edit");
        $resp->assertStatus(200);
        fwrite(STDERR, "EDIT_200 len=".strlen($resp->getContent())."\n");
    }
}

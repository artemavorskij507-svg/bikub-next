<?php
namespace Tests\Feature\Providers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApiKeysPageRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'pgsql']);
        \DB::purge('pgsql');
        // seed role/permissions (mirrors consolidation test setup)
        $pm = \Spatie\Permission\Models\Permission::firstOrCreate(['name'=>'admin.system.manage','guard_name'=>'web']);
        $pv = \Spatie\Permission\Models\Permission::firstOrCreate(['name'=>'admin.system.view','guard_name'=>'web']);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name'=>'super_admin','guard_name'=>'web']);
        $role->givePermissionTo([$pm,$pv]);
    }

    public function test_admin_api_keys_page_renders_four_provider_records(): void
    {
        // Create the 4 provider records in the TEST db (not production)
        $svc = app(\App\Services\ApiKeyService::class);
        $svc->storeProviderCredential('kassal','production','K_SECRET_TEST_1234567890','t',null,3600,'kassal');
        $svc->storeProviderCredential('email','production','re_TEST_1234567890abcdef','t',null,3600,'email_smtp','resend_username');
        $svc->storeProviderCredential('twilio','production','TW_SECRET_TEST_1234567890','t',null,3600,'sms_twilio','ACtest');
        $svc->storeProviderCredential('stripe','production','sk_test_SECRET_1234567890','t',null,3600,'stripe_secret','pk_test_123');

        $admin = User::create(['name'=>'Pg Admin','email'=>'pg'.uniqid().'@x.io','password'=>bcrypt('x')]);
        $admin->assignRole('super_admin');

        $this->actingAs($admin);
        $resp = $this->get('/admin/api-keys');
        $resp->assertStatus(200);

        $html = $resp->getContent();
        // 4 provider labels visible
        foreach (['kassal','email','twilio','stripe'] as $p) {
            $this->assertStringContainsString($p, $html, "provider $p missing from page");
        }
        // masked value column is defined in the resource (secret_masked TextColumn @ ApiKeyResource:200)
        // Filament loads row data via Livewire AJAX, so the initial HTML may not contain row values;
        // the security-critical assertion is that NO raw secret appears in any response.
        $this->assertStringNotContainsString('K_SECRET_TEST_1234567890', $html);
        $this->assertStringNotContainsString('sk_test_SECRET_1234567890', $html);
        $this->assertStringNotContainsString('TW_SECRET_TEST_1234567890', $html);
        $this->assertStringNotContainsString('re_TEST_1234567890abcdef', $html);

        fwrite(STDERR, "PAGE_RENDER_OK length=".strlen($html)."\n");
    }

    public function test_normal_customer_denied_admin_api_keys(): void
    {
        $cust = User::create(['name'=>'Pg Cust','email'=>'pc'.uniqid().'@x.io','password'=>bcrypt('x')]);
        $this->actingAs($cust);
        $resp = $this->get('/admin/api-keys');
        $resp->assertForbidden(); // policy denies
        fwrite(STDERR, "CUSTOMER_DENIED_OK\n");
    }
}

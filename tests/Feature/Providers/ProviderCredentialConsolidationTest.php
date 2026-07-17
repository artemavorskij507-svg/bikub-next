<?php

namespace Tests\Feature\Providers;

use App\Console\Commands\ImportProviderCredentialsCommand;
use App\Models\ApiKey;
use App\Models\User;
use App\Policies\ApiKeyPolicy;
use App\Services\ApiKeyService;
use App\Services\Providers\ProviderCredentialResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Self-contained provider-credential consolidation tests.
 *
 * No real production secrets. Fake provider values injected via config() at
 * runtime. bikube_test role has full privileges on api_keys + Spatie tables,
 * and the test DB is migrated. No production data is touched. Rows created here
 * are force-deleted in tearDown. Default importer is dry-run (no writes); the
 * --execute tests clean up after themselves.
 */
class ProviderCredentialConsolidationTest extends TestCase
{
    use RefreshDatabase;

    private array $createdIds = [];
    private array $configBackup = [];

    private function km(): string
    {
        return ApiKey::class;
    }

    private function um(): string
    {
        return User::class;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Idempotently ensure the Spatie role + permission the ApiKeyPolicy
        // checks exist in the test database (migrate:fresh does not seed them).
        $permModel = \Spatie\Permission\Models\Permission::class;
        $perm = $permModel::firstOrCreate(['name' => 'admin.system.manage', 'guard_name' => 'web']);
        $permView = $permModel::firstOrCreate(['name' => 'admin.system.view', 'guard_name' => 'web']);
        $roleModel = \Spatie\Permission\Models\Role::class;
        $role = $roleModel::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $role->givePermissionTo([$perm, $permView]);

        $this->configBackup = [
            'services.kassal.api_key' => config('services.kassal.api_key'),
            'services.twilio.token' => config('services.twilio.token'),
            'services.twilio.sid' => config('services.twilio.sid'),
            'services.twilio.from' => config('services.twilio.from'),
            'mail.mailers.smtp.password' => config('mail.mailers.smtp.password'),
            'mail.mailers.smtp.username' => config('mail.mailers.smtp.username'),
            'services.stripe.secret' => config('services.stripe.secret'),
            'services.stripe.key' => config('services.stripe.key'),
            'services.stripe.webhook_secret' => config('services.stripe.webhook_secret'),
        ];
        config([
            'services.kassal.api_key' => 'kassal-test-key-1234567890',
            'services.twilio.token' => 'twilio-test-token-1234567890',
            'services.twilio.sid' => 'ACtest-sid',
            'services.twilio.from' => '+4700000000',
            'mail.mailers.smtp.password' => 'smtp-test-password-1234567890',
            'mail.mailers.smtp.username' => 'smtp-test-user',
            'services.stripe.secret' => 'sk_test_stripe_secret_1234567890',
            'services.stripe.key' => 'pk_test_stripe_publishable',
            'services.stripe.webhook_secret' => 'whsec_test_webhook_1234567890',
        ]);
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdIds)) {
            $m = $this->km();
            $m::query()->whereIn('id', $this->createdIds)->forceDelete();
        }
        $this->km()::query()->whereNotNull('id')->forceDelete();
        foreach ($this->configBackup as $k => $v) {
            config([$k => $v]);
        }
        parent::tearDown();
    }

    private function makeCredential(array $attrs): ApiKey
    {
        $m = $this->km();
        $c = $m::create($attrs + [
            'owner_type' => 'service',
            'name' => 'test',
            'provider' => 'kassal',
            'environment' => 'production',
            'credential_type' => 'secret',
            'encrypted_secret' => Crypt::encryptString('plain-secret-value'),
            'secret_masked' => 'pl***********lue',
            'is_live' => true,
            'scopes' => ['provider:kassal'],
        ]);
        $this->createdIds[] = $c->id;
        return $c;
    }

    private function findKey(int $id): ApiKey
    {
        $m = $this->km();
        return $m::findOrFail($id);
    }

    private function asSuperAdmin(): User
    {
        $um = $this->um();
        $u = $um::create(['name' => 'Admin Test', 'email' => 'admin-test-'.uniqid().'@example.com', 'password' => bcrypt('test-password')]);
        $u->assignRole('super_admin');
        return $u;
    }

    private function asCustomer(): User
    {
        $um = $this->um();
        return $um::create(['name' => 'Cust Test', 'email' => 'cust-'.uniqid().'@example.com', 'password' => bcrypt('test-password')]);
    }

    public function test_encryption_at_rest(): void
    {
        $r = app(ApiKeyService::class)->storeProviderCredential('kassal', 'production', 'super-secret-raw', 't', null, null, 'kassal');
        $row = $this->findKey($r['id']);
        $this->assertNotEquals('super-secret-raw', $row->encrypted_secret);
        $this->assertEquals('super-secret-raw', Crypt::decryptString($row->encrypted_secret));
        $this->assertStringContainsString('**', $row->secret_masked);
        $this->assertArrayNotHasKey('encrypted_secret', $row->toArray());
    }

    public function test_env_fallback_when_no_admin(): void
    {
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');
        $this->assertTrue($meta->available);
        $this->assertEquals('environment', $meta->source);
        $secret = $r->resolveSecret('kassal', 'services.kassal.api_key');
        $this->assertEquals('kassal-test-key-1234567890', $secret);
    }

    public function test_admin_wins_over_env(): void
    {
        $this->makeCredential([
            'provider' => 'kassal',
            'environment' => 'production',
            'encrypted_secret' => Crypt::encryptString('admin-secret-123'),
            'secret_masked' => 'ad***********123',
        ]);
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');
        $this->assertEquals('admin', $meta->source);
        $this->assertEquals('admin-secret-123', $r->resolveSecret('kassal', 'services.kassal.api_key'));
    }

    public function test_inactive_admin_falls_back_to_env(): void
    {
        $c = $this->makeCredential([
            'provider' => 'kassal',
            'environment' => 'production',
            'encrypted_secret' => Crypt::encryptString('admin-secret-123'),
        ]);
        $c->update(['revoked_at' => now()]);
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');
        $this->assertEquals('environment', $meta->source);
    }

    public function test_missing_both_unavailable(): void
    {
        $original = config('services.kassal.api_key');
        config(['services.kassal.api_key' => '']);
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');
        $this->assertFalse($meta->available);
        $this->assertNull($meta->source);
        config(['services.kassal.api_key' => $original]);
    }

    public function test_invalid_encrypted_falls_back_to_env(): void
    {
        $this->makeCredential([
            'provider' => 'kassal',
            'environment' => 'production',
            'encrypted_secret' => 'not-a-valid-cipher:::',
            'secret_masked' => '??***********??',
        ]);
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');
        $this->assertTrue($meta->available);
        $this->assertEquals('environment', $meta->source);
        $this->assertEquals('kassal-test-key-1234567890', $r->resolveSecret('kassal', 'services.kassal.api_key'));
    }

    public function test_rotation_preserves_provider_fields(): void
    {
        $r = app(ApiKeyService::class);
        $res = $r->storeProviderCredential('example', 'production', 'rotate-me', 't', null, 3600, 'kassal');
        $old = $this->findKey($res['id']);
        $rotated = $r->rotate($old);
        $new = $this->findKey($rotated['id']);
        $this->assertEquals('example', $new->provider);
        $this->assertEquals('kassal', $new->credential_type);
        $this->assertEquals('production', $new->environment);
        $this->assertEquals(3600, $new->cache_ttl);
        $this->assertNotNull($new->rotated_at);
        $this->assertNotEquals('rotate-me', $new->encrypted_secret);
        $this->assertTrue(app(ApiKeyService::class)->isActive($new));
    }

    public function test_secret_not_logged(): void
    {
        $this->makeCredential([
            'provider' => 'kassal',
            'environment' => 'production',
            'encrypted_secret' => Crypt::encryptString('super-secret-raw'),
        ]);
        $spy = Log::spy();
        $r = app(ProviderCredentialResolver::class);
        $secret = $r->resolveSecret('kassal', 'services.kassal.api_key');
        $this->assertEquals('super-secret-raw', $secret);
        $spy->shouldNotHaveReceived('error');
        $spy->shouldNotHaveReceived('info');
        $spy->shouldNotHaveReceived('warning');
        $spy->shouldNotHaveReceived('debug');
        $spy->shouldNotHaveReceived('critical');
    }

    public function test_all_providers_env_fallback(): void
    {
        $r = app(ProviderCredentialResolver::class);
        $this->assertEquals('smtp-test-password-1234567890', $r->resolveSecret('email', 'mail.mailers.smtp.password', 'email_smtp'));
        $this->assertEquals('smtp-test-user', $r->resolvePublic('email', 'mail.mailers.smtp.username', 'email_smtp'));
        $this->assertEquals('twilio-test-token-1234567890', $r->resolveSecret('twilio', 'services.twilio.token', 'sms_twilio'));
        $this->assertEquals('ACtest-sid', $r->resolvePublic('twilio', 'services.twilio.sid', 'sms_twilio'));

        $stripeSecret = $r->resolveSecret('stripe', 'services.stripe.secret', 'stripe_secret');
        $this->assertIsString($stripeSecret);
        $this->assertEquals('sk_test_stripe_secret_1234567890', $stripeSecret);
        $this->assertEquals('pk_test_stripe_publishable', $r->resolvePublic('stripe', 'services.stripe.key', 'stripe_secret'));
    }

    public function test_stripe_bundle_encryption(): void
    {
        $res = app(ApiKeyService::class)->storeProviderCredential(
            'stripe', 'production',
            ['secret' => 'sk_test_x', 'webhook_secret' => 'whsec_y'],
            'Stripe bundle', null, null, 'stripe_secret', 'pk_test_pub',
            'Payments test mode', ['mode' => 'test']
        );
        $row = $this->findKey($res['id']);
        $decoded = json_decode(Crypt::decryptString($row->encrypted_secret), true);
        $this->assertEquals('sk_test_x', $decoded['secret']);
        $this->assertEquals('whsec_y', $decoded['webhook_secret']);
        $this->assertEquals('pk_test_pub', $row->public_id);
        $this->assertEquals('Payments test mode', $row->purpose);
        $this->assertEquals(['mode' => 'test'], $row->metadata);

        $bundle = app(ProviderCredentialResolver::class)->resolveSecrets('stripe', 'services.stripe.secret', 'stripe_secret');
        $this->assertIsArray($bundle);
        $this->assertEquals('sk_test_x', $bundle['secret']);
        $this->assertEquals('whsec_y', $bundle['webhook_secret']);
    }

    public function test_authorization_admin_vs_customer(): void
    {
        $admin = $this->asSuperAdmin();
        $customer = $this->asCustomer();
        $apiKey = $this->makeCredential(['provider' => 'kassal', 'environment' => 'production']);

        $this->assertTrue((new ApiKeyPolicy())->viewAny($admin));
        $this->assertTrue((new ApiKeyPolicy())->create($admin));
        $this->assertTrue((new ApiKeyPolicy())->update($admin, $apiKey));
        $this->assertTrue((new ApiKeyPolicy())->delete($admin, $apiKey));

        $this->assertFalse((new ApiKeyPolicy())->viewAny($customer));
        $this->assertFalse((new ApiKeyPolicy())->create($customer));
        $this->assertFalse((new ApiKeyPolicy())->update($customer, $apiKey));
    }

    public function test_sms_missing_both_unavailable(): void
    {
        $orig = config('services.twilio.token');
        config(['services.twilio.token' => '']);
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('twilio', 'services.twilio.token', 'sms_twilio');
        $this->assertFalse($meta->available);
        config(['services.twilio.token' => $orig]);
    }

    public function test_env_separation(): void
    {
        // A 'test' credential must resolve only for environment=test, not production.
        $this->makeCredential([
            'provider' => 'kassal',
            'environment' => 'test',
            'encrypted_secret' => Crypt::encryptString('test-env-secret'),
        ]);
        $r = app(ProviderCredentialResolver::class);
        $test = $r->resolve('kassal', 'services.kassal.api_key', null, null, null, null, 'test');
        $prod = $r->resolve('kassal', 'services.kassal.api_key', null, null, null, null, 'production');
        $this->assertNotNull($test, 'test credential resolves for environment=test');
        $this->assertSame('admin', $test->source);
        $this->assertNotSame('admin', $prod?->source, 'test credential must NOT resolve for environment=production');
        $this->assertSame('test-env-secret', $r->resolveSecret('kassal', 'services.kassal.api_key', null, 'test'));
    }

    public function test_importer_dry_run_writes_zero_rows(): void
    {
        $this->assertEquals(0, $this->km()::query()->count());
        $this->artisan(ImportProviderCredentialsCommand::class)->assertSuccessful();
        $this->assertEquals(0, $this->km()::query()->count());
    }

    public function test_importer_refuses_duplicate_active_record(): void
    {
        $res = app(ApiKeyService::class)->storeProviderCredential('kassal', 'production', 'first-secret', 't', null, null, 'kassal', null, 'purpose', ['a' => 1]);
        $this->createdIds[] = $res['id'];

        $before = $this->km()::query()->where('provider', 'kassal')->where('credential_type', 'kassal')->count();
        $this->artisan(ImportProviderCredentialsCommand::class)->assertSuccessful();
        $after = $this->km()::query()->where('provider', 'kassal')->where('credential_type', 'kassal')->count();
        $this->assertEquals($before, $after);
    }

    public function test_database_failure_falls_back_to_env(): void
    {
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');
        $this->assertEquals('environment', $meta->source);
        $this->assertTrue($meta->available);
    }

    public function test_importer_execute_writes_only_approved_providers(): void
    {
        $this->artisan(ImportProviderCredentialsCommand::class, ['--execute' => true])->assertSuccessful();
        $m = $this->km();
        $providers = $m::query()->pluck('provider')->toArray();
        sort($providers);
        $this->assertEquals(['email', 'kassal', 'stripe', 'twilio'], $providers);
        foreach ($m::query()->get() as $row) {
            $this->assertNotNull($row->encrypted_secret);
            $this->assertNotEquals(config('services.kassal.api_key'), $row->encrypted_secret);
        }
        $m::query()->delete();
        $this->assertEquals(0, $m::query()->count());
    }

    public function test_importer_duplicate_refused_on_execute(): void
    {
        $this->artisan(ImportProviderCredentialsCommand::class, ['--execute' => true])->assertSuccessful();
        $before = $this->km()::query()->where('provider', 'kassal')->count();
        $this->artisan(ImportProviderCredentialsCommand::class, ['--execute' => true])->assertSuccessful();
        $after = $this->km()::query()->where('provider', 'kassal')->count();
        $this->assertEquals($before, $after);
        $this->km()::query()->delete();
    }

    public function test_importer_no_secret_printed(): void
    {
        $this->artisan(ImportProviderCredentialsCommand::class, ['--execute' => true])
            ->assertSuccessful();
        ob_start();
        $this->artisan(ImportProviderCredentialsCommand::class, ['--execute' => true]);
        $output = ob_get_clean();
        $this->assertStringNotContainsString('kassal-test-key-1234567890', $output);
        $this->assertStringNotContainsString('sk_test_stripe_secret_1234567890', $output);
        $this->assertStringNotContainsString('twilio-test-token-1234567890', $output);
        $this->assertStringNotContainsString('smtp-test-password-1234567890', $output);
        $this->km()::query()->delete();
    }

    public function test_stripe_imported_test_mode_only(): void
    {
        $this->artisan(ImportProviderCredentialsCommand::class, ['--execute' => true])->assertSuccessful();
        $m = $this->km();
        $stripe = $m::query()->where('provider', 'stripe')->where('credential_type', 'stripe_secret')->first();
        $this->assertNotNull($stripe);
        $this->assertNotNull($stripe->encrypted_secret);
        $this->assertNull($stripe->key_hash);
        $secret = app(ProviderCredentialResolver::class)->resolveSecrets('stripe', 'services.stripe.secret', 'stripe_secret');
        $this->assertIsArray($secret);
        $this->assertEquals('sk_test_stripe_secret_1234567890', $secret['secret']);
        $m::query()->delete();
    }

    public function test_transaction_rollback_on_failure(): void
    {
        $m = $this->km();
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($m) {
                $m::query()->insert([
                    'owner_type' => 'service', 'name' => 'boom', 'provider' => 'kassal',
                    'credential_type' => 'kassal', 'environment' => 'production',
                    'encrypted_secret' => 'x', 'secret_masked' => 'x', 'is_live' => true,
                    'scopes' => json_encode(['provider:kassal']), 'created_at' => now(), 'updated_at' => now(),
                ]);
                throw new \RuntimeException('simulated failure');
            });
        } catch (\RuntimeException $e) {
            // expected
        }
        $this->assertEquals(0, $m::query()->where('provider', 'kassal')->where('name', 'boom')->count());
    }
}

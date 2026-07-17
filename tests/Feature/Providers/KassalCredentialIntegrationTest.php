<?php

namespace Tests\Feature\Providers;

use App\Models\ApiKey;
use App\Models\User;
use App\Policies\ApiKeyPolicy;
use App\Services\ApiKeyService;
use App\Services\Catalog\KassalCatalogService;
use App\Services\Providers\ProviderCredentialResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class KassalCredentialIntegrationTest extends TestCase
{
    // NOTE: This test writes ApiKey rows to verify encryption at rest, then
    // deletes them in tearDown so no production data is left behind.

    private array $createdIds = [];

    protected function tearDown(): void
    {
        if (!empty($this->createdIds)) {
            ApiKey::whereIn('id', $this->createdIds)->forceDelete();
        }
        parent::tearDown();
    }

    private function makeCredential(array $attrs = []): ApiKey
    {
        $cred = ApiKey::create(array_merge([
            'owner_type' => 'service',
            'name' => 'Kassal test',
            'key_hash' => hash('sha256', 'test-'.uniqid()),
            'key_prefix' => 'bk_tes',
            'provider' => 'kassal',
            'environment' => 'production',
            'encrypted_secret' => Crypt::encryptString('bk_live_K5jtSECRET1234567890NWSk'),
            'secret_masked' => 'bk_l***NWSk',
            'is_live' => true,
            'scopes' => ['provider:kassal'],
        ], $attrs));
        $this->createdIds[] = $cred->id;
        return $cred;
    }

    public function test_secret_is_encrypted_at_rest(): void
    {
        $plain = 'bk_live_K5jtSECRET1234567890NWSk';
        $cred = $this->makeCredential(['encrypted_secret' => Crypt::encryptString($plain)]);

        // Raw DB column must not contain the plaintext.
        $raw = \DB::selectOne("SELECT encrypted_secret FROM api_keys WHERE id = ?", [$cred->id]);
        $this->assertStringNotContainsString($plain, $raw->encrypted_secret);
        // Decryption round-trips.
        $this->assertSame($plain, Crypt::decryptString($raw->encrypted_secret));
    }

    public function test_secret_absent_from_serialized_model(): void
    {
        $cred = $this->makeCredential();
        $array = $cred->toArray();
        $json = json_encode($cred->toArray());
        $this->assertArrayNotHasKey('encrypted_secret', $array);
        $this->assertArrayNotHasKey('last_health_error', $array);
        $this->assertStringNotContainsString('bk_live_K5jtSECRET', $json);
    }

    public function test_admin_credential_wins_over_env_fallback(): void
    {
        $this->makeCredential(['encrypted_secret' => Crypt::encryptString('admin_secret_value')]);

        /** @var ProviderCredentialResolver $r */
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');

        $this->assertTrue($meta->available);
        $this->assertSame('admin', $meta->source);
        $this->assertSame('bk_l***NWSk', $meta->maskedValue);

        $secret = $r->resolveSecret('kassal', 'services.kassal.api_key');
        $this->assertSame('admin_secret_value', $secret);
    }

    public function test_inactive_admin_credential_falls_back_to_env(): void
    {
        // Admin credential exists but is revoked -> env fallback wins.
        $this->makeCredential([
            'encrypted_secret' => Crypt::encryptString('admin_secret_value'),
            'revoked_at' => now(),
        ]);

        /** @var ProviderCredentialResolver $r */
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');

        $this->assertTrue($meta->available);
        $this->assertSame('environment', $meta->source);
    }

    public function test_missing_both_gives_unavailable(): void
    {
        // No admin credential; temporarily pretend env is empty.
        $original = config('services.kassal.api_key');
        config(['services.kassal.api_key' => '']);

        /** @var ProviderCredentialResolver $r */
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');

        config(['services.kassal.api_key' => $original]);

        $this->assertFalse($meta->available);
        $this->assertNull($meta->source);

        $secret = $r->resolveSecret('kassal', 'services.kassal.api_key');
        $this->assertNull($secret);
    }

    public function test_invalid_encrypted_value_fails_safely(): void
    {
        // Store a value that looks encrypted but cannot be decrypted.
        $this->makeCredential(['encrypted_secret' => 'definitely-not-valid-ciphertext']);

        /** @var ProviderCredentialResolver $r */
        $r = app(ProviderCredentialResolver::class);
        $meta = $r->resolve('kassal', 'services.kassal.api_key');

        $this->assertFalse($meta->available);
        $this->assertSame('admin', $meta->source); // record exists but unusable
        $secret = $r->resolveSecret('kassal', 'services.kassal.api_key');
        $this->assertNull($secret);
    }

    public function test_rotation_preserves_provider_fields_and_sets_rotated_at(): void
    {
        $cred = $this->makeCredential();
        $before = $cred->rotated_at;

        $result = app(ApiKeyService::class)->rotate($cred);
        $this->createdIds[] = $result['id'];

        $rotated = ApiKey::find($result['id']);
        $this->assertSame('kassal', $rotated->provider);
        $this->assertSame('production', $rotated->environment);
        $this->assertNotNull($rotated->rotated_at);
        $this->assertNotEquals($before, $rotated->rotated_at);
        // The provider secret is never re-revealed by rotation.
        $this->assertNotSame('bk_live_K5jtSECRET1234567890NWSk', $result['api_key']);
    }

    public function test_mask_secret_helper(): void
    {
        $svc = app(ApiKeyService::class);
        $this->assertSame('bk_l***NWSk', $svc->maskSecret('bk_live_K5jtSECRET1234567890NWSk'));
    }

    public function test_secret_absent_from_logs_on_resolve(): void
    {
        $this->makeCredential(['encrypted_secret' => Crypt::encryptString('admin_secret_value')]);

        Log::spy();
        /** @var ProviderCredentialResolver $r */
        $r = app(ProviderCredentialResolver::class);
        $r->resolveSecret('kassal', 'services.kassal.api_key');

        Log::shouldNotHaveReceived('error', \Mockery::capture($args = null));
        // Ensure no logged message contains the secret.
        Log::assertNothingLogged();
    }

    public function test_unauthorized_user_cannot_create_credentials(): void
    {
        $guest = new User();
        $guest->id = 999999; // not persisted; only used for policy ability check
        $policy = new ApiKeyPolicy();
        // Plain user without admin.system.manage must be denied create/update.
        $this->assertFalse($policy->create($guest));
        // Build a throwaway credential object in-memory (no DB write) for the update check.
        $cred = new ApiKey();
        $cred->provider = 'kassal';
        $cred->environment = 'production';
        $this->assertFalse($policy->update($guest, $cred));
    }

    public function test_kassal_catalog_still_returns_products(): void
    {
        // Catalog must continue to return normalized data regardless of source.
        /** @var KassalCatalogService $k */
        $k = app(KassalCatalogService::class);
        $this->assertTrue($k->isConfigured());

        $prods = $k->searchProducts('melk', null, 1, 3);
        $this->assertArrayHasKey('data', $prods);
        $this->assertGreaterThan(0, count($prods['data']));
    }

    public function test_no_payment_or_checkout_behavior_changes(): void
    {
        // KassalCatalogService has no payment/checkout methods; assert none.
        $ref = new \ReflectionClass(KassalCatalogService::class);
        foreach ($ref->getMethods(\ReflectionMethod::IS_PUBLIC) as $m) {
            $this->assertStringNotContainsString('payment', strtolower($m->getName()));
            $this->assertStringNotContainsString('checkout', strtolower($m->getName()));
            $this->assertStringNotContainsString('charge', strtolower($m->getName()));
        }
    }
}

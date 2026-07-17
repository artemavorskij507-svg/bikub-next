<?php
namespace Tests\Feature\Providers;

use App\Services\Providers\ProviderCredentialResolver;
use App\Models\ApiKey;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StripeEnvironmentSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'pgsql']);
        \DB::purge('pgsql');
        $this->svc = app(ApiKeyService::class);
    }

    private function seedStripeTestRecord(): void
    {
        // Create a Stripe credential marked environment=test (mirrors production correction)
        $this->svc->storeProviderCredential(
            provider: 'stripe',
            environment: 'test',
            secret: 'sk_test_SEPARATION_PROOF_1234567890',
            name: 'Stripe test',
            credentialType: 'stripe_secret',
            publicId: 'pk_test_sep'
        );
    }

    public function test_stripe_test_record_resolves_only_for_test_environment(): void
    {
        $this->seedStripeTestRecord();
        $r = app(ProviderCredentialResolver::class);

        // resolve() signature: (provider, envSecretKey, envBaseUrl, envCacheTtl, envPublicKey, credentialType, environment)
        $test = $r->resolve('stripe', 'services.stripe.secret', null, null, null, 'stripe_secret', 'test');
        $prod = $r->resolve('stripe', 'services.stripe.secret', null, null, null, 'stripe_secret', 'production');
        $live = $r->resolve('stripe', 'services.stripe.secret', null, null, null, 'stripe_secret', 'live');

        $this->assertNotNull($test, 'test Stripe record should resolve for environment=test');
        $this->assertSame('admin', $test->source, 'test Stripe must resolve from admin store');

        // production / live must NOT resolve the test record (separation enforced):
        // the resolver must not return the admin (test) credential for those environments.
        $this->assertNotSame('admin', $prod?->source, 'test Stripe must NOT resolve for environment=production');
        $this->assertNotSame('admin', $live?->source, 'test Stripe must NOT resolve for environment=live');
        $this->assertFalse($prod?->available ?? false, 'production env must not surface an available test credential');
        $this->assertFalse($live?->available ?? false, 'live env must not surface an available test credential');
    }

    public function test_stripe_test_record_cannot_be_used_for_live_secret_resolution(): void
    {
        $this->seedStripeTestRecord();
        $r = app(ProviderCredentialResolver::class);

        // resolveSecrets signature: (provider, envSecretKey, credentialType, environment)
        $liveSecret = $r->resolveSecrets('stripe', 'services.stripe.secret', 'stripe_secret', 'production');
        $testSecret = $r->resolveSecrets('stripe', 'services.stripe.secret', 'stripe_secret', 'test');

        $this->assertNull($liveSecret, 'live secret resolution must not surface the test credential');
        $this->assertNotNull($testSecret, 'test secret resolution must surface the test credential');
    }

    public function test_exactly_one_active_stripe_test_record_exists(): void
    {
        $this->seedStripeTestRecord();
        $active = ApiKey::where('provider', 'stripe')
            ->where('environment', 'test')
            ->whereNull('revoked_at')
            ->count();
        $this->assertSame(1, $active, 'exactly one active Stripe test record');
        // The resolver surfaces exactly that one record for environment=test
        $r = app(ProviderCredentialResolver::class);
        $resolved = $r->resolve('stripe', 'services.stripe.secret', null, null, null, 'stripe_secret', 'test');
        $this->assertNotNull($resolved);
        $this->assertSame('test', $resolved->environment);
    }

    public function test_existing_production_providers_still_resolve_without_environment_arg(): void
    {
        // Regression: calling resolve() without an environment arg still matches active records.
        $this->svc->storeProviderCredential('kassal', 'production', 'K_PROD_1234567890', 'k', null, 3600, 'kassal');
        $r = app(ProviderCredentialResolver::class);
        $kassal = $r->resolve('kassal', 'services.kassal.api_key', null, null, null, 'kassal', null);
        $this->assertNotNull($kassal);
        $this->assertSame('admin', $kassal->source);
    }
}

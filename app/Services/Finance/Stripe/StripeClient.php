<?php
namespace App\Services\Finance\Stripe;

use App\Data\Payments\PaymentProviderResult;
use App\Services\Providers\ProviderCredentialResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StripeClient
{
    private string $baseUrl = 'https://api.stripe.com/v1';

    public function __construct(private readonly ProviderCredentialResolver $resolver)
    {
    }

    /**
     * Secret API key, resolved from Admin module then env fallback.
     * Never logged; never returned to a response path.
     */
    private function secret(): ?string
    {
        return $this->resolver->resolveSecret('stripe', 'services.stripe.secret', 'stripe_secret')
            ?? config('services.stripe.secret');
    }

    public function isReady(): bool
    {
        return filled($this->secret());
    }

    public function post(string $endpoint, array $params): PaymentProviderResult
    {
        if (!$this->isReady()) {
            return new PaymentProviderResult(false, 'Stripe secret key is not configured.');
        }
        try {
            $response = Http::withBasicAuth($this->secret(), '')
                ->asForm()
                ->post($this->baseUrl . $endpoint, $params);
            $body = $response->json();
            if ($response->successful()) {
                return new PaymentProviderResult(true, 'OK', $body['id'] ?? null, $body);
            }
            $error = $body['error']['message'] ?? 'Stripe error: ' . $response->status();
            Log::warning('Stripe API error', ['endpoint' => $endpoint, 'error' => $body]);
            return new PaymentProviderResult(false, $error, null, $body);
        } catch (\Throwable $e) {
            Log::error('Stripe request failed', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);
            return new PaymentProviderResult(false, 'Stripe request failed: ' . $e->getMessage());
        }
    }
}

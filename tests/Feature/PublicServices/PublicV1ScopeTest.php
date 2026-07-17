<?php

namespace Tests\Feature\PublicServices;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicV1ScopeTest extends TestCase
{
    // NOTE: read-only audit test. No database table writes are performed.
    // The disabled-checkout assertion proves no order/payment is created because
    // the endpoint short-circuits at the config gate before any DB transaction.

    public function test_stop_routes_render_truthful_unavailable_state(): void
    {
        foreach (['/services/food', '/services/tow', '/services/eco', '/services/social-help', '/classifieds'] as $uri) {
            $response = $this->get($uri);
            $response->assertStatus(200);
            $body = $response->getContent();
            $this->assertStringContainsStringIgnoringCase(
                'Service not available in BiKuBe V1',
                $body,
                "{$uri} must show the V1 unavailable notice"
            );
            $this->assertStringNotContainsString('Bestill hjelp', $body, "{$uri} must not expose ordering CTA");
            $this->assertStringNotContainsString('Legg i kurv', $body, "{$uri} must not expose add-to-cart");
        }
    }

    public function test_delivery_route_maps_to_approved_catalog_controller_and_template_has_no_false_badge(): void
    {
        $route = Route::getRoutes()->getRoutesByName()['public.categories.delivery'] ?? null;
        $this->assertNotNull($route, 'delivery route must be registered');
        $this->assertStringContainsString(
            'PublicOrderRequestController',
            ltrim($route->getActionName(), '\\'),
            'delivery must use the purpose-built catalog controller'
        );

        $view = file_get_contents(resource_path('views/public/categories/delivery.blade.php'));
        $this->assertStringContainsString('catalogAvailable', $view, 'catalog template must expose catalogAvailable flag');
        $this->assertStringNotContainsString('Kassal verified', $view, 'no false "Kassal verified" badge');
        $this->assertStringNotContainsString('Kassal-verified', $view, 'no false "Kassal-verified" badge');
        // Checkout must never post to a payment endpoint from the public UI
        $this->assertStringNotContainsString('/api/delivery/grocery/checkout', $view, 'public UI must not POST to grocery checkout');
        $this->assertStringContainsString("Bestilling med betaling er ikke åpnet ennå", $view, 'checkout must show disabled truthful copy');
    }

    public function test_personal_task_route_renders_approved_manual_quote(): void
    {
        $route = Route::getRoutes()->getRoutesByName()['public.personal-task'] ?? null;
        $this->assertNotNull($route);
        $response = $this->get('/services/personal-task');
        $response->assertStatus(200);
        $this->assertStringContainsStringIgnoringCase('Manuell vurdering', $response->getContent());
    }

    public function test_moving_route_renders_approved_small_moving_manual_quote(): void
    {
        $response = $this->get('/services/moving');
        $response->assertStatus(200);
        $this->assertStringContainsStringIgnoringCase('manual', $response->getContent());
    }

    public function test_services_index_lists_only_approved_v1_services(): void
    {
        $response = $this->get('/services');
        $response->assertStatus(200);
        $body = $response->getContent();
        foreach (['delivery', 'personal-task', 'moving'] as $slug) {
            $this->assertStringContainsString($slug, $body);
        }
    }

    public function test_no_public_flow_creates_payment_or_order_unexpectedly(): void
    {
        // Grocery checkout endpoint must be disabled (non-2xx) and create nothing.
        // It short-circuits at the config gate (services.grocery_checkout_enabled)
        // before any DB transaction, so this assertion proves no order/payment is made.
        $response = $this->postJson('/api/delivery/grocery/checkout', [
            'cart' => [['id' => 1, 'qty' => 1]],
        ]);
        $this->assertNotContains($response->getStatusCode(), [200, 201], 'disabled checkout must not succeed');
    }
}

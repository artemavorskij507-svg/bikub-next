<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Http\Controllers\CustomerOsController;
use Illuminate\Routing\Route as LaravelRoute;
use Tests\TestCase;

final class CustomerOsApiContractTest extends TestCase
{
    public function test_customer_api_routes_precede_and_are_not_swallowed_by_ui_catch_all(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes());
        $api = $routes->filter(fn (LaravelRoute $route) => str_starts_with($route->uri(), 'account/api/'));

        $this->assertNotEmpty($api);
        $this->assertTrue($api->every(fn (LaravelRoute $route) => ! str_contains($route->getActionName(), '@app')));

        $catchAll = $routes->first(fn (LaravelRoute $route) => $route->getName() === 'account.app');
        $this->assertNotNull($catchAll);
        $this->assertSame('account/{customerOsPath?}', $catchAll->uri());
        $this->assertSame(CustomerOsController::class.'@app', $catchAll->getActionName());
    }

    public function test_account_routes_have_unique_names_and_method_uri_pairs(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn (LaravelRoute $route) => str_starts_with($route->uri(), 'account'));

        $names = $routes->pluck('action.as')->filter();
        $this->assertSame($names->count(), $names->unique()->count());

        $pairs = $routes->flatMap(fn (LaravelRoute $route) => collect($route->methods())
            ->reject(fn (string $method) => $method === 'HEAD')
            ->map(fn (string $method) => $method.' '.$route->uri()));
        $this->assertSame($pairs->count(), $pairs->unique()->count());
    }

    public function test_bootstrap_does_not_publish_optimistic_capability_true_values(): void
    {
        $source = file_get_contents(app_path('Http/Controllers/CustomerOsController.php'));

        $this->assertStringNotContainsString("'liveTracking' => true", $source);
        $this->assertStringNotContainsString("'paymentReservation' => true", $source);
        $this->assertStringNotContainsString("'rewards' => true", $source);
        $this->assertStringContainsString('CustomerRewardCapabilityResolver', $source);
        $this->assertStringContainsString("return \$availability['capabilities'];", $source);
        foreach ([
            'reward_benefits.activation_enabled',
            'rewards.auto_triggers_enabled',
            'rewards.referral_points_enabled',
            'rewards.order_points_enabled',
            'rewards.coupon_points_enabled',
            'rewards.wallet_enabled',
            'rewards.referrals_enabled',
            'rewards.loyalty_enabled',
        ] as $configKey) {
            $this->assertStringNotContainsString("config('{$configKey}'", $source);
        }
    }
}

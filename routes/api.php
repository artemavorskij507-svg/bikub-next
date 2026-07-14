<?php
use App\Http\Controllers\Api\ResendWebhookController;
use App\Http\Controllers\Api\VippsMobilePayWebhookController;
use Illuminate\Support\Facades\Route;

Route::post("/webhooks/resend", ResendWebhookController::class)->name("api.webhooks.resend");
Route::post('/payments/vipps-mobilepay/webhook',VippsMobilePayWebhookController::class)->middleware('throttle:60,1')->name('payments.vipps-mobilepay.webhook');

// E1 — Public catalog search (no auth, key stays server-side)
Route::get('/catalog/products', \App\Http\Controllers\Api\CatalogProductsController::class . '@index')
    ->middleware('throttle:60,1')
    ->name('api.catalog.products');

// E2: Grocery cart checkout
Route::post('/delivery/grocery/checkout', [App\Http\Controllers\Api\GroceryCheckoutController::class, 'store'])->middleware('throttle:20,1')->name('api.delivery.grocery.checkout');

// Stage 5 (TREK pattern adoption) — read-only MCP gateway. Deny-by-default:
// EnsureMcpGatewayEnabled aborts 404 unless MCP_GATEWAY_ENABLED=true, and
// every action additionally requires the mcp:read Sanctum token ability plus
// the same OrderPolicy the admin UI already enforces. No Tools/write routes
// exist here — Resources (read-only) only, matching TREK's own confirmed
// Resources/Tools separation.
Route::prefix('mcp')
    ->middleware([\App\Http\Middleware\EnsureMcpGatewayEnabled::class, 'throttle:60,1'])
    ->group(function () {
        Route::get('/manifest', [\App\Http\Controllers\Mcp\McpGatewayController::class, 'manifest'])->name('api.mcp.manifest');
        Route::get('/resources/orders/{order}', [\App\Http\Controllers\Mcp\McpGatewayController::class, 'showOrder'])->name('api.mcp.resources.orders.show');
    });

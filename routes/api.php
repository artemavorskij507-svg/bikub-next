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

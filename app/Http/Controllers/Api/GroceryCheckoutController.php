<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\GroceryCheckoutRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentRecord;
use App\Services\Catalog\KassalCatalogService;
use App\Services\Finance\PaymentProviderManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GroceryCheckoutController
{
    /**
     * POST /delivery/grocery/checkout
     * Accept cart from E1, verify prices, create Order + OrderItems + PaymentIntent
     */
    public function store(
        GroceryCheckoutRequest $req,
        KassalCatalogService $kassal,
        PaymentProviderManager $paymentMgr
    ): JsonResponse {
        if (! config('services.grocery_checkout_enabled', false)) {
            return response()->json([
                'error' => 'Grocery checkout is not available yet. No order or payment has been created.',
            ], 503);
        }

        try {
            return DB::transaction(function () use ($req, $kassal, $paymentMgr) {
                $cart = $req->input('cart', []);
                $user = $req->user();
                $userId = $user?->id;
                $profileName = trim((string) ($user?->name ?? ''));
                $profileEmail = trim((string) ($user?->email ?? ''));
                $manualName = trim((string) $req->input('customer_name', ''));
                $manualEmail = trim((string) $req->input('customer_email', ''));
                $manualPhone = trim((string) $req->input('customer_phone', ''));
                $deliveryFor = $req->input('delivery_for') === 'other' ? 'other' : 'self';
                $customerName = $manualName !== '' ? $manualName : ($profileName !== '' ? $profileName : null);
                $customerEmail = $manualEmail !== '' ? $manualEmail : ($profileEmail !== '' ? $profileEmail : null);
                $customerPhone = $manualPhone !== '' ? $manualPhone : null;
                $contactSource = $user ? (($manualEmail !== '' || $manualPhone !== '' || $manualName !== '') ? 'manual' : 'profile') : 'guest';

                // E2.1: Price verification - for each item, check Kassal if EAN exists
                $verifiedItems = [];
                $errors = [];

                foreach ($cart as $idx => $item) {
                    $itemPrice = (float)($item['price'] ?? 0);
                    $verified = false;
                    $serverPrice = $itemPrice;
                    $priceSource = $item['source'] ?? 'static';

                    // If Kassal source + EAN, lookup live price
                    if ($item['source'] === 'kassal' && !empty($item['ean'])) {
                        try {
                            $kassalResult = $kassal->getProductByEan($item['ean']);
                            if ($kassalResult && isset($kassalResult['current_price'])) {
                                $serverPrice = (float)$kassalResult['current_price'];
                                $verified = true;
                                $priceSource = 'kassal_verified';
                            }
                        } catch (\Throwable $e) {
                            Log::warning("E2: Kassal price lookup failed for EAN {$item['ean']}", ['err' => $e->getMessage()]);
                            // Mark as price_unverified, continue (do not block)
                            $verified = false;
                            $priceSource = 'kassal_lookup_failed';
                        }
                    }

                    $verifiedItems[] = [
                        'idx' => $idx,
                        'name' => $item['name'],
                        'qty' => (int)($item['quantity'] ?? 1),
                        'frontend_price' => $itemPrice,
                        'server_price' => $serverPrice,
                        'ean' => $item['ean'] ?? null,
                        'id' => $item['id'] ?? null,
                        'store_name' => $item['store_name'] ?? null,
                        'store_code' => $item['store_code'] ?? null,
                        'source' => $item['source'] ?? 'static',
                        'price_verified' => $verified,
                        'price_source' => $priceSource,
                    ];
                }

                // E2.2: Calculate totals
                $subtotal = 0;
                foreach ($verifiedItems as $vItem) {
                    $subtotal += $vItem['server_price'] * $vItem['qty'];
                }

                // Buffer 5% for variance (shopper substitutions, weight-based items)
                $buffer = round($subtotal * 0.05, 2);
                $deliveryFee = 39.00; // NOK, fixed for MVP
                $serviceFee = 0.00;
                $authorizedTotal = $subtotal + $buffer + $deliveryFee + $serviceFee;

                // E2.3: Create Order
                $order = Order::create([
                    'order_number' => 'ORD-' . time() . '-' . mt_rand(1000, 9999),
                    'customer_id' => $userId,
                    'service_scenario_id' => \App\Models\ServiceScenario::where('slug', 'delivery-groceries')->value('id') ?? 1,
                    'service_scenario_key' => 'delivery.groceries',
                    'customer_name' => $customerName,
                    'customer_email' => $customerEmail,
                    'customer_phone' => $customerPhone,
                    'status' => 'submitted',
                    'payment_status' => 'pending',
                    'source' => 'e2_checkout',
                    'locale' => app()->getLocale(),
                    'currency' => 'NOK',
                    'estimated_total' => $authorizedTotal,
                    'final_total' => null,
                    'metadata' => [
                        'cart_source' => 'kassal',
                        'products_subtotal' => $subtotal,
                        'buffer_amount' => $buffer,
                        'delivery_fee' => $deliveryFee,
                        'service_fee' => $serviceFee,
                        'authorized_total' => $authorizedTotal,
                        'delivery_address' => $req->input('delivery_address'),
                        'delivery_notes' => $req->input('delivery_notes'),
                        'delivery_for' => $deliveryFor,
                        'delivery_recipient' => $deliveryFor === 'other' ? [
                            'name' => $req->input('recipient_name'),
                            'phone' => $req->input('recipient_phone'),
                        ] : null,
                        'contact_source' => $contactSource,
                        'price_verification_at' => now()->toIso8601String(),
                    ],
                ]);

                // E2.4: Create OrderItems
                foreach ($verifiedItems as $vItem) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'title' => $vItem['name'],
                        'description' => $vItem['store_name'] ? "{$vItem['store_name']}" : null,
                        'quantity' => $vItem['qty'],
                        'unit_price' => $vItem['server_price'],
                        'total_price' => $vItem['server_price'] * $vItem['qty'],
                        'metadata' => [
                            'ean' => $vItem['ean'],
                            'provider_id' => $vItem['id'],
                            'store_id' => $vItem['store_code'],
                            'store_name' => $vItem['store_name'],
                            'source' => $vItem['source'],
                            'price_verified' => $vItem['price_verified'],
                            'price_source' => $vItem['price_source'],
                            'frontend_price' => $vItem['frontend_price'],
                            'server_price' => $vItem['server_price'],
                            'scan_status' => 'pending',
                            'shopping_status' => 'pending',
                            'scanned_at' => null,
                            'verification_checked_at' => now()->toIso8601String(),
                        ],
                    ]);
                }

                // E2.5: Create PaymentRecord + Stripe PaymentIntent
                $payment = PaymentRecord::create([
                    'payment_number' => 'PAY-' . time(),
                    'order_id' => $order->id,
                    'customer_id' => $userId,
                    'provider' => 'stripe',
                    'status' => 'intent_created',
                    'currency' => 'nok',
                    'amount' => $authorizedTotal,
                    'idempotency_key' => hash('sha256', "{$order->id}:" . time()),
                    'metadata' => [
                        'scenario' => 'delivery.groceries',
                        'source' => 'e2_checkout',
                        'payment_intent_status' => null,
                    ],
                ]);

                // E2.6: Create Stripe PaymentIntent (manual capture)
                $stripeProvider = $paymentMgr->provider();
                if (!$stripeProvider || !$stripeProvider->isConfigured()) {
                    return response()->json([
                        'error' => 'Payment provider not configured',
                        'order_id' => $order->id,
                    ], 503);
                }

                $stripeResult = $stripeProvider->createPaymentIntent($payment);
                if (!$stripeResult->successful) {
                    Log::error('E2: Stripe PaymentIntent failed', [
                        'order_id' => $order->id,
                        'error' => $stripeResult->message,
                    ]);
                    // Order + items created, but Stripe failed — return order with payment_unavailable
                    // Customer can retry payment from order page. No fake success.
                    return response()->json([
                        'success'           => true,
                        'payment_available' => false,
                        'payment_error'     => $stripeResult->message,
                        'order' => [
                            'id'               => $order->id,
                            'number'           => $order->order_number,
                            'status'           => 'submitted',
                            'payment_status'   => 'pending',
                            'authorized_total' => $payment->amount,
                            'items_count'      => count($verifiedItems),
                        ],
                        'payment' => [
                            'id'                 => $payment->id,
                            'number'             => $payment->payment_number,
                            'provider_reference' => null,
                            'status'             => 'pending',
                            'amount'             => $payment->amount,
                            'currency'           => 'NOK',
                            'client_secret'      => null,
                        ],
                        'next_step' => 'payment_failed',
                    ], 201);
                }

                // Success: return order + payment details for frontend
                return response()->json([
                    'success' => true,
                    'order' => [
                        'id' => $order->id,
                        'number' => $order->order_number,
                        'status' => $order->status,
                        'payment_status' => $order->payment_status,
                        'authorized_total' => $authorizedTotal,
                        'items_count' => $verifiedItems->count ?? count($verifiedItems),
                    ],
                    'payment' => [
                        'id' => $payment->id,
                        'number' => $payment->payment_number,
                        'provider_reference' => $payment->provider_reference,
                        'status' => $payment->status,
                        'amount' => $authorizedTotal,
                        'currency' => 'NOK',
                        'client_secret' => $payment->metadata['stripe_client_secret'] ?? null,
                    ],
                    'next_step' => 'confirm_payment', // E2.1: client-side Stripe confirmation
                    'admin_url' => '/admin/orders/' . $order->id,
                ], 201);
            });
        } catch (\Throwable $e) {
            Log::error('E2 Checkout fatal error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['error' => 'Checkout failed: ' . $e->getMessage()], 500);
        }
    }
}

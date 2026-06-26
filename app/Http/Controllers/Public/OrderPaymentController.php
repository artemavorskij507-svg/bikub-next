<?php

namespace App\Http\Controllers\Public;

use App\Models\Order;
use App\Models\PaymentRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class OrderPaymentController
{
    public function show(string $orderNumber, Request $request): View|RedirectResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        $payment = PaymentRecord::where('order_id', $order->id)
            ->where('provider', 'stripe')
            ->latest()
            ->first();

        if (!$payment) {
            return redirect('/services/delivery')
                ->with('error', 'Betalingsregistrering ikke funnet.');
        }

        if (in_array($payment->status, ['captured', 'succeeded'])) {
            return view('public.orders.payment-success', compact('order', 'payment'));
        }

        $clientSecret = $request->query('cs') ?: ($payment->metadata['stripe_client_secret'] ?? null);
        $stripePublishableKey = config('services.stripe.key');

        $meta = $order->metadata ?? [];
        $summary = [
            'products_subtotal' => $meta['products_subtotal'] ?? null,
            'buffer_amount'     => $meta['buffer_amount'] ?? null,
            'delivery_fee'      => $meta['delivery_fee'] ?? null,
            'authorized_total'  => $meta['authorized_total'] ?? $order->estimated_total,
            'currency'          => $order->currency ?? 'NOK',
            'delivery_address'  => $meta['delivery_address'] ?? null,
        ];

        $items = $order->items()->get()->map(fn($i) => [
            'name'       => $i->title,
            'quantity'   => (int) $i->quantity,
            'unit_price' => (float) $i->unit_price,
            'total'      => (float) $i->total_price,
            'store'      => $i->metadata['store_name'] ?? null,
            'verified'   => $i->metadata['price_verified'] ?? false,
        ])->toArray();

        return view('public.orders.payment', compact(
            'order', 'payment', 'summary', 'items', 'clientSecret', 'stripePublishableKey'
        ));
    }

    public function updateStatus(string $orderNumber, Request $request): JsonResponse
    {
        $request->validate([
            'payment_intent_id'     => 'required|string',
            'payment_intent_status' => 'required|string',
        ]);

        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $payment = PaymentRecord::where('order_id', $order->id)
            ->where('provider', 'stripe')
            ->latest()
            ->first();

        if (!$payment) {
            return response()->json(['error' => 'Payment record not found'], 404);
        }

        $intentId = $request->input('payment_intent_id');
        if ($payment->provider_reference && $intentId !== $payment->provider_reference) {
            return response()->json(['error' => 'Payment intent mismatch'], 422);
        }

        // E2.1 safety: never trust browser-provided PI status. Verify from Stripe server-side.
        $frontendStatus = $request->input('payment_intent_status');
        $stripeStatus = $frontendStatus;
        $stripeVerified = false;
        $stripeAmountReceived = null;
        $stripeAmountCapturable = null;
        $stripeCaptureMethod = null;

        try {
            $secret = config('services.stripe.secret') ?: env('STRIPE_SECRET');
            if ($secret) {
                $ch = curl_init('https://api.stripe.com/v1/payment_intents/' . rawurlencode($intentId));
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_USERPWD => $secret . ':',
                    CURLOPT_TIMEOUT => 15,
                ]);
                $body = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                if ($body !== false && $httpCode >= 200 && $httpCode < 300) {
                    $pi = json_decode($body, true) ?: [];
                    $stripeStatus = $pi['status'] ?? $stripeStatus;
                    $stripeAmountReceived = $pi['amount_received'] ?? null;
                    $stripeAmountCapturable = $pi['amount_capturable'] ?? null;
                    $stripeCaptureMethod = $pi['capture_method'] ?? null;
                    $stripeVerified = true;
                } else {
                    Log::warning('E2.1 Stripe PI verification failed', [
                        'order_id' => $order->id,
                        'payment_id' => $payment->id,
                        'http_code' => $httpCode,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('E2.1 Stripe PI verification exception', [
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'message' => $e->getMessage(),
            ]);
        }

        if (! $stripeVerified) {
            return response()->json([
                'success' => false,
                'error' => 'Payment status could not be verified with Stripe',
                'payment_status' => 'verification_failed',
                'captured' => false,
                'dispatched' => false,
            ], 422);
        }

        $statusMap = [
            'requires_payment_method' => 'requires_payment_method',
            'requires_confirmation'   => 'requires_confirmation',
            'requires_action'         => 'requires_action',
            'processing'              => 'processing',
            'requires_capture'        => 'reserved',
            'succeeded'               => 'reserved',
            'canceled'                => 'failed',
        ];
        $newStatus = $statusMap[$stripeStatus] ?? 'unknown';

        $payment->update([
            'status'        => $newStatus,
            'authorized_at' => $newStatus === 'reserved' ? now() : $payment->authorized_at,
            'metadata'      => array_merge($payment->metadata ?? [], [
                'stripe_pi_status'       => $stripeStatus,
                'stripe_frontend_status' => $frontendStatus,
                'stripe_pi_id'           => $intentId,
                'stripe_verified_at'     => now()->toIso8601String(),
                'amount_received'        => $stripeAmountReceived,
                'amount_capturable'      => $stripeAmountCapturable,
                'capture_method'         => $stripeCaptureMethod,
                'status_updated_at'      => now()->toIso8601String(),
            ]),
        ]);

        if ($newStatus === 'reserved') {
            $order->update(['payment_status' => 'reserved']);
        } elseif ($newStatus === 'failed') {
            $order->update(['payment_status' => 'failed']);
        }

        return response()->json([
            'success'        => true,
            'payment_status' => $newStatus,
            'captured'       => false,
            'dispatched'     => false,
            'stripe_verified' => $stripeVerified,
        ]);
    }
}

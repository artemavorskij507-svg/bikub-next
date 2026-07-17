<?php

namespace App\Http\Controllers\Public;

use App\Models\Order;
use App\Models\PaymentRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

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
        $stripePublishableKey = app(\App\Services\Providers\ProviderCredentialResolver::class)->resolvePublic('stripe', 'services.stripe.key', 'stripe_secret') ?? config('services.stripe.key');

        $meta = $order->metadata ?? [];
        $summary = [
            'products_subtotal' => $meta['products_subtotal'] ?? null,
            'buffer_amount'     => $meta['buffer_amount'] ?? null,
            'delivery_fee'      => $meta['delivery_fee'] ?? null,
            'authorized_total'  => $meta['authorized_total'] ?? $order->estimated_total,
            'currency'          => $order->currency ?? 'NOK',
            'delivery_address'  => $meta['delivery_address'] ?? null,
        ];

        $user = $request->user();
        $checkoutContact = [
            'customer_name' => $order->customer_name ?: ($user?->name ?? ''),
            'customer_email' => $order->customer_email ?: ($user?->email ?? ''),
            'customer_phone' => $order->customer_phone ?: ($user?->phone ?? ''),
            'delivery_address' => $meta['delivery_address'] ?? ($user?->metadata['default_address'] ?? ''),
            'delivery_notes' => $meta['delivery_notes'] ?? '',
            'delivery_for' => $meta['delivery_for'] ?? 'self',
            'recipient_name' => $meta['delivery_recipient']['name'] ?? '',
            'recipient_phone' => $meta['delivery_recipient']['phone'] ?? '',
            'delivery_geo' => $meta['delivery_geo'] ?? null,
            'contact_source' => $meta['contact_source'] ?? null,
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
            'order', 'payment', 'summary', 'items', 'clientSecret', 'stripePublishableKey', 'checkoutContact'
        ));
    }


    public function saveContact(string $orderNumber, Request $request): JsonResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        if ($order->payment_status?->value === 'reserved') {
            return response()->json(['error' => 'Contact details cannot be changed after payment authorization.'], 422);
        }

        $payload = $request->all();
        $payload['delivery_geo'] = $this->normalizeDeliveryGeo($payload['delivery_geo'] ?? null);

        $validator = Validator::make($payload, [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
            'delivery_for' => ['nullable', 'string', 'in:self,other'],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:50'],
            'delivery_geo.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_geo.lng' => ['nullable', 'numeric', 'between:-180,180'],
            'delivery_geo.accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if (blank($data['customer_email'] ?? null) && blank($data['customer_phone'] ?? null)) {
            return response()->json([
                'message' => 'Email or phone is required before payment.',
                'errors' => ['customer_contact' => ['Email or phone is required before payment.']],
            ], 422);
        }

        $deliveryFor = ($data['delivery_for'] ?? 'self') === 'other' ? 'other' : 'self';
        if ($deliveryFor === 'other') {
            $errors = [];
            if (blank($data['recipient_name'] ?? null)) {
                $errors['recipient_name'] = ['Recipient name is required when delivering to another person.'];
            }
            if (blank($data['recipient_phone'] ?? null)) {
                $errors['recipient_phone'] = ['Recipient phone is required when delivering to another person.'];
            }
            if ($errors) {
                return response()->json(['message' => 'Recipient details are required.', 'errors' => $errors], 422);
            }
        }

        $user = $request->user();
        $profileName = trim((string) ($user?->name ?? ''));
        $profileEmail = trim((string) ($user?->email ?? ''));
        $manualName = trim((string) ($data['customer_name'] ?? ''));
        $manualEmail = trim((string) ($data['customer_email'] ?? ''));
        $manualPhone = trim((string) ($data['customer_phone'] ?? ''));
        $contactSource = $user
            ? (($manualName !== $profileName || ($manualEmail !== '' && $manualEmail !== $profileEmail) || $manualPhone !== '') ? 'manual' : 'profile')
            : 'guest';

        $meta = $order->metadata ?? [];
        $meta['delivery_address'] = $data['delivery_address'];
        $meta['delivery_notes'] = $data['delivery_notes'] ?? null;
        $meta['delivery_for'] = $deliveryFor;
        $meta['delivery_recipient'] = $deliveryFor === 'other' ? [
            'name' => $data['recipient_name'] ?? null,
            'phone' => $data['recipient_phone'] ?? null,
        ] : null;
        $meta['contact_source'] = $contactSource;
        if (isset($data['delivery_geo'])) {
            $meta['delivery_geo'] = [
                'lat' => $data['delivery_geo']['lat'] ?? null,
                'lng' => $data['delivery_geo']['lng'] ?? null,
                'accuracy' => $data['delivery_geo']['accuracy'] ?? null,
                'captured_at' => now()->toIso8601String(),
                'source' => 'browser_geolocation_click',
            ];
        }

        $order->update([
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'metadata' => $meta,
        ]);

        return response()->json([
            'success' => true,
            'contact_saved' => true,
            'payment_allowed' => true,
            'contact_source' => $contactSource,
            'delivery_for' => $deliveryFor,
            'has_geo' => isset($meta['delivery_geo']),
        ]);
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
            $secret = app(\App\Services\Providers\ProviderCredentialResolver::class)->resolveSecret('stripe', 'services.stripe.secret', 'stripe_secret') ?? config('services.stripe.secret') ?: env('STRIPE_SECRET');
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

    private function normalizeDeliveryGeo(mixed $geo): ?array
    {
        if (! is_array($geo)) {
            return null;
        }

        $lat = filter_var($geo['lat'] ?? null, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
        $lng = filter_var($geo['lng'] ?? null, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
        if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        $accuracy = filter_var($geo['accuracy'] ?? null, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
        if ($accuracy === null || $accuracy < 0 || $accuracy > 100000) {
            $accuracy = null;
        }

        return ['lat' => $lat, 'lng' => $lng, 'accuracy' => $accuracy];
    }

}

<?php

namespace App\Http\Controllers\Public;

use App\Models\Order;
use App\Models\PaymentRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;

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

        $stripeStatus = $request->input('payment_intent_status');
        $statusMap = [
            'requires_payment_method' => 'requires_payment_method',
            'requires_confirmation'   => 'requires_confirmation',
            'requires_action'         => 'requires_action',
            'processing'              => 'processing',
            'requires_capture'        => 'authorized',
            'succeeded'               => 'authorized',
            'canceled'                => 'failed',
        ];
        $newStatus = $statusMap[$stripeStatus] ?? 'unknown';

        $payment->update([
            'status'        => $newStatus,
            'authorized_at' => $newStatus === 'authorized' ? now() : $payment->authorized_at,
            'metadata'      => array_merge($payment->metadata ?? [], [
                'stripe_pi_status'  => $stripeStatus,
                'stripe_pi_id'      => $intentId,
                'status_updated_at' => now()->toIso8601String(),
            ]),
        ]);

        if ($newStatus === 'authorized') {
            $order->update(['payment_status' => 'authorized']);
        } elseif ($newStatus === 'failed') {
            $order->update(['payment_status' => 'failed']);
        }

        return response()->json([
            'success'        => true,
            'payment_status' => $newStatus,
            'captured'       => false,
            'dispatched'     => false,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Account\CustomerOwnershipService;
use App\Services\Finance\ManualQuotePaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AccountManualQuotePaymentController extends Controller
{
    public function show(Request $request, Order $order, CustomerOwnershipService $ownership, ManualQuotePaymentService $payments)
    {
        abort_unless($ownership->canViewOrder($request->user(), $order), 403);
        $isUatOrder = str_contains(strtolower((string) $order->source), 'uat')
            || str_contains(strtolower((string) $order->source), 'rehearsal')
            || str_contains(strtolower((string) data_get($order->metadata, 'uat_label')), 'test');
        $isTestMode = $payments->stripeIsTestMode();

        return view('account.orders.payment', [
            'order' => $order->load(['scenario', 'priceQuotes', 'paymentRecords']),
            'quote' => $order->priceQuotes()->latest('id')->first(),
            'blockers' => $payments->getReservationBlockers($order, $request->user()),
            'payment' => $payments->activeManualQuotePayment($order),
            'latestPayment' => $order->paymentRecords()->where('provider', 'stripe')->latest('id')->first(),
            'stripeIsTestMode' => $isTestMode,
            'isUatOrder' => $isUatOrder,
            'stripePublishableKey' => app(\App\Services\Providers\ProviderCredentialResolver::class)->resolvePublic('stripe', 'services.stripe.key', 'stripe_secret') ?? config('services.stripe.key'),
        ]);
    }

    public function reserve(Request $request, Order $order, CustomerOwnershipService $ownership, ManualQuotePaymentService $payments)
    {
        abort_unless($ownership->canViewOrder($request->user(), $order), 403);
        try { $payment = $payments->createOrReuseReservationIntent($order, $request->user()); }
        catch (ValidationException $exception) { return back()->withErrors($exception->errors())->withInput(); }
        return redirect()->route('account.orders.manual-quote.payment.show', $order)
            ->with('status', $payment->status === 'intent_created' ? 'Card reservation is ready for confirmation. No money has been captured.' : 'Existing card reservation status loaded.');
    }

    public function verify(Request $request, Order $order, CustomerOwnershipService $ownership, ManualQuotePaymentService $payments)
    {
        abort_unless($ownership->canViewOrder($request->user(), $order), 403);
        $request->validate(['payment_intent' => ['required', 'string', 'max:255']]);
        try { $result = $payments->verifyReservation($order, $request->user(), $request->string('payment_intent')->toString()); }
        catch (ValidationException $exception) { return response()->json(['ok' => false, 'message' => collect($exception->errors())->flatten()->first()], 422); }
        return response()->json($result);
    }
}

<?php

namespace App\Services\Finance;

use App\Models\Order;
use App\Models\User;
use App\Settings\OperationsSettings;

class PaymentReadinessService
{
    public function getOrderPaymentReadiness(Order $order): array
    {
        $blockers = $this->getPaymentBlockers($order);

        return [
            'ready' => $blockers === [],
            'blockers' => $blockers,
            'warnings' => $order->supportTickets()->where('category', 'payment_issue')->whereNotIn('status', ['resolved', 'closed'])->exists()
                ? ['An open payment support issue requires review.']
                : [],
            'next_safe_action' => $order->latestPriceQuote() ? 'Review quote and provider blockers.' : 'Create or calculate a real price quote.',
            'disabled_reason' => $blockers[0]['reason'] ?? null,
        ];
    }


    public function getOrderPaymentReadModel(Order $order): array
    {
        $payment = $order->paymentRecords()->latest()->first();
        $metadata = $payment?->metadata ?? [];
        $latestAssignment = $order->dispatchAssignments()->latest()->first();
        $latestProof = method_exists($order, 'completionProofs') ? $order->completionProofs()->latest()->first() : null;
        $proofCount = method_exists($order, 'completionProofs') ? $order->completionProofs()->count() : 0;
        $invoiceCount = method_exists($order, 'billingDocuments') ? $order->billingDocuments()->count() : 0;
        $settlementCount = method_exists($order, 'workerSettlementEntries') ? $order->workerSettlementEntries()->count() : 0;

        $amountReserved = $payment?->amount !== null ? (float) $payment->amount : null;
        $amountReceivedOre = $metadata['amount_received'] ?? null;
        $amountCapturableOre = $metadata['amount_capturable'] ?? null;
        $amountCaptured = is_numeric($amountReceivedOre) ? ((float) $amountReceivedOre / 100) : 0.0;
        $amountCapturable = is_numeric($amountCapturableOre) ? ((float) $amountCapturableOre / 100) : null;
        $captureMethod = $metadata['capture_method'] ?? $metadata['stripe_capture_method'] ?? null;
        $rawStripeStatus = $metadata['stripe_final_status'] ?? $metadata['stripe_pi_status'] ?? $metadata['stripe_status'] ?? $metadata['payment_intent_status'] ?? null;
        $paymentStatus = $payment?->status instanceof \BackedEnum ? $payment->status->value : $payment?->status;
        $orderPaymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : $order->payment_status;
        $orderStatus = $order->status instanceof \BackedEnum ? $order->status->value : $order->status;
        $failedOrClosed = in_array($orderPaymentStatus, ['failed', 'cancelled', 'canceled', 'refunded'], true)
            || in_array($paymentStatus, ['failed', 'cancelled', 'canceled', 'refunded'], true);
        $hasStaleUatProviderMetadata = $failedOrClosed && filled($rawStripeStatus) && filled($payment?->provider_reference);
        $stripeStatus = $hasStaleUatProviderMetadata
            ? 'Historical provider metadata: '.$rawStripeStatus.' — app payment truth is '.($paymentStatus ?? $orderPaymentStatus)
            : $rawStripeStatus;
        $isReserved = ! $failedOrClosed && $orderPaymentStatus === 'reserved' && $paymentStatus === 'reserved' && filled($payment?->provider_reference);
        $isPendingIntent = ! $failedOrClosed && (in_array($orderPaymentStatus, ['pending'], true)
            || in_array($paymentStatus, ['intent_created', 'pending'], true));
        if ($failedOrClosed) {
            $amountCapturable = null;
        }

        $captureBlockers = [];
        if ($failedOrClosed) {
            $captureBlockers[] = 'Payment failed/cancelled in BiKuBe; historical Stripe metadata is not capture readiness.';
        } elseif (! $isReserved) {
            $captureBlockers[] = 'Payment is not in reserved state with a provider reference.';
        }
        if (! in_array($orderStatus, ['completed'], true)) {
            $captureBlockers[] = 'Order is not completed.';
        }
        if ($proofCount < 1) {
            $captureBlockers[] = 'Completion proof is missing.';
        } elseif (($latestProof?->status ?? null) !== 'accepted') {
            $captureBlockers[] = 'Customer has not accepted completion proof.';
        }
        if ($latestProof && $latestProof->reviewed_by_customer_id && $latestProof->worker_id === $latestProof->reviewed_by_customer_id) {
            $captureBlockers[] = 'Completion proof was self-confirmed by the worker/proof submitter.';
        }
        if ($latestProof && $latestProof->reviewed_by_customer_id && $order->dispatchAssignments()->where('assigned_user_id', $latestProof->reviewed_by_customer_id)->exists()) {
            $captureBlockers[] = 'Completion proof reviewer is or was assigned as worker for this order.';
        }
        if ($order->supportTickets()->where('category', 'order_completion_dispute')->whereNotIn('status', ['resolved', 'closed'])->exists()) {
            $captureBlockers[] = 'Open completion dispute blocks capture.';
        }
        if ($amountCaptured > 0) {
            $captureBlockers[] = 'Payment already has captured amount recorded.';
        }
        $captureBlockers[] = 'Manual finance capture approval is required in a separate F2 capture task.';

        $payoutBlockers = [];
        if ($amountCaptured <= 0) {
            $payoutBlockers[] = 'Payment has not been captured.';
        }
        if ($proofCount < 1) {
            $payoutBlockers[] = 'Completion proof is missing.';
        }
        if ($invoiceCount < 1) {
            $payoutBlockers[] = 'Invoice/settlement accounting document is missing.';
        }
        if ($settlementCount < 1) {
            $payoutBlockers[] = 'Worker settlement ledger is not created.';
        }

        return [
            'order_number' => $order->order_number,
            'order_status' => $orderStatus,
            'order_payment_status' => $orderPaymentStatus,
            'payment_record_status' => $paymentStatus,
            'provider' => $payment?->provider,
            'provider_reference_present' => filled($payment?->provider_reference),
            'provider_reference_label' => filled($payment?->provider_reference) ? str($payment->provider_reference)->limit(18, '…')->toString() : 'missing',
            'stripe_status' => $stripeStatus,
            'raw_stripe_status' => $rawStripeStatus,
            'provider_metadata_is_stale' => $hasStaleUatProviderMetadata,
            'capture_method' => $hasStaleUatProviderMetadata ? 'Historical only — not actionable' : $captureMethod,
            'amount_reserved' => $amountReserved,
            'amount_capturable' => $amountCapturable,
            'amount_captured' => $amountCaptured,
            'currency' => strtoupper((string) ($payment?->currency ?? 'NOK')),
            'authorized_at' => $payment?->authorized_at,
            'stripe_verified_at' => $metadata['stripe_verified_at'] ?? null,
            'dispatch_assignment_status' => $latestAssignment?->status ?? 'none',
            'proof_count' => $proofCount,
            'invoice_count' => $invoiceCount,
            'settlement_count' => $settlementCount,
            'is_reserved_manual_capture' => $isReserved && $stripeStatus === 'requires_capture' && $captureMethod === 'manual',
            'safe_payment_copy' => $failedOrClosed
                ? 'Payment failed/cancelled — historical UAT provider data is not actionable'
                : ($isReserved
                    ? ($orderStatus === 'completed' && ($latestProof?->status ?? null) === 'accepted'
                        ? 'Payment reserved — manual capture approval required'
                        : 'Payment reserved — capture blocked until delivery/proof/completion')
                    : ($isPendingIntent
                        ? 'Payment not ready — customer has not authorized payment yet'
                        : 'Payment is not ready for capture.')),
            'payment_truth_tone' => $failedOrClosed ? 'review' : ($isReserved ? 'reserved' : ($isPendingIntent ? 'pending' : 'review')),
            'queue_payment_label' => $failedOrClosed ? 'Failed/cancelled UAT — not actionable' : ($isReserved ? 'Reserved' : ($isPendingIntent ? 'Pending authorization' : str((string) ($paymentStatus ?? $orderPaymentStatus ?? 'unknown'))->replace('_', ' ')->title()->toString())),
            'legacy_provider_note' => $this->getProviderStatus()['connected']
                ? null
                : 'Legacy provider readiness service is disabled, but this order has an existing '.($payment?->provider ?? 'unknown').' PaymentRecord. Finance actions remain blocked.',
            'capture_allowed' => false,
            'capture_blockers' => $captureBlockers,
            'payout_allowed' => false,
            'payout_blockers' => $payoutBlockers,
        ];
    }

    public function getFinanceMetrics(): array
    {
        $orders = Order::query();

        return [
            'quoted' => Order::whereHas('priceQuotes')->count(),
            'missing_quote' => Order::whereDoesntHave('priceQuotes')->count(),
            'provider_enabled' => $this->getProviderStatus()['enabled'],
            'ready' => Order::with(['priceQuotes', 'customer', 'supportTickets'])->get()->filter(fn (Order $order) => $this->getOrderPaymentReadiness($order)['ready'])->count(),
            'blocked' => Order::with(['priceQuotes', 'customer', 'supportTickets'])->get()->filter(fn (Order $order) => ! $this->getOrderPaymentReadiness($order)['ready'])->count(),
            'payment_issues' => Order::whereHas('supportTickets', fn ($query) => $query->where('category', 'payment_issue')->whereNotIn('status', ['resolved', 'closed']))->count(),
            'with_owner' => $orders->clone()->whereNotNull('customer_id')->count(),
            'completed_today' => $orders->clone()->whereDate('completed_at', today())->count(),
        ];
    }

    public function getPaymentBlockers(Order $order): array
    {
        $blockers = [];
        $quote = $order->latestPriceQuote();

        $hasReservedStripePayment = $this->hasReservedStripePaymentRecord($order);

        if (! $quote) {
            $blockers[] = $hasReservedStripePayment
                ? $this->blocker('legacy_missing_quote', 'Legacy quote missing', 'No legacy price quote exists; reserved amount is taken from the Stripe PaymentRecord/cart total.')
                : $this->blocker('missing_quote', 'Quote missing', 'No real price quote exists for this order.');
        } elseif ((float) $quote->total <= 0) {
            $blockers[] = $this->blocker('invalid_quote_total', 'Quote total unavailable', 'The latest quote has no positive total.');
        }

        if (! $order->customer_id) {
            $blockers[] = $this->blocker('missing_customer', 'Customer ownership not linked', 'A verified customer account is required before customer payment visibility.');
        }

        if (! $this->getProviderStatus()['connected']) {
            $blockers[] = $hasReservedStripePayment
                ? $this->blocker('legacy_provider_config_incomplete', 'Legacy provider readiness config incomplete', 'This does not override the existing Stripe PaymentRecord for this order. Finance actions remain blocked until delivery/proof/completion.')
                : $this->blocker('provider_disabled', 'Payment provider not connected', 'Payment provider not connected yet.');
        }

        if ($order->supportTickets()->where('category', 'payment_issue')->whereNotIn('status', ['resolved', 'closed'])->exists()) {
            $blockers[] = $this->blocker('payment_support_issue', 'Open payment support issue', 'Resolve or review the open payment support ticket first.');
        }

        return $blockers;
    }

    public function canCreatePaymentIntent(Order $order, User $actor): array
    {
        return $this->decision($order, $actor, 'admin.finance.payment_actions');
    }

    public function canCapturePayment(Order $order, User $actor): array
    {
        return $this->decision($order, $actor, 'admin.finance.payment_actions');
    }

    public function canRefundPayment(Order $order, User $actor): array
    {
        return $this->decision($order, $actor, 'admin.finance.refunds');
    }

    public function getProviderStatus(): array
    {
        $settings = rescue(fn () => app(OperationsSettings::class), null, report: false);
        $enabled = (bool) ($settings?->payment_provider_enabled ?? false);

        return [
            'enabled' => $enabled,
            'connected' => false,
            'state' => $enabled ? 'Configuration incomplete' : 'Disabled',
            'reason' => 'No payment provider adapter or credential contract is configured.',
        ];
    }


    private function hasReservedStripePaymentRecord(Order $order): bool
    {
        $payment = $order->paymentRecords()->latest()->first();
        $status = $payment?->status instanceof \BackedEnum ? $payment->status->value : $payment?->status;
        $orderPaymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : $order->payment_status;

        return $payment?->provider === 'stripe'
            && filled($payment?->provider_reference)
            && $status === 'reserved'
            && $orderPaymentStatus === 'reserved';
    }

    private function decision(Order $order, User $actor, string $permission): array
    {
        if (! $actor->can($permission)) {
            return ['allowed' => false, 'reason' => 'You do not have permission for this payment action.'];
        }

        $readiness = $this->getOrderPaymentReadiness($order);

        return ['allowed' => $readiness['ready'], 'reason' => $readiness['disabled_reason']];
    }

    private function blocker(string $code, string $label, string $reason): array
    {
        return compact('code', 'label', 'reason');
    }
}

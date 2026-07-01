<?php

namespace App\Services\Finance;

use App\Models\BillingDocument;
use App\Models\Order;
use App\Models\PaymentRecord;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class BillingDocumentService
{
    public function __construct(private PaymentNumberGenerator $numbers) {}

    public function createDraftInvoiceForOrder(Order $order, User $actor): BillingDocument
    {
        $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;
        $orderStatus = $order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status;

        if ($orderStatus === 'cancelled') {
            throw ValidationException::withMessages(['invoice' => 'Invoice draft blocked: order is cancelled.']);
        }
        if ($orderStatus !== 'completed') {
            throw ValidationException::withMessages(['invoice' => 'Invoice draft blocked: order is not completed yet. Invoice may only be created after service delivery.']);
        }
        if (! in_array($paymentStatus, ['reserved', 'paid'], true)) {
            throw ValidationException::withMessages(['invoice' => 'Invoice draft blocked: payment is not reserved or paid.']);
        }

        $quote = $order->latestPriceQuote();
        if (! $quote || (float) $quote->total <= 0) {
            throw ValidationException::withMessages(['invoice' => 'Invoice draft blocked: no positive quote total.']);
        }
        if (! in_array($quote->status, ['estimated', 'quote_accepted'], true)) {
            throw ValidationException::withMessages(['invoice' => 'Invoice draft blocked: quote is not accepted or estimated.']);
        }

        $latestProof = $order->completionProofs()->latest()->first();
        if ($latestProof && $latestProof->status !== 'accepted') {
            throw ValidationException::withMessages(['invoice' => 'Invoice draft blocked: completion proof is not accepted by the customer.']);
        }
        if (BillingDocument::where('order_price_quote_id', $quote->id)->where('document_type', 'invoice')->whereNotIn('status', ['void', 'cancelled'])->exists()) {
            throw ValidationException::withMessages(['invoice' => 'An active invoice already exists for the latest quote.']);
        }

        $document = BillingDocument::create([
            'document_number' => $this->numbers->document('invoice'), 'document_type' => 'invoice', 'status' => 'draft',
            'order_id' => $order->id, 'customer_id' => $order->customer_id, 'order_price_quote_id' => $quote->id,
            'currency' => $quote->currency, 'subtotal_amount' => $quote->subtotal, 'tax_amount' => $quote->tax_total,
            'total_amount' => $quote->total, 'created_by_id' => $actor->id, 'updated_by_id' => $actor->id,
        ]);
        $this->event($document, $actor, 'created', null, 'draft', 'Draft invoice created after order completion and payment reservation.');

        return $document;
    }

    public function issueInvoice(BillingDocument $document, User $actor): BillingDocument
    {
        if ($document->status !== 'draft') {
            throw ValidationException::withMessages(['invoice' => 'Only a draft invoice can be issued.']);
        }
        if (! $document->customer_id || (float) $document->total_amount <= 0) {
            throw ValidationException::withMessages(['invoice' => 'Customer owner and positive total are required.']);
        }

        $order = $document->order;
        if ($order) {
            $orderStatus = $order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status;
            $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;

            if ($orderStatus !== 'completed') {
                throw ValidationException::withMessages(['invoice' => 'Invoice issuing blocked: order is not completed yet. Delivery must occur before invoice issuance.']);
            }
            if (! in_array($paymentStatus, ['reserved', 'paid'], true)) {
                throw ValidationException::withMessages(['invoice' => 'Invoice issuing blocked: payment is not reserved or paid.']);
            }

            $latestProof = $order->completionProofs()->latest()->first();
            if ($latestProof && $latestProof->status !== 'accepted') {
                throw ValidationException::withMessages(['invoice' => 'Invoice issuing blocked: completion proof is not accepted by the customer.']);
            }
        }

        // If payment_status = reserved (not captured), invoice issuance after delivery
        // is allowed by BiKuBe business policy. Capture remains a separate owner-approved step.
        $document->update(['status' => 'issued', 'issued_at' => now(), 'updated_by_id' => $actor->id]);
        $this->event($document, $actor, 'issued', 'draft', 'issued');
        return $document;
    }

    public function voidInvoice(BillingDocument $document, User $actor, string $reason): BillingDocument
    {
        if (blank($reason)) throw ValidationException::withMessages(['reason' => 'Reason required.']);
        $from = $document->status;
        $document->update(['status' => 'void', 'voided_at' => now(), 'updated_by_id' => $actor->id]);
        $this->event($document, $actor, 'voided', $from, 'void', $reason);
        return $document;
    }

    /**
     * Chain 6 — Owner-approved capture readiness only.
     * Returns list of blockers. Empty list = eligible for capture.
     * Capture itself requires separate explicit owner approval.
     * This method never captures, refunds, or issues any payment/invoice.
     */
    public function getCaptureReadiness(Order $order): array
    {
        $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;
        $orderStatus   = $order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status;
        $blockers = [];

        $payment = $order->paymentRecords()->where('provider', 'stripe')->where('status', 'reserved')->whereNotNull('provider_reference')->latest('id')->first();
        if (! $payment) {
            $blockers[] = 'CAPTURE BLOCKED: No reserved Stripe payment record found.';
        } else {
            if (! str_starts_with((string) $payment->provider_reference, 'pi_')) {
                $blockers[] = 'CAPTURE BLOCKED: Payment record has no valid Stripe PaymentIntent reference.';
            }
            if ($paymentStatus !== 'reserved') {
                $blockers[] = 'CAPTURE BLOCKED: Order payment status is not reserved.';
            }
        }

        $proof = $order->completionProofs()->latest()->first();
        if (! $proof) {
            $blockers[] = 'CAPTURE BLOCKED: No completion proof submitted.';
        } elseif ($proof->status !== 'accepted') {
            $blockers[] = 'CAPTURE BLOCKED: Completion proof is not accepted by customer (status: '.$proof->status.').';
        }

        if ($order->completionProofs()->where('status', 'disputed')->exists()) {
            $blockers[] = 'CAPTURE BLOCKED: An open completion dispute exists.';
        }
        if ($order->supportTickets()->where('category', 'order_completion_dispute')->whereNotIn('status', ['resolved', 'closed'])->exists()) {
            $blockers[] = 'CAPTURE BLOCKED: An unresolved completion dispute support ticket exists.';
        }

        if ($orderStatus === 'cancelled') {
            $blockers[] = 'CAPTURE BLOCKED: Order is cancelled.';
        }

        $blockers[] = 'CAPTURE REQUIRES EXPLICIT OWNER APPROVAL — do not capture without a separate owner decision prompt.';

        return $blockers;
    }

    public function createReceiptForPayment(PaymentRecord $payment, User $actor): BillingDocument
    {
        if ($payment->status !== 'captured') throw ValidationException::withMessages(['payment' => 'Receipt requires a real captured payment.']);
        throw ValidationException::withMessages(['payment' => 'Receipt generation is unavailable until a real provider is connected.']);
    }

    public function addBillingNote(BillingDocument $document, User $actor, string $note): void
    {
        $this->event($document, $actor, 'note_added', null, null, $note);
    }

    private function event(BillingDocument $document, User $actor, string $type, ?string $from, ?string $to, ?string $description = null): void
    {
        $document->events()->create(['actor_id' => $actor->id, 'event_type' => $type, 'from_value' => $from, 'to_value' => $to, 'description' => $description, 'created_at' => now()]);
    }
}

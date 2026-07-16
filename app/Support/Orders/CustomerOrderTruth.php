<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Models\BillingDocument;
use App\Models\Order;
use App\Models\SupportTicket;

/** Customer-safe, read-only projection. Business state is delegated to OrderTruth. */
final class CustomerOrderTruth
{
    private readonly OrderTruth $truth;

    private function __construct(private readonly Order $order, private readonly int $customerId)
    {
        $this->truth = OrderTruth::for($order);
    }

    public static function for(Order $order, int $customerId): self
    {
        return new self($order, $customerId);
    }

    public function toArray(): array
    {
        $quote = $this->truth->latestQuote();
        $proof = $this->order->completionProofs->first(
            fn ($item) => in_array($item->status, ['submitted', 'accepted', 'disputed'], true)
        );
        $status = $this->truth->operationalStatus()->value;

        return [
            'id' => $this->order->id,
            'version' => sprintf('%d:%s', $this->order->id, optional($this->order->updated_at)->format('U.u') ?? '0'),
            'number' => $this->order->order_number,
            'scenario' => $this->order->scenario?->title ?? $this->order->service_scenario_key ?? 'Order',
            'scenarioKey' => $this->order->service_scenario_key ?? $this->order->scenario?->slug,
            'status' => $status,
            'paymentStatus' => $this->truth->paymentStatusValue(),
            'total' => (string) ($this->order->final_total ?? $this->order->estimated_total ?? ''),
            'currency' => $this->order->currency,
            'createdAt' => optional($this->order->created_at)->toIso8601String(),
            'scheduledAt' => optional($this->order->scheduled_at)->toIso8601String(),
            'submittedAt' => optional($this->order->submitted_at ?? $this->order->created_at)->toIso8601String(),
            'completedAt' => optional($this->order->completed_at)->toIso8601String(),
            'cancelledAt' => optional($this->order->cancelled_at)->toIso8601String(),
            'notes' => $this->order->customer_notes,
            'hasProofToReview' => $proof?->status === 'submitted',
            'timeline' => $this->timeline($status),
            'items' => $this->order->items->map(fn ($item) => [
                'title' => $item->title ?? $item->name ?? 'Order item',
                'quantity' => $item->quantity,
            ])->values(),
            'financials' => [
                'paymentStatus' => $this->truth->paymentStatusValue(),
                'amount' => (string) ($this->order->final_total ?? $this->order->estimated_total ?? ''),
                'currency' => $this->order->currency,
                'quote' => $quote ? [
                    'status' => $quote->status,
                    'total' => (string) $quote->total_amount,
                    'currency' => $quote->currency ?? $this->order->currency,
                ] : null,
            ],
            'quote' => $quote ? ['status' => $quote->status, 'total' => (string) $quote->total_amount, 'currency' => $quote->currency ?? $this->order->currency] : null,
            'proof' => $proof ? [
                'id' => $proof->id,
                'status' => $proof->status,
                'submittedAt' => optional($proof->created_at)->toIso8601String(),
                'canAccept' => $status === 'completed' && $proof->status === 'submitted',
                'canDispute' => $status === 'completed' && $proof->status === 'submitted',
            ] : null,
            'documents' => $this->order->billingDocuments
                ->whereIn('status', ['issued', 'paid', 'refunded'])
                ->map(fn (BillingDocument $document) => [
                    'id' => $document->id,
                    'number' => $document->document_number,
                    'status' => $document->status,
                    'total' => (string) $document->total_amount,
                    'currency' => $document->currency,
                    'issuedAt' => optional($document->issued_at)->toIso8601String(),
                ])->values(),
            'supportTickets' => $this->order->supportTickets
                ->where('customer_id', $this->customerId)
                ->where('visibility', 'customer_visible')
                ->map(fn (SupportTicket $ticket) => [
                    'id' => $ticket->id,
                    'number' => $ticket->ticket_number,
                    'subject' => $ticket->subject,
                    'status' => $ticket->status,
                    'updatedAt' => optional($ticket->last_message_at ?? $ticket->updated_at)->toIso8601String(),
                ])->values(),
            'tracking' => ['available' => false, 'endpoint' => route('account.api.orders.tracking', $this->order)],
            'actions' => [
                'manualQuoteAccept' => $quote?->status === 'pending_customer',
                'manualQuoteDecline' => $quote?->status === 'pending_customer',
                'paymentReservation' => false,
            ],
        ];
    }

    private function timeline(string $status): array
    {
        $steps = ['submitted', 'accepted', 'in_progress', 'completed'];
        $position = array_search($status, $steps, true);

        return collect($steps)->map(fn (string $step, int $index) => [
            'key' => $step,
            'state' => $status === 'cancelled' ? ($step === 'submitted' ? 'complete' : 'stopped')
                : ($position !== false && $index < $position ? 'complete' : ($step === $status ? 'current' : 'pending')),
        ])->values()->all();
    }
}

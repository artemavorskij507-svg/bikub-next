<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\{Order, OrderCompletionProof, User};
use App\Services\Rewards\RewardTriggerService;
use App\Services\Support\SupportTicketService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderCompletionService
{
    // The final, customer-facing completion proof has always been proof_type
    // 'text'. Every lookup that decides invoice/capture/payout readiness must
    // stay scoped to this type, so the newer supplementary photo-evidence
    // proofs (photo_pickup, photo_delivery, ...) can never be mistaken for the
    // final proof just because they were submitted later.
    public const FINAL_PROOF_TYPE = 'text';

    public function canSubmitProof(Order $order, User $worker, string $proofType = self::FINAL_PROOF_TYPE): array
    {
        $assigned = $order->dispatchAssignments()->where('assigned_user_id', $worker->id)->whereIn('status', ['assigned', 'accepted'])->exists();
        $duplicate = $order->completionProofs()->where('proof_type', $proofType)->whereIn('status', ['submitted', 'accepted', 'admin_approved'])->exists();
        $arrivedDropoff = $order->events()->where('event_type', 'worker.arrived_dropoff')->exists();
        $shoppingCompleted = $order->events()->where('event_type', 'worker.shopping_completed')->exists();
        $isGrocery = str_starts_with((string) $order->service_scenario_key, 'delivery.groceries');
        $proofPrerequisiteMet = $isGrocery ? $shoppingCompleted : $arrivedDropoff;
        $submitted = $order->completionProofs()->where('proof_type', $proofType)->whereIn('status', ['submitted', 'accepted', 'disputed', 'admin_approved'])->exists();
        $allowed = $assigned && $order->status->value === 'in_progress' && $proofPrerequisiteMet && ! $duplicate;

        return [
            'allowed' => $allowed,
            'submitted' => $submitted,
            'reason' => ! $assigned
                ? 'Worker is not assigned to this order.'
                : ($order->status->value !== 'in_progress'
                    ? 'Order is not in progress.'
                    : (! $proofPrerequisiteMet
                        ? ($isGrocery ? 'Complete the grocery shopping checklist before submitting proof.' : 'Arrive at drop-off before submitting completion proof.')
                        : ($duplicate ? 'An active completion proof of this type already exists.' : null))),
        ];
    }

    /**
     * Required supplementary photo-evidence types for this order's service
     * scenario. Never includes the final 'text' proof - that is always
     * required separately and is not part of this config.
     *
     * @return string[]
     */
    public function requiredProofTypes(Order $order): array
    {
        $key = (string) $order->service_scenario_key;
        foreach (config('order_completion_proofs.required_types', []) as $prefix => $types) {
            if (str_starts_with($key, (string) $prefix)) {
                return $types;
            }
        }

        return config('order_completion_proofs.default_required_types', []);
    }

    /**
     * Required photo-evidence types that do not yet have a submitted,
     * admin-approved, or accepted proof row.
     *
     * @return string[]
     */
    public function outstandingRequiredProofTypes(Order $order): array
    {
        $satisfied = $order->completionProofs()
            ->whereIn('proof_type', config('order_completion_proofs.photo_types', []))
            ->whereIn('status', ['submitted', 'admin_approved'])
            ->pluck('proof_type')
            ->all();

        return array_values(array_diff($this->requiredProofTypes($order), $satisfied));
    }

    /**
     * @param  array{worker_note?: string, proof_type?: string, file?: UploadedFile, idempotency_key?: string}  $data
     */
    public function submitProof(Order $order, User $worker, array $data): OrderCompletionProof
    {
        $proofType = $data['proof_type'] ?? self::FINAL_PROOF_TYPE;
        $photoTypes = config('order_completion_proofs.photo_types', []);
        if ($proofType !== self::FINAL_PROOF_TYPE && ! in_array($proofType, $photoTypes, true)) {
            throw ValidationException::withMessages(['proof_type' => 'Unsupported proof type.']);
        }

        if ($idempotencyKey = $data['idempotency_key'] ?? null) {
            $existing = OrderCompletionProof::where('order_id', $order->id)->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        $check = $this->canSubmitProof($order, $worker, $proofType);
        throw_unless($check['allowed'], ValidationException::withMessages(['proof' => $check['reason']]));

        /** @var UploadedFile|null $file */
        $file = $data['file'] ?? null;

        $proof = DB::transaction(function () use ($order, $worker, $data, $proofType, $idempotencyKey, $file): OrderCompletionProof {
            $proof = $order->completionProofs()->create([
                'dispatch_assignment_id' => $order->activeDispatchAssignment()?->id,
                'worker_id' => $worker->id,
                'status' => 'submitted',
                'proof_type' => $proofType,
                'worker_note' => $data['worker_note'] ?? null,
                'submitted_at' => now(),
                'idempotency_key' => $idempotencyKey,
                'file_checksum' => $file ? hash_file('sha256', $file->getRealPath()) : null,
            ]);

            if ($file) {
                $proof->addMedia($file)->toMediaCollection('completion_proof_evidence');
            }

            $this->event($proof, $worker, 'submitted', 'Worker submitted '.$proofType.' completion proof.');

            return $proof;
        });

        return $proof;
    }

    public function approveEvidence(OrderCompletionProof $proof, User $admin, ?string $note = null): OrderCompletionProof
    {
        $this->assertSupplementaryEvidence($proof);
        throw_unless(in_array($proof->status, ['submitted', 'revision_requested'], true), ValidationException::withMessages(['proof' => 'Only submitted or revision-requested evidence can be approved.']));

        $proof->update([
            'status' => 'admin_approved',
            'admin_note' => $note,
            'admin_reviewed_at' => now(),
            'reviewed_by_admin_id' => $admin->id,
        ]);
        $this->event($proof, $admin, 'admin_approved', 'Admin approved '.$proof->proof_type.' evidence.');

        return $proof->refresh();
    }

    public function rejectEvidence(OrderCompletionProof $proof, User $admin, string $reason): OrderCompletionProof
    {
        $this->assertSupplementaryEvidence($proof);
        throw_if(blank($reason), ValidationException::withMessages(['reason' => 'A rejection reason is required.']));
        throw_unless(in_array($proof->status, ['submitted', 'revision_requested'], true), ValidationException::withMessages(['proof' => 'Only submitted or revision-requested evidence can be rejected.']));

        $proof->update([
            'status' => 'admin_rejected',
            'admin_note' => $reason,
            'admin_reviewed_at' => now(),
            'reviewed_by_admin_id' => $admin->id,
            'rejected_at' => now(),
        ]);
        $this->event($proof, $admin, 'admin_rejected', 'Admin rejected '.$proof->proof_type.' evidence: '.$reason);

        return $proof->refresh();
    }

    public function requestEvidenceRevision(OrderCompletionProof $proof, User $admin, string $reason): OrderCompletionProof
    {
        $this->assertSupplementaryEvidence($proof);
        throw_if(blank($reason), ValidationException::withMessages(['reason' => 'A revision reason is required.']));
        throw_unless($proof->status === 'submitted', ValidationException::withMessages(['proof' => 'Only submitted evidence can have a revision requested.']));

        $proof->update([
            'status' => 'revision_requested',
            'admin_reviewed_at' => now(),
            'reviewed_by_admin_id' => $admin->id,
            'revision_requested_at' => now(),
            'revision_reason' => $reason,
        ]);
        $this->event($proof, $admin, 'revision_requested', 'Admin requested revision of '.$proof->proof_type.' evidence: '.$reason);

        return $proof->refresh();
    }

    private function assertSupplementaryEvidence(OrderCompletionProof $proof): void
    {
        throw_if($proof->proof_type === self::FINAL_PROOF_TYPE, ValidationException::withMessages([
            'proof' => 'The final completion proof is reviewed exclusively by the customer (accept/dispute), not by admin approval.',
        ]));
    }

    public function acceptByCustomer(OrderCompletionProof $proof, User $customer, ?string $note): OrderCompletionProof
    {
        return DB::transaction(function () use ($proof, $customer, $note): OrderCompletionProof {
            // Global lifecycle lock order: Order first, then CompletionProof.
            $order = Order::query()->whereKey($proof->order_id)->lockForUpdate()->firstOrFail();
            $lockedProof = OrderCompletionProof::query()
                ->whereKey($proof->getKey())
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            throw_unless($lockedProof->proof_type === self::FINAL_PROOF_TYPE, ValidationException::withMessages(['proof' => 'Only the final completion proof can be accepted by the customer.']));

            $this->assertCustomer($lockedProof, $customer);
            $this->assertIndependentCustomerReviewer($lockedProof, $customer);

            if ($order->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages(['status' => 'order_already_cancelled']);
            }
            if ($order->status !== OrderStatus::Completed) {
                throw ValidationException::withMessages(['status' => 'order_not_operationally_completed']);
            }
            if ($lockedProof->status === 'accepted') {
                return $lockedProof->refresh();
            }
            if ($lockedProof->status !== 'submitted') {
                throw ValidationException::withMessages(['proof' => 'Only submitted proof can be accepted.']);
            }

            $lockedProof->update([
                'status' => 'accepted',
                'customer_note' => $note,
                'accepted_at' => now(),
                'reviewed_by_customer_id' => $customer->id,
            ]);
            $this->event($lockedProof, $customer, 'accepted_by_customer', 'Customer accepted completion proof.');

            app(\App\Services\Rewards\RewardReferralBenefitService::class)->completeOrder($order);
            $redemption = \App\Models\RewardPointRedemption::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();
            if ($redemption && $redemption->status === 'applied') {
                app(\App\Services\Rewards\RewardPointRedemptionService::class)->spend($redemption);
            }

            DB::afterCommit(function () use ($order, $customer): void {
                try {
                    app(RewardTriggerService::class)->onOrderCompleted($order->fresh(), $customer);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Order-completed reward trigger failed after commit: '.$e->getMessage());
                }
            });

            return $lockedProof->refresh();
        });
    }

    public function disputeByCustomer(OrderCompletionProof $proof, User $customer, string $reason): OrderCompletionProof
    {
        throw_unless($proof->proof_type === self::FINAL_PROOF_TYPE, ValidationException::withMessages(['proof' => 'Only the final completion proof can be disputed by the customer.']));
        $this->assertCustomer($proof, $customer);
        $this->assertIndependentCustomerReviewer($proof, $customer);
        throw_unless($proof->status === 'submitted', ValidationException::withMessages(['proof' => 'Only submitted proof can be disputed.']));
        return DB::transaction(function () use ($proof, $customer, $reason) {
            $proof->update(['status' => 'disputed', 'customer_note' => $reason, 'disputed_at' => now(), 'reviewed_by_customer_id' => $customer->id]);
            $this->event($proof, $customer, 'disputed_by_customer', 'Customer disputed completion proof.');
            $ticket = app(SupportTicketService::class)->createTicket([
                'subject' => 'Completion dispute: '.$proof->order->order_number, 'summary' => $reason,
                'category' => 'order_completion_dispute', 'priority' => 'high', 'source' => 'account', 'visibility' => 'customer_visible',
                'order_id' => $proof->order_id, 'customer_id' => $customer->id, 'dispatch_assignment_id' => $proof->dispatch_assignment_id,
                'metadata' => ['order_completion_proof_id' => $proof->id],
            ], $customer);
            app(SupportTicketService::class)->addMessage($ticket, ['body' => $reason, 'message_type' => 'public_reply', 'visibility' => 'customer_visible', 'author_type' => 'customer'], $customer);
            $proof->update(['metadata' => [...($proof->metadata ?? []), 'support_ticket_id' => $ticket->id]]);
            return $proof->refresh();
        });
    }

    public function getCompletionState(Order $order): array
    {
        $proof = $order->completionProofs()->where('proof_type', self::FINAL_PROOF_TYPE)->with('events')->latest()->first();
        return ['proof' => $proof, 'status' => $proof?->status ?? 'not_submitted', 'payout_blockers' => $this->getPayoutBlockers($order)];
    }

    public function getPayoutBlockers(Order $order): array
    {
        $proof = $order->completionProofs()->where('proof_type', self::FINAL_PROOF_TYPE)->latest()->first();
        $blockers = [];
        if (! $proof) $blockers[] = 'Completion proof has not been submitted.';
        elseif ($proof->status === 'disputed') $blockers[] = 'Customer disputed the completion proof.';
        elseif ($proof->status !== 'accepted') $blockers[] = 'Completion proof is not accepted by customer.';
        if (! $order->billingDocuments()->where('status', 'issued')->exists()) $blockers[] = 'Issued invoice is required.';
        if (! $order->paymentRecords()->where('status', 'captured')->exists()) $blockers[] = 'Payment is not captured.';
        if (! $order->dispatchAssignments()->whereIn('status', ['assigned', 'accepted'])->exists()) $blockers[] = 'Worker assignment is required.';
        if ($order->supportTickets()->where('category', 'order_completion_dispute')->whereNotIn('status', ['resolved', 'closed'])->exists()) $blockers[] = 'An open completion dispute exists.';
        return $blockers;
    }

    private function assertCustomer(OrderCompletionProof $proof, User $customer): void
    {
        abort_unless($proof->order()->where('customer_id', $customer->id)->exists(), 404);
    }

    private function assertIndependentCustomerReviewer(OrderCompletionProof $proof, User $customer): void
    {
        if ($proof->worker_id === $customer->id) {
            throw ValidationException::withMessages(['customer' => 'Worker/proof submitter cannot accept or dispute their own completion proof as customer.']);
        }
        if ($proof->order->dispatchAssignments()->where('assigned_user_id', $customer->id)->exists()) {
            throw ValidationException::withMessages(['customer' => 'Assigned worker cannot accept or dispute this order as customer.']);
        }
    }

    private function event(OrderCompletionProof $proof, User $actor, string $type, string $description): void
    {
        $proof->events()->create(['order_id' => $proof->order_id, 'actor_id' => $actor->id, 'event_type' => $type, 'description' => $description, 'created_at' => now()]);
    }
}

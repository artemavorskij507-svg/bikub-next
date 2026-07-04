<?php

namespace App\Services\Workers;

use App\Models\User;
use App\Models\WorkerApplication;
use App\Models\WorkerDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkerDocumentReviewService
{
    public const COMPLIANCE_OPTIONS = [
        'needs_review',
        'controlled_pilot_verified',
        'verified',
        'needs_legal_review',
        'needs_insurance_review',
        'not_required',
        'rejected',
    ];

    public const RISK_OPTIONS = ['low', 'medium', 'high', 'blocked'];

    public function approve(WorkerDocument $document, User $actor, array $data): WorkerDocument
    {
        $note = trim((string) ($data['verification_note'] ?? $data['note'] ?? ''));
        if ($note === '') {
            throw ValidationException::withMessages(['verification_note' => 'Verification note is required.']);
        }

        $compliance = (string) ($data['compliance_status'] ?? 'controlled_pilot_verified');
        $risk = (string) ($data['risk_level'] ?? 'low');
        $this->assertOption($compliance, self::COMPLIANCE_OPTIONS, 'compliance_status');
        $this->assertOption($risk, self::RISK_OPTIONS, 'risk_level');

        return DB::transaction(function () use ($document, $actor, $note, $compliance, $risk, $data) {
            $from = $document->status;
            $document->update([
                'status' => 'approved',
                'manually_verified' => true,
                'reviewed_at' => now(),
                'reviewed_by_user_id' => $actor->id,
                'verification_note' => $note,
                'rejection_reason' => null,
                'compliance_status' => $compliance,
                'risk_level' => $risk,
                'expires_at' => $data['expires_at'] ?? $document->expires_at,
            ]);
            $this->record($document, $actor, 'worker_document.approved_by_admin', $from, 'approved', ['compliance_status' => $compliance, 'risk_level' => $risk], $note);
            $this->refreshApplicationGates($document->application, $actor);
            return $document->fresh();
        });
    }

    public function reject(WorkerDocument $document, User $actor, array $data): WorkerDocument
    {
        $reason = trim((string) ($data['rejection_reason'] ?? $data['reason'] ?? ''));
        if ($reason === '') {
            throw ValidationException::withMessages(['rejection_reason' => 'Rejection/replacement reason is required.']);
        }

        return DB::transaction(function () use ($document, $actor, $reason) {
            $from = $document->status;
            $document->update([
                'status' => 'rejected',
                'manually_verified' => false,
                'reviewed_at' => now(),
                'reviewed_by_user_id' => $actor->id,
                'verification_note' => $reason,
                'rejection_reason' => $reason,
                'compliance_status' => 'rejected',
                'risk_level' => 'blocked',
            ]);
            $this->record($document, $actor, 'worker_document.rejected_by_admin', $from, 'rejected', ['replacement_allowed' => true], $reason);
            $this->refreshApplicationGates($document->application, $actor);
            return $document->fresh();
        });
    }

    public function requestReplacement(WorkerDocument $document, User $actor, array $data): WorkerDocument
    {
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Replacement reason is required.']);
        }
        $data['rejection_reason'] = $reason;
        $updated = $this->reject($document, $actor, $data);
        $this->record($updated, $actor, 'worker_document.replacement_requested', $document->status, 'rejected', ['applicant_can_reupload' => true], $reason);
        return $updated;
    }

    public function markNotRequired(WorkerDocument $document, User $actor, array $data): WorkerDocument
    {
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Not-required reason is required.']);
        }

        return DB::transaction(function () use ($document, $actor, $reason) {
            $from = $document->status;
            $document->update([
                'status' => 'approved',
                'required' => false,
                'manually_verified' => false,
                'reviewed_at' => now(),
                'reviewed_by_user_id' => $actor->id,
                'verification_note' => $reason,
                'rejection_reason' => null,
                'compliance_status' => 'not_required',
                'risk_level' => 'low',
            ]);
            $this->record($document, $actor, 'worker_document.marked_not_required', $from, 'approved', ['not_required' => true], $reason);
            $this->refreshApplicationGates($document->application, $actor);
            return $document->fresh();
        });
    }

    private function refreshApplicationGates(?WorkerApplication $application, User $actor): void
    {
        if (! $application) {
            return;
        }
        app(WorkerOnboardingRecommendationService::class)->refreshMetadata($application, $actor);
    }

    private function record(WorkerDocument $document, User $actor, string $event, ?string $from, ?string $to, array $payload, string $note): void
    {
        $application = $document->application;
        if (! $application) {
            return;
        }
        $application->events()->create([
            'actor_type' => get_class($actor),
            'actor_id' => $actor->id,
            'event_type' => $event,
            'from_status' => $from,
            'to_status' => $to,
            'payload' => array_merge($payload, ['worker_document_id' => $document->id, 'document_type' => $document->document_type, 'not_activation' => true, 'not_dispatch' => true, 'not_payout' => true]),
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    private function assertOption(string $value, array $allowed, string $field): void
    {
        if (! in_array($value, $allowed, true)) {
            throw ValidationException::withMessages([$field => 'Invalid option.']);
        }
    }
}

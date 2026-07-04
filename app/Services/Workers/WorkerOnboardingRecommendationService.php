<?php

namespace App\Services\Workers;

use App\Models\WorkerApplication;
use App\Models\WorkerDocument;
use App\Models\WorkerProfile;

class WorkerOnboardingRecommendationService
{
    public function forApplication(WorkerApplication $application): array
    {
        $docs = $application->documents()->get()->groupBy('document_type');
        $metadata = $application->metadata ?? [];
        $gates = [
            'identity' => $this->metadataOrDocumentGate($metadata, 'identity_verification_status', $docs, ['identity'], 'NOT STARTED / NEEDS VERIFY'),
            'right_to_work' => $this->metadataOrDocumentGate($metadata, 'right_to_work_status', $docs, ['work_permission'], 'not_required until admin/legal says required'),
            'insurance' => $this->metadataOrDocumentGate($metadata, 'insurance_verification_status', $docs, ['insurance'], 'not_required for non-vehicle tasks until review'),
            'contract' => $metadata['partner_contract_status'] ?? 'BankID_not_integrated',
            'sop' => $metadata['sop_training_status'] ?? 'pending',
            'payout' => $metadata['payout_readiness_status'] ?? 'manual_only / accountant_review_needed',
            'activation' => $metadata['owner_activation_status'] ?? 'blocked',
        ];
        return ['gates' => $gates, 'next_action' => $this->nextAction($gates, $application), 'summary' => $this->summary($gates, $application)];
    }

    public function forProfile(WorkerProfile $profile): array
    {
        $docs = WorkerDocument::query()->where(function ($q) use ($profile) {
            $q->where('worker_profile_id', $profile->id)->orWhere('user_id', $profile->user_id);
        })->get()->groupBy('document_type');
        $metadata = $profile->metadata ?? [];
        $gates = [
            'identity' => $this->documentGate($docs, ['identity'], 'NEEDS VERIFY'),
            'right_to_work' => $this->documentGate($docs, ['work_permission'], 'NEEDS VERIFY unless explicitly not required'),
            'insurance' => $this->documentGate($docs, ['insurance'], 'NEEDS VERIFY for enabled vehicle/bulky/moving capabilities'),
            'contract' => $metadata['partner_contract_status'] ?? 'BankID_not_integrated',
            'sop' => $metadata['sop_training_status'] ?? 'pending',
            'payout' => $metadata['payout_readiness_status'] ?? 'manual_only / accountant_review_needed',
            'activation' => $profile->status === 'approved' ? 'existing internal/admin profile — not compliance-clean pilot worker' : 'not active / needs gate review',
        ];
        return ['gates' => $gates, 'next_action' => 'Verify gates before platform or dispatch capability claims.', 'summary' => $gates['activation']];
    }

    private function metadataOrDocumentGate(array $metadata, string $key, $docs, array $types, string $fallback): string
    {
        return filled($metadata[$key] ?? null) ? $metadata[$key] : $this->documentGate($docs, $types, $fallback);
    }

    private function documentGate($docs, array $types, string $fallback): string
    {
        $rows = collect($types)->flatMap(fn ($type) => $docs->get($type, collect()));
        if ($rows->isEmpty()) return $fallback;
        if ($rows->contains(fn ($d) => $d->status === 'expired' || ($d->expires_at && $d->expires_at->isPast()))) return 'expired';
        if ($rows->contains(fn ($d) => $d->status === 'approved' || $d->manually_verified)) return 'verified';
        if ($rows->contains(fn ($d) => $d->status === 'rejected')) return 'rejected';
        if ($rows->contains(fn ($d) => $d->status === 'submitted')) return 'submitted / under_review';
        return 'requested / pending';
    }

    private function nextAction(array $gates, WorkerApplication $application): string
    {
        if (($gates['activation'] ?? null) === 'ready_for_owner_approval') return 'Ready for owner activation approval — controlled no-vehicle pilot only.';
        if (($gates['identity'] ?? '') !== 'verified') return 'Blocked: identity review missing or incomplete.';
        if (! str_contains((string) ($gates['right_to_work'] ?? ''), 'verified')) return 'Blocked: right-to-work review missing or incomplete.';
        if (($gates['contract'] ?? '') !== 'typed_acceptance_recorded') return 'Blocked: typed acceptance missing.';
        if (($gates['sop'] ?? '') !== 'accepted') return 'Blocked: SOP/training acceptance missing.';
        return 'Review remaining insurance/payout/owner activation gates.';
    }

    private function summary(array $gates, WorkerApplication $application): string
    {
        return $application->documents()->exists()
            ? 'Compliance gates visible: ' . $this->nextAction($gates, $application)
            : 'Compliance gates visible: NOT STARTED / NEEDS VERIFY — no activation';
    }
}

<?php

namespace App\Support\Workers;

use App\Models\WorkerApplication;
use App\Models\WorkerDocument;
use App\Models\WorkerProfile;

class WorkerComplianceGateReadModel
{
    public static function forApplication(?WorkerApplication $application): string
    {
        if (! $application) return 'NOT STARTED / NEEDS VERIFY';
        $docs = $application->documents()->get()->groupBy('document_type');
        $identity = self::metadataOrDocumentGate($application->metadata ?? [], 'identity_verification_status', $docs, ['identity'], 'Identity verification');
        $right = self::metadataOrDocumentGate($application->metadata ?? [], 'right_to_work_status', $docs, ['work_permission'], 'Right-to-work verification', 'not_required until admin/legal says required');
        $insurance = self::metadataOrDocumentGate($application->metadata ?? [], 'insurance_verification_status', $docs, ['insurance'], 'Insurance verification', 'not_required for non-vehicle tasks until review');
        $contract = self::metadataGate($application->metadata ?? [], 'partner_contract_status', 'Partner contract', 'BankID_not_integrated');
        $sop = self::metadataGate($application->metadata ?? [], 'sop_training_status', 'SOP/training acceptance', 'pending');
        $payout = self::metadataGate($application->metadata ?? [], 'payout_readiness_status', 'Payout readiness', 'manual_only / accountant_review_needed');
        $activation = self::activationLine(false);
        return self::render([$identity, $right, $insurance, $contract, $sop, $payout, $activation]);
    }

    public static function forProfile(?WorkerProfile $profile): string
    {
        if (! $profile) return 'NOT STARTED / NEEDS VERIFY';
        $docs = WorkerDocument::query()->where(function ($q) use ($profile) {
            $q->where('worker_profile_id', $profile->id)->orWhere('user_id', $profile->user_id);
        })->get()->groupBy('document_type');
        $identity = self::documentGate($docs, ['identity'], 'Identity verification');
        $right = self::documentGate($docs, ['work_permission'], 'Right-to-work verification', 'NEEDS VERIFY unless explicitly not required');
        $insurance = self::documentGate($docs, ['insurance'], 'Insurance verification', 'NEEDS VERIFY for enabled vehicle/bulky/moving capabilities');
        $contract = self::metadataGate($profile->metadata ?? [], 'partner_contract_status', 'Partner contract', 'BankID_not_integrated');
        $sop = self::metadataGate($profile->metadata ?? [], 'sop_training_status', 'SOP/training acceptance', 'pending');
        $payout = self::metadataGate($profile->metadata ?? [], 'payout_readiness_status', 'Payout readiness', 'manual_only / accountant_review_needed');
        $activation = self::activationLine($profile->status === 'approved');
        return self::render([$identity, $right, $insurance, $contract, $sop, $payout, $activation]);
    }

    public static function summaryForApplication(?WorkerApplication $application): string
    {
        if (! $application) return 'NOT STARTED / NEEDS VERIFY';
        if ($application->documents()->exists()) return 'Compliance gates visible: documents pending review — no activation';
        return 'Compliance gates visible: NOT STARTED / NEEDS VERIFY — no activation';
    }

    public static function summaryForProfile(?WorkerProfile $profile): string
    {
        if (! $profile) return 'NOT STARTED / NEEDS VERIFY';
        return $profile->status === 'approved'
            ? 'Existing internal/admin profile — not compliance-clean pilot worker'
            : 'Profile not active / needs gate review';
    }

    private static function metadataOrDocumentGate(array $metadata, string $key, $docs, array $types, string $label, string $fallback = 'NOT STARTED / NEEDS VERIFY'): string
    {
        $value = data_get($metadata, $key);
        if (filled($value)) return "$label: $value";
        return self::documentGate($docs, $types, $label, $fallback);
    }

    private static function documentGate($docs, array $types, string $label, string $fallback = 'NOT STARTED / NEEDS VERIFY'): string
    {
        $rows = collect($types)->flatMap(fn ($type) => $docs->get($type, collect()));
        if ($rows->isEmpty()) return "$label: $fallback";
        if ($rows->contains(fn ($d) => $d->status === 'expired' || ($d->expires_at && $d->expires_at->isPast()))) return "$label: expired";
        if ($rows->contains(fn ($d) => $d->status === 'approved' || $d->manually_verified)) return "$label: verified";
        if ($rows->contains(fn ($d) => $d->status === 'rejected')) return "$label: rejected";
        if ($rows->contains(fn ($d) => $d->status === 'submitted')) return "$label: submitted / under_review";
        return "$label: requested / pending";
    }

    private static function metadataGate(array $metadata, string $key, string $label, string $fallback): string
    {
        $value = data_get($metadata, $key);
        return $label . ': ' . ($value ?: $fallback);
    }

    private static function activationLine(bool $profileApproved): string
    {
        return $profileApproved
            ? 'Owner activation approval: existing internal/admin profile — not compliance-clean pilot worker; verify all gates before dispatch capability claims'
            : 'Owner activation approval: blocked / not active / not dispatch eligible';
    }

    private static function render(array $lines): string
    {
        return "REQUIRED CHECK → REQUESTED FROM WORKER → SUBMITTED → ADMIN REVIEWED → OFFICIALLY VERIFIED → OWNER APPROVED → ACTIVE\n\n" . implode("\n", $lines) . "\n\nFinal wording: Approved for BiKuBe platform access only after all gates pass and owner approves. Do not use broad legal work-approval wording.";
    }
}

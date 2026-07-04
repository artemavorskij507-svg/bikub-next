<?php

namespace App\Support\Workers;

use App\Models\WorkerApplication;
use App\Models\WorkerDocument;
use App\Models\WorkerProfile;
use App\Services\Workers\WorkerOnboardingRecommendationService;
use App\Services\Workers\WorkerTypedAcceptanceService;

class WorkerComplianceGateReadModel
{
    public static function forApplication(?WorkerApplication $application): string
    {
        if (! $application) return 'NOT STARTED / NEEDS VERIFY';
        $data = app(WorkerOnboardingRecommendationService::class)->forApplication($application);
        return self::render([
            'Identity verification: ' . $data['gates']['identity'],
            'Right-to-work verification: ' . $data['gates']['right_to_work'],
            'Insurance verification: ' . $data['gates']['insurance'],
            'Partner contract: ' . $data['gates']['contract'],
            'SOP/training acceptance: ' . $data['gates']['sop'],
            'Payout readiness: ' . $data['gates']['payout'],
            'Owner activation approval: ' . $data['gates']['activation'],
            'Recommended next action: ' . $data['next_action'],
        ]);
    }

    public static function forProfile(?WorkerProfile $profile): string
    {
        if (! $profile) return 'NOT STARTED / NEEDS VERIFY';
        $data = app(WorkerOnboardingRecommendationService::class)->forProfile($profile);
        return self::render([
            'Identity verification: ' . $data['gates']['identity'],
            'Right-to-work verification: ' . $data['gates']['right_to_work'],
            'Insurance verification: ' . $data['gates']['insurance'],
            'Partner contract: ' . $data['gates']['contract'],
            'SOP/training acceptance: ' . $data['gates']['sop'],
            'Payout readiness: ' . $data['gates']['payout'],
            'Owner activation approval: ' . $data['gates']['activation'],
            'Recommended next action: ' . $data['next_action'],
        ]);
    }


    public static function typedAcceptancePreview(?WorkerApplication $application): string
    {
        return $application ? app(WorkerTypedAcceptanceService::class)->preview($application) : 'Typed acceptance pending — not BankID signature';
    }

    public static function summaryForApplication(?WorkerApplication $application): string
    {
        if (! $application) return 'NOT STARTED / NEEDS VERIFY';
        return app(WorkerOnboardingRecommendationService::class)->forApplication($application)['summary'];
    }

    public static function summaryForProfile(?WorkerProfile $profile): string
    {
        if (! $profile) return 'NOT STARTED / NEEDS VERIFY';
        return app(WorkerOnboardingRecommendationService::class)->forProfile($profile)['summary'];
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

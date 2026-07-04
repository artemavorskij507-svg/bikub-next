<?php

namespace App\Services\Workers;

use App\Models\WorkerApplication;
use App\Models\User;
use App\Models\WorkerDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkerDocumentChecklistService
{
    public const TYPES = ['identity','work_permission','driver_license','vehicle_registration','insurance','tax_information','other'];

    public function prepareForApplication(WorkerApplication $application, User $reviewer, ?string $note = null): array
    {
        if ($application->status !== 'under_admin_review') {
            throw ValidationException::withMessages(['status' => 'Document checklist can only be prepared for applications under admin review.']);
        }

        return DB::transaction(function () use ($application, $reviewer, $note) {
            $created = [];
            foreach (self::TYPES as $type) {
                $created[] = WorkerDocument::firstOrCreate(
                    ['worker_application_id' => $application->id, 'document_type' => $type],
                    ['status' => 'pending', 'required' => true, 'metadata' => $this->metadataFor($type, $reviewer)]
                );
            }

            $metadata = $application->metadata ?? [];
            $metadata['w2a_document_checklist_prepared'] = true;
            $metadata['w2a_document_checklist_prepared_at'] = now()->toISOString();
            $metadata['w2a_document_checklist_note'] = $note;
            $metadata['w2a_scope'] = 'document_checklist_only_no_public_upload_no_activation_no_profile_no_payout_no_dispatch';
            $application->update(['metadata' => $metadata]);

            app(WorkerOnboardingService::class)->recordApplicationEvent(
                $application,
                'w2a.document_checklist_prepared',
                $application->status,
                $application->status,
                ['document_types' => self::TYPES, 'document_count' => count($created), 'w2a' => true],
                $note
            );

            return $created;
        });
    }

    private function metadataFor(string $type, User $reviewer): array
    {
        return [
            'w2a_checklist' => true,
            'w2a_label' => self::label($type),
            'w2a_scope' => 'admin_checklist_only_no_public_upload_no_activation_no_payout_no_dispatch',
            'prepared_by_user_id' => $reviewer->id,
            'prepared_at' => now()->toISOString(),
        ];
    }

    public static function label(string $type): string
    {
        return match ($type) {
            'identity' => 'Identity or passport may be requested later — needs admin verification and does not approve platform access.',
            'work_permission' => 'Residence or work permission may be requested if needed — needs admin/legal verification and does not confirm public legal eligibility.',
            'driver_license' => 'Driving licence may be requested if motorized transport is used — needs admin verification.',
            'vehicle_registration' => 'Vehicle registration may be requested if a vehicle is used — needs admin verification.',
            'insurance' => 'Coverage document may be requested later — needs admin/insurance verification and is not a coverage guarantee.',
            'tax_information' => 'Tax or self-employed information may be requested later — needs accountant verification and is not a payout promise.',
            default => 'Other admin-requested document may be requested later — does not activate worker.',
        };
    }
}

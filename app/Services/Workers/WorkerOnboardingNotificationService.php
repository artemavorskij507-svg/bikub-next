<?php

namespace App\Services\Workers;

use App\Mail\WorkerOnboardingStatusMail;
use App\Models\User;
use App\Models\WorkerApplication;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class WorkerOnboardingNotificationService
{
    public const KINDS = [
        'application_received',
        'documents_requested',
        'document_rejected',
        'typed_acceptance_recorded',
        'ready_for_owner_approval',
        'controlled_pilot_active',
        'controlled_pilot_suspended',
    ];

    public function send(WorkerApplication $application, User $actor, string $kind, ?string $message = null): void
    {
        if (! in_array($kind, self::KINDS, true)) {
            throw ValidationException::withMessages(['kind' => 'Unsupported onboarding notification type.']);
        }
        if (! filter_var($application->email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => 'Application email is not valid.']);
        }

        $text = $message ?: $this->defaultMessage($application, $kind);
        Mail::to($application->email)->send(new WorkerOnboardingStatusMail($application, $kind, $text));

        $application->events()->create([
            'actor_type' => get_class($actor),
            'actor_id' => $actor->id,
            'event_type' => 'worker_onboarding.email_notification_sent',
            'from_status' => $application->status,
            'to_status' => $application->status,
            'payload' => [
                'kind' => $kind,
                'email' => $application->email,
                'not_activation' => true,
                'not_dispatch' => true,
                'not_payout' => true,
                'money_touched' => false,
            ],
            'note' => $text,
            'created_at' => now(),
        ]);
    }

    public function defaultMessage(WorkerApplication $application, string $kind): string
    {
        return match ($kind) {
            'application_received' => 'We received your BiKuBe worker partner application. This is review only and does not activate work access.',
            'documents_requested' => 'Please open your applicant portal and upload the requested private documents for admin review.',
            'document_rejected' => 'One or more documents need replacement. Please open your applicant portal, read the reason, and upload a clearer file.',
            'typed_acceptance_recorded' => 'Your typed acceptance is recorded. This is not BankID signature, not dispatch access, and not payout approval.',
            'ready_for_owner_approval' => 'Your application is ready for owner decision for a controlled internal pilot. This is still not public launch, dispatch, or payout approval.',
            'controlled_pilot_active' => 'Your controlled internal no-vehicle pilot worker dashboard is enabled. Dispatch availability and payout remain blocked.',
            'controlled_pilot_suspended' => 'Your controlled internal pilot access has been suspended. Records are kept for audit; dispatch and payout remain blocked.',
            default => 'BiKuBe worker onboarding status update.',
        };
    }
}

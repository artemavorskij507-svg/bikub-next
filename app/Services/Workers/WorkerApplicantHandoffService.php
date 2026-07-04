<?php

namespace App\Services\Workers;

use App\Models\User;
use App\Models\WorkerApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class WorkerApplicantHandoffService
{
    public function completeInitialHandoff(WorkerApplication $application, ?User $actor = null, bool $sendPasswordLink = true): array
    {
        return DB::transaction(function () use ($application, $actor, $sendPasswordLink) {
            $application->refresh();
            $user = User::where('email', $application->email)->first();
            $createdUser = false;

            if (! $user) {
                $user = User::create([
                    'name' => $application->name,
                    'email' => $application->email,
                    'password' => Str::password(48),
                ]);
                $createdUser = true;
            }

            if ($user->hasAnyRole(['owner', 'admin', 'super_admin'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email' => 'Applicant email belongs to owner/admin/super_admin. Stop: cannot use admin account as worker applicant.',
                ]);
            }

            if ($application->user_id !== $user->id) {
                $application->update(['user_id' => $user->id]);
            }

            $reviewer = $actor ?: User::role(['owner','admin','super_admin','workforce_manager'])->first() ?: $user;
            if (in_array($application->status, ['application_submitted', 'submitted'], true)) {
                app(WorkerOnboardingService::class)->markUnderReview($application, $reviewer, 'Applicant handoff started: account linked and checklist prepared. No role/profile/dispatch/payout.');
            }

            if (! $application->documents()->exists()) {
                app(WorkerDocumentChecklistService::class)->prepareForApplication($application->fresh(), $reviewer, 'Applicant handoff checklist: private uploads only; no activation.');
            }

            $resetStatus = null;
            if ($sendPasswordLink) {
                $resetStatus = Password::sendResetLink(['email' => $user->email]);
            }

            $metadata = $application->fresh()->metadata ?? [];
            $metadata['applicant_account_handoff'] = true;
            $metadata['applicant_account_handoff_at'] = now()->toIso8601String();
            $metadata['applicant_user_id'] = $user->id;
            $metadata['applicant_user_created'] = $createdUser;
            $metadata['password_setup_link_requested'] = (bool) $sendPasswordLink;
            $metadata['password_setup_mail_status'] = $resetStatus;
            $metadata['mail_transport_at_handoff'] = config('mail.default');
            $metadata['handoff_scope'] = 'applicant_portal_only_no_worker_role_no_profile_no_dispatch_no_payout';
            $application->update(['metadata' => $metadata]);

            $application->events()->create([
                'actor_type' => $reviewer ? get_class($reviewer) : null,
                'actor_id' => $reviewer?->id,
                'event_type' => 'worker_applicant.account_handoff_completed',
                'from_status' => $application->status,
                'to_status' => $application->status,
                'payload' => [
                    'user_id' => $user->id,
                    'user_created' => $createdUser,
                    'password_setup_link_requested' => (bool) $sendPasswordLink,
                    'password_setup_mail_status' => $resetStatus,
                    'mail_transport' => config('mail.default'),
                    'not_worker_role' => true,
                    'not_worker_profile' => true,
                    'not_dispatch' => true,
                    'not_payout' => true,
                ],
                'note' => 'Applicant can continue in portal after password setup/login. No activation.',
                'created_at' => now(),
            ]);

            return [
                'application' => $application->fresh(['documents','user']),
                'user' => $user->fresh('roles'),
                'created_user' => $createdUser,
                'password_status' => $resetStatus,
                'mail_transport' => config('mail.default'),
            ];
        });
    }
}

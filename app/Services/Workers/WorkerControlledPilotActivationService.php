<?php

namespace App\Services\Workers;

use App\Models\User;
use App\Models\WorkerApplication;
use App\Models\WorkerProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkerControlledPilotActivationService
{
    public function activateApplication(WorkerApplication $application, User $actor): WorkerProfile
    {
        $application->loadMissing('user.roles', 'documents');
        $user = $application->user;

        $this->assertPreconditions($application, $user);

        return DB::transaction(function () use ($application, $user, $actor) {
            $user->assignRole('worker');
            $this->record($application, $actor, 'worker.controlled_pilot_role_assigned', ['user_id' => $user->id, 'role' => 'worker']);

            $profile = WorkerProfile::create([
                'user_id' => $user->id,
                'display_name' => 'Dmytro Yavorskyi',
                'worker_type' => 'errand_partner',
                'status' => 'approved',
                'phone' => '968532404',
                'vehicle_type' => 'no_vehicle',
                'service_area' => 'Narvik / Ballangen controlled internal pilot',
                'can_run_errands' => true,
                'can_deliver' => false,
                'can_move' => false,
                'can_handle_eco' => false,
                'can_do_handyman' => false,
                'can_tow' => false,
                'approved_at' => now(),
                'approved_by_user_id' => $actor->id,
                'metadata' => [
                    'pilot_scope' => 'low-risk no-vehicle errand / internal controlled pilot only',
                    'activation_type' => 'controlled_internal_pilot',
                    'no_public_launch' => true,
                    'no_real_customer_dispatch' => true,
                    'no_vehicle' => true,
                    'no_bulky' => true,
                    'no_moving' => true,
                    'no_tow' => true,
                    'no_food_delivery' => true,
                    'no_handyman' => true,
                    'payout_status' => 'manual_only / accountant_review_needed',
                    'payout_enabled' => false,
                    'dispatch_eligibility_intended' => false,
                    'bankid_esign_enabled' => false,
                    'typed_acceptance_label' => 'Typed acceptance recorded — not BankID signature',
                ],
            ]);
            $this->record($application, $actor, 'worker.controlled_pilot_profile_created', ['user_id' => $user->id, 'worker_profile_id' => $profile->id]);

            $metadata = $application->metadata ?? [];
            $metadata['activation_executed_for_controlled_pilot'] = true;
            $metadata['activation_executed_at'] = now()->toIso8601String();
            $metadata['activated_user_id'] = $user->id;
            $metadata['activated_worker_profile_id'] = $profile->id;
            $metadata['worker_role_assigned'] = true;
            $metadata['pilot_scope'] = 'low-risk no-vehicle errand / internal controlled pilot only';
            $metadata['dispatch_eligibility'] = false;
            $metadata['payout_readiness_status'] = 'manual_only / accountant_review_needed';
            $metadata['owner_activation_status'] = 'active_controlled_pilot_no_vehicle';
            $metadata['activation_limitations'] = [
                'no_public_launch' => true,
                'no_real_customer_dispatch' => true,
                'no_vehicle' => true,
                'no_bulky' => true,
                'no_moving' => true,
                'no_tow' => true,
                'no_food_delivery' => true,
                'no_handyman' => true,
                'payout_enabled' => false,
                'dispatch_eligibility_intended' => false,
                'bankid_esign_enabled' => false,
            ];
            $application->update(['metadata' => $metadata]);
            $this->record($application, $actor, 'worker.controlled_pilot_activation_recorded', [
                'user_id' => $user->id,
                'worker_profile_id' => $profile->id,
                'dispatch_eligibility' => false,
                'payout_enabled' => false,
                'not_public_launch' => true,
            ]);

            return $profile->fresh('user');
        });
    }

    private function assertPreconditions(WorkerApplication $application, ?User $user): void
    {
        if (! $user) {
            throw ValidationException::withMessages(['user' => 'Application has no linked applicant user.']);
        }
        if ($application->id !== 5 || strtolower($application->email) !== 'elegant1k271+worker@gmail.com' || strtolower($user->email) !== 'elegant1k271+worker@gmail.com') {
            throw ValidationException::withMessages(['application' => 'Application/user email does not match the approved controlled pilot target.']);
        }
        if (User::whereRaw('lower(email)=?', ['elegant1k271+worker@gmail.com'])->count() !== 1) {
            throw ValidationException::withMessages(['email' => 'Worker email is not unique.']);
        }
        if ($user->hasAnyRole(['owner', 'admin', 'super_admin'])) {
            throw ValidationException::withMessages(['roles' => 'Applicant user has owner/admin/super_admin role. Stop.']);
        }
        $metadata = $application->metadata ?? [];
        if (! ($metadata['typed_acceptance_recorded'] ?? false)) {
            throw ValidationException::withMessages(['typed_acceptance' => 'Typed acceptance is not recorded.']);
        }
        if (($metadata['owner_activation_status'] ?? null) !== 'ready_for_owner_approval') {
            throw ValidationException::withMessages(['owner_activation_status' => 'Owner activation gate is not ready_for_owner_approval.']);
        }
        if (WorkerProfile::where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['worker_profile' => 'WorkerProfile already exists for applicant.']);
        }
        if ($user->workerPayoutProfile()->exists()) {
            throw ValidationException::withMessages(['payout' => 'Payout profile already exists for applicant.']);
        }
        if ($user->isEligibleWorker()) {
            throw ValidationException::withMessages(['dispatch' => 'Applicant is already dispatch eligible.']);
        }
    }

    private function record(WorkerApplication $application, User $actor, string $event, array $payload): void
    {
        $application->events()->create([
            'actor_type' => get_class($actor),
            'actor_id' => $actor->id,
            'event_type' => $event,
            'from_status' => $application->status,
            'to_status' => $application->status,
            'payload' => array_merge($payload, ['controlled_internal_pilot' => true, 'not_dispatch_eligibility' => true, 'not_payout' => true, 'not_public_launch' => true]),
            'note' => 'Controlled internal no-vehicle pilot activation recorded. Dispatch and payout remain blocked.',
            'created_at' => now(),
        ]);
    }
}

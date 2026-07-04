<?php

namespace App\Services\Workers;

use App\Models\User;
use App\Models\WorkerApplication;
use App\Models\WorkerProfile;
use App\Models\WorkerStatusEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkerControlledPilotSuspensionService
{
    public function suspend(WorkerProfile $profile, User $actor, string $reason): WorkerProfile
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Suspension reason is required.']);
        }

        return DB::transaction(function () use ($profile, $actor, $reason) {
            $profile->loadMissing('user.workerAvailability');
            $from = $profile->status;
            $metadata = $profile->metadata ?? [];
            $metadata['controlled_pilot_suspended'] = true;
            $metadata['controlled_pilot_suspended_at'] = now()->toIso8601String();
            $metadata['controlled_pilot_suspended_by_user_id'] = $actor->id;
            $metadata['controlled_pilot_suspension_reason'] = $reason;
            $metadata['dispatch_eligibility_intended'] = false;
            $metadata['payout_enabled'] = false;
            $metadata['rollback_policy'] = 'suspend_profile_keep_records_no_dispatch_no_payout_no_delete';

            $profile->update([
                'status' => 'suspended',
                'can_deliver' => false,
                'can_move' => false,
                'can_handle_eco' => false,
                'can_do_handyman' => false,
                'can_tow' => false,
                'can_run_errands' => false,
                'rejection_reason' => $reason,
                'metadata' => $metadata,
            ]);

            if ($profile->user?->workerAvailability) {
                $availability = $profile->user->workerAvailability;
                $availability->update([
                    'status' => 'offline',
                    'source' => 'admin',
                    'notes' => 'Controlled pilot suspended. Kept offline; no dispatch eligibility.',
                ]);
            }

            $this->recordStatusEvent($profile, $actor, $from, 'suspended', $reason);
            $this->recordApplicationEvent($profile, $actor, $reason);

            return $profile->fresh(['user.workerAvailability']);
        });
    }

    private function recordStatusEvent(WorkerProfile $profile, User $actor, ?string $from, string $to, string $reason): void
    {
        WorkerStatusEvent::create([
            'user_id' => $profile->user_id,
            'worker_profile_id' => $profile->id,
            'actor_type' => get_class($actor),
            'actor_id' => $actor->id,
            'event_type' => 'worker.controlled_pilot_suspended',
            'from_status' => $from,
            'to_status' => $to,
            'payload' => [
                'controlled_internal_pilot' => true,
                'dispatch_eligibility' => false,
                'payout_enabled' => false,
                'records_deleted' => false,
            ],
            'note' => $reason,
            'created_at' => now(),
        ]);
    }

    private function recordApplicationEvent(WorkerProfile $profile, User $actor, string $reason): void
    {
        $application = WorkerApplication::where('user_id', $profile->user_id)->latest('id')->first();
        if (! $application) {
            return;
        }

        $metadata = $application->metadata ?? [];
        $metadata['owner_activation_status'] = 'suspended_controlled_pilot';
        $metadata['controlled_pilot_suspended'] = true;
        $metadata['controlled_pilot_suspended_at'] = now()->toIso8601String();
        $metadata['controlled_pilot_suspended_by_user_id'] = $actor->id;
        $metadata['controlled_pilot_suspension_reason'] = $reason;
        $metadata['dispatch_eligibility'] = false;
        $metadata['payout_readiness_status'] = 'manual_only / accountant_review_needed';
        $application->update(['metadata' => $metadata]);

        $application->events()->create([
            'actor_type' => get_class($actor),
            'actor_id' => $actor->id,
            'event_type' => 'worker.controlled_pilot_suspended',
            'from_status' => $application->status,
            'to_status' => $application->status,
            'payload' => [
                'worker_profile_id' => $profile->id,
                'user_id' => $profile->user_id,
                'controlled_internal_pilot' => true,
                'dispatch_eligibility' => false,
                'payout_enabled' => false,
                'records_deleted' => false,
                'money_touched' => false,
            ],
            'note' => $reason,
            'created_at' => now(),
        ]);
    }
}

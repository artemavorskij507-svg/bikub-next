<?php

namespace App\Services\Workers;

use App\Models\User;
use App\Models\WorkerApplication;
use App\Models\WorkerDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkerOnboardingRecommendationService
{
    public function evaluate(WorkerApplication $application): array
    {
        $application->loadMissing('documents');
        $metadata = $application->metadata ?? [];
        $docs = $application->documents->keyBy('document_type');
        $vehicleType = (string) ($application->vehicle_type ?? '');
        $noVehiclePilot = in_array($vehicleType, ['no_vehicle', 'none', 'walking', 'public_transport'], true)
            || str_contains(strtolower($vehicleType), 'no_vehicle')
            || str_contains(strtolower($vehicleType), 'no vehicle');

        $gates = [];
        $blockers = [];
        $warnings = [];

        $identity = $docs->get('identity');
        $gates['identity'] = $this->documentGate($identity, 'identity');
        if (($gates['identity']['state'] ?? null) !== 'verified') {
            $blockers[] = $this->blockerForDocument('identity', $identity);
        }

        $work = $docs->get('work_permission');
        $gates['right_to_work'] = $this->documentGate($work, 'right_to_work');
        if (! $work) {
            $blockers[] = 'Blocked: right-to-work document missing';
        } elseif ($work->compliance_status === 'needs_legal_review') {
            $blockers[] = 'Blocked: right-to-work needs legal review';
        } elseif (! $this->approvedOrControlled($work)) {
            $blockers[] = $this->blockerForDocument('right-to-work', $work);
        }

        foreach (['driver_license', 'vehicle_registration'] as $type) {
            $doc = $docs->get($type);
            if ($noVehiclePilot && $this->notRequired($doc)) {
                $gates[$type] = ['state' => 'not_required', 'label' => 'Not required for controlled no-vehicle pilot'];
            } elseif ($noVehiclePilot && ! $doc) {
                $gates[$type] = ['state' => 'not_required_possible', 'label' => 'Can be marked not required for controlled no-vehicle pilot'];
                $blockers[] = 'Blocked: '.$this->human($type).' must be marked not required with reason or approved';
            } else {
                $gates[$type] = $this->documentGate($doc, $type);
                if (! $this->approvedOrControlled($doc)) {
                    $blockers[] = $this->blockerForDocument($this->human($type), $doc);
                }
            }
        }

        $insurance = $docs->get('insurance');
        if ($noVehiclePilot && $this->notRequired($insurance)) {
            $gates['insurance'] = ['state' => 'not_required', 'label' => 'Not required for controlled no-vehicle low-risk pilot'];
        } elseif ($noVehiclePilot && ! $insurance) {
            $gates['insurance'] = ['state' => 'not_required_possible', 'label' => 'Can be marked not required for controlled no-vehicle low-risk pilot'];
            $blockers[] = 'Blocked: insurance must be marked not required with reason or approved';
        } elseif ($insurance?->compliance_status === 'needs_insurance_review') {
            $gates['insurance'] = ['state' => 'needs_insurance_review', 'label' => 'Needs insurance review'];
            $blockers[] = 'Blocked: insurance needs review';
        } else {
            $gates['insurance'] = $this->documentGate($insurance, 'insurance');
            if (! $this->approvedOrControlled($insurance)) {
                $blockers[] = $this->blockerForDocument('insurance', $insurance);
            }
        }

        $gates['contract_sop'] = ($metadata['typed_acceptance_recorded'] ?? false)
            ? ['state' => 'recorded', 'label' => 'Typed acceptance recorded — not BankID signature']
            : ['state' => 'pending', 'label' => 'Typed acceptance pending — not BankID signature'];
        if (! ($metadata['typed_acceptance_recorded'] ?? false)) {
            $blockers[] = 'Blocked: typed acceptance/SOP is pending';
        }

        $gates['payout_accounting'] = ['state' => $metadata['payout_readiness_status'] ?? 'manual_only / accountant_review_needed', 'label' => 'Payout blocked: accountant/manual review needed before payout setup'];
        $warnings[] = 'Payout blocked: accountant review needed; no payout profile is created in this phase';

        if (! $noVehiclePilot) {
            $blockers[] = 'Blocked: pilot scope is not limited to no-vehicle controlled pilot';
        }

        $ready = count($blockers) === 0;
        $gates['owner_activation'] = ['state' => $ready ? 'ready_for_owner_approval' : 'blocked', 'label' => $ready ? 'Ready for owner approval: controlled no-vehicle pilot only' : 'Activation blocked: owner approval missing and/or gates incomplete'];

        return [
            'ready_for_owner_approval' => $ready,
            'pilot_scope' => $noVehiclePilot ? 'controlled_no_vehicle_pilot' : 'needs_scope_review',
            'gates' => $gates,
            'blockers' => array_values(array_unique($blockers)),
            'warnings' => array_values(array_unique($warnings)),
            'recommendation' => $ready ? 'Ready for owner approval: controlled no-vehicle pilot only. No activation, dispatch, role, profile, or payout is implied.' : implode("\n", array_values(array_unique($blockers))),
        ];
    }


    public function forApplication(WorkerApplication $application): array
    {
        $r = $this->evaluate($application);
        return [
            'summary' => $r['ready_for_owner_approval'] ? 'Ready for owner approval — controlled no-vehicle pilot only' : 'Blocked — '.($r['blockers'][0] ?? 'needs review'),
            'next_action' => $r['recommendation'],
            'gates' => [
                'identity' => $r['gates']['identity']['state'] ?? 'missing',
                'right_to_work' => $r['gates']['right_to_work']['state'] ?? 'missing',
                'insurance' => $r['gates']['insurance']['state'] ?? 'missing',
                'contract' => $r['gates']['contract_sop']['state'] ?? 'pending',
                'sop' => $r['gates']['contract_sop']['state'] ?? 'pending',
                'payout' => $r['gates']['payout_accounting']['state'] ?? 'manual_only / accountant_review_needed',
                'activation' => $r['gates']['owner_activation']['state'] ?? 'blocked',
            ],
        ];
    }

    public function forProfile($profile): array
    {
        return [
            'summary' => 'Existing WorkerProfile — verify application gates before any dispatch or payout claim',
            'next_action' => 'Review linked application/documents; no V1-F activation is performed here',
            'gates' => [
                'identity' => 'needs verify',
                'right_to_work' => 'needs verify',
                'insurance' => 'needs verify',
                'contract' => 'needs verify',
                'sop' => 'needs verify',
                'payout' => 'manual/accountant review needed',
                'activation' => $profile?->status === 'approved' ? 'legacy profile status — not V1-F owner gate' : 'blocked',
            ],
        ];
    }

    public function refreshMetadata(WorkerApplication $application, ?User $actor = null): array
    {
        $result = $this->evaluate($application->fresh('documents'));
        $metadata = $application->metadata ?? [];
        $metadata['v1f_recommendation'] = $result;
        $metadata['owner_activation_status'] = ($metadata['owner_activation_status'] ?? 'blocked') === 'ready_for_owner_approval' && $result['ready_for_owner_approval'] ? 'ready_for_owner_approval' : 'blocked';
        $metadata['payout_readiness_status'] = $metadata['payout_readiness_status'] ?? 'manual_only / accountant_review_needed';
        $application->update(['metadata' => $metadata]);
        return $result;
    }

    public function markReadyForOwnerApproval(WorkerApplication $application, User $actor, string $note): WorkerApplication
    {
        $note = trim($note);
        if ($note === '') {
            throw ValidationException::withMessages(['note' => 'Owner readiness note is required.']);
        }
        $result = $this->evaluate($application->fresh('documents'));
        if (! $result['ready_for_owner_approval']) {
            throw ValidationException::withMessages(['gates' => implode("\n", $result['blockers'])]);
        }

        return DB::transaction(function () use ($application, $actor, $note, $result) {
            $metadata = $application->metadata ?? [];
            $metadata['owner_activation_status'] = 'ready_for_owner_approval';
            $metadata['owner_ready_gate_marked_at'] = now()->toIso8601String();
            $metadata['owner_ready_gate_marked_by_user_id'] = $actor->id;
            $metadata['owner_ready_gate_note'] = $note;
            $metadata['v1f_recommendation'] = $result;
            $application->update(['metadata' => $metadata]);
            $application->events()->create([
                'actor_type' => get_class($actor),
                'actor_id' => $actor->id,
                'event_type' => 'worker_application.ready_for_owner_approval_marked',
                'from_status' => $application->status,
                'to_status' => $application->status,
                'payload' => ['ready_for_owner_approval' => true, 'not_activation' => true, 'not_dispatch' => true, 'not_payout' => true, 'pilot_scope' => $result['pilot_scope']],
                'note' => $note,
                'created_at' => now(),
            ]);
            return $application->fresh();
        });
    }

    public function renderText(WorkerApplication $application): string
    {
        $r = $this->evaluate($application);
        $lines = ['Recommendation: '.$r['recommendation'], '', 'Gates:'];
        foreach ($r['gates'] as $name => $gate) {
            $lines[] = '- '.str_replace('_', ' ', $name).': '.$gate['state'].' — '.$gate['label'];
        }
        if ($r['warnings']) {
            $lines[] = '';
            $lines[] = 'Warnings:';
            foreach ($r['warnings'] as $warning) $lines[] = '- '.$warning;
        }
        return implode("\n", $lines);
    }

    private function documentGate(?WorkerDocument $doc, string $name): array
    {
        if (! $doc) return ['state' => 'missing', 'label' => ucfirst(str_replace('_', ' ', $name)).' document missing'];
        if ($doc->status === 'rejected') return ['state' => 'rejected', 'label' => 'Rejected: '.($doc->rejection_reason ?: 'replacement required')];
        if ($doc->status === 'submitted') return ['state' => 'submitted', 'label' => 'Submitted but not reviewed'];
        if ($doc->status === 'approved' && $doc->compliance_status === 'not_required') return ['state' => 'not_required', 'label' => 'Not required: '.$doc->verification_note];
        if ($this->approvedOrControlled($doc)) return ['state' => 'verified', 'label' => 'Reviewed for controlled pilot: '.$doc->verification_note];
        return ['state' => $doc->status ?: 'missing', 'label' => 'Needs admin review'];
    }

    private function approvedOrControlled(?WorkerDocument $doc): bool
    {
        return (bool) $doc && $doc->status === 'approved' && ($doc->manually_verified || in_array($doc->compliance_status, ['controlled_pilot_verified', 'verified', 'not_required'], true));
    }

    private function notRequired(?WorkerDocument $doc): bool
    {
        return (bool) $doc && $doc->status === 'approved' && $doc->compliance_status === 'not_required';
    }

    private function blockerForDocument(string $label, ?WorkerDocument $doc): string
    {
        if (! $doc || $doc->status === 'pending') return 'Blocked: '.$label.' document missing';
        if ($doc->status === 'submitted') return 'Blocked: '.$label.' submitted but not reviewed';
        if ($doc->status === 'rejected') return 'Blocked: '.$label.' rejected/requested replacement';
        return 'Blocked: '.$label.' not verified for controlled pilot';
    }

    private function human(string $type): string
    {
        return str_replace('_', ' ', $type);
    }
}

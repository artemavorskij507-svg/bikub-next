<?php

namespace App\Services\Workers;

use App\Models\User;
use App\Models\WorkerApplication;
use App\Models\WorkerProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkerPartnerContractService
{
    public const CONTRACT_VERSION = 'BIKUBE-WORKER-PARTNER-UAT-v1.0';
    public const SOP_VERSION = 'BIKUBE-WORKER-SOP-UAT-v1.0';
    public const BLOCKED_ITEMS_VERSION = 'BIKUBE-BLOCKED-ITEMS-v1.0';

    public function ensureApplicationAccountAndChecklist(WorkerApplication $application): WorkerApplication
    {
        return DB::transaction(function () use ($application) {
            $user = User::firstOrCreate(
                ['email' => $application->email],
                ['name' => $application->name, 'password' => Str::password(40)]
            );

            $application->forceFill([
                'user_id' => $user->id,
                'status' => in_array($application->status, ['submitted', 'application_submitted', 'needs_user_account'], true)
                    ? 'under_admin_review'
                    : $application->status,
                'metadata' => array_merge($application->metadata ?? [], [
                    'applicant_account_status' => 'linked',
                    'applicant_portal_enabled' => true,
                    'contract_flow_status' => ($application->metadata['contract_flow_status'] ?? 'draft_pending'),
                ]),
            ])->save();

            foreach ($this->requiredDocumentTypes() as $type => $label) {
                $application->documents()->firstOrCreate(
                    ['document_type' => $type],
                    ['user_id' => $user->id, 'required' => true, 'status' => 'pending', 'metadata' => ['label' => $label]]
                );
            }

            app(WorkerOnboardingService::class)->recordApplicationEvent(
                $application,
                'worker.applicant_account_and_checklist_prepared',
                null,
                $application->status,
                ['user_id' => $user->id, 'documents' => array_keys($this->requiredDocumentTypes())],
                'Applicant account linked and document checklist prepared.'
            );

            return $application->refresh();
        });
    }

    public function requiredDocumentTypes(): array
    {
        return [
            'identity' => 'Identity document',
            'work_permission' => 'Right-to-work / residence permission',
            'tax_information' => 'Tax/self-employed status note',
        ];
    }

    public function renderDraftHtml(WorkerApplication $application): string
    {
        $company = $this->companyIdentity();
        $scope = $this->serviceScope($application);
        $forbidden = $this->forbiddenGoods();

        return view('worker.applicant.contract-snapshot', [
            'application' => $application,
            'company' => $company,
            'scope' => $scope,
            'forbidden' => $forbidden,
            'contractVersion' => self::CONTRACT_VERSION,
            'sopVersion' => self::SOP_VERSION,
            'blockedItemsVersion' => self::BLOCKED_ITEMS_VERSION,
            'signed' => false,
            'signature' => null,
        ])->render();
    }

    public function sign(WorkerApplication $application, User $worker, array $payload, string $ip, ?string $userAgent): WorkerApplication
    {
        if ((int) $application->user_id !== (int) $worker->id) {
            throw ValidationException::withMessages(['application' => 'This worker application does not belong to the signed-in applicant.']);
        }

        foreach (['accept_partner_agreement', 'accept_sop', 'accept_blocked_items', 'understands_not_bankid', 'understands_no_employment', 'understands_no_payout'] as $field) {
            if (empty($payload[$field])) {
                throw ValidationException::withMessages([$field => 'This acknowledgement is required.']);
            }
        }

        return DB::transaction(function () use ($application, $worker, $payload, $ip, $userAgent) {
            $signedAt = now();
            $signature = [
                'typed_full_name' => trim($payload['typed_full_name']),
                'signed_at' => $signedAt->toIso8601String(),
                'signed_ip' => $ip,
                'signed_user_agent' => Str::limit((string) $userAgent, 500, ''),
                'contract_version' => self::CONTRACT_VERSION,
                'sop_version' => self::SOP_VERSION,
                'blocked_items_version' => self::BLOCKED_ITEMS_VERSION,
                'signature_type' => 'typed_acceptance_not_bankid',
                'worker_user_id' => $worker->id,
            ];

            $html = view('worker.applicant.contract-snapshot', [
                'application' => $application->refresh(),
                'company' => $this->companyIdentity(),
                'scope' => $this->serviceScope($application),
                'forbidden' => $this->forbiddenGoods(),
                'contractVersion' => self::CONTRACT_VERSION,
                'sopVersion' => self::SOP_VERSION,
                'blockedItemsVersion' => self::BLOCKED_ITEMS_VERSION,
                'signed' => true,
                'signature' => $signature,
            ])->render();

            $hash = hash('sha256', $html);
            $path = 'worker-contracts/application-'.$application->id.'/signed-'.$hash.'.html';
            Storage::disk('local')->put($path, $html);

            $metadata = array_merge($application->metadata ?? [], [
                'partner_contract_status' => 'signed',
                'contract_flow_status' => 'signed_copy_available',
                'typed_acceptance_recorded' => true,
                'typed_acceptance_recorded_at' => $signature['signed_at'],
                'typed_full_name' => $signature['typed_full_name'],
                'partner_contract' => array_merge($signature, [
                    'html_snapshot_path' => $path,
                    'snapshot_sha256' => $hash,
                    'email_delivery' => 'queued_or_logged',
                    'download_route' => 'worker.applicant.contract.download',
                ]),
                'owner_activation_status' => $application->metadata['owner_activation_status'] ?? 'pending_owner_uat_approval',
                'dispatch_eligibility' => false,
                'payout_enabled' => false,
            ]);

            $application->forceFill(['metadata' => $metadata])->save();

            app(WorkerOnboardingService::class)->recordApplicationEvent(
                $application,
                'worker.partner_contract_signed',
                null,
                'signed',
                ['snapshot_sha256' => $hash, 'contract_version' => self::CONTRACT_VERSION],
                'Worker typed acceptance recorded; not BankID/e-sign.'
            );

            $this->sendSignedCopyEmail($application->refresh());

            return $application->refresh();
        });
    }

    public function approveControlledPilotAccess(WorkerApplication $application, User $owner): WorkerProfile
    {
        $contract = $application->metadata['partner_contract'] ?? null;
        if (($application->metadata['partner_contract_status'] ?? null) !== 'signed' || empty($contract['snapshot_sha256'])) {
            throw ValidationException::withMessages(['contract' => 'Controlled pilot access requires signed partner contract snapshot.']);
        }
        if (! $application->user_id || $application->user?->hasAnyRole(['owner', 'admin', 'super_admin'])) {
            throw ValidationException::withMessages(['worker' => 'Controlled pilot worker must be a separate non-admin applicant account.']);
        }

        return DB::transaction(function () use ($application, $owner) {
            $profile = WorkerProfile::updateOrCreate(
                ['user_id' => $application->user_id],
                [
                    'display_name' => $application->name,
                    'worker_type' => 'controlled_pilot_partner',
                    'status' => 'approved',
                    'phone' => $application->phone,
                    'vehicle_type' => $application->vehicle_type ?: 'no_vehicle',
                    'service_area' => $application->desired_service_area ?: 'Narvik / Ballangen',
                    'can_deliver' => false,
                    'can_move' => false,
                    'can_handle_eco' => false,
                    'can_do_handyman' => false,
                    'can_tow' => false,
                    'can_run_errands' => true,
                    'approved_at' => now(),
                    'approved_by_user_id' => $owner->id,
                    'metadata' => [
                        'controlled_pilot_access' => true,
                        'dispatch_eligibility_intended' => false,
                        'payout_enabled' => false,
                        'no_public_launch' => true,
                        'no_real_customer_dispatch_without_owner_gate' => true,
                        'contract_snapshot_sha256' => $application->metadata['partner_contract']['snapshot_sha256'] ?? null,
                    ],
                ]
            );

            if (! $application->user->hasRole('worker')) {
                $application->user->assignRole('worker');
            }

            $application->forceFill([
                'status' => 'controlled_pilot_approved',
                'reviewed_at' => now(),
                'reviewed_by_user_id' => $owner->id,
                'metadata' => array_merge($application->metadata ?? [], [
                    'owner_activation_status' => 'active_controlled_pilot',
                    'controlled_pilot_worker_profile_id' => $profile->id,
                    'dispatch_eligibility' => false,
                    'payout_enabled' => false,
                ]),
            ])->save();

            app(WorkerOnboardingService::class)->recordApplicationEvent(
                $application,
                'worker.controlled_pilot_access_approved',
                null,
                'controlled_pilot_approved',
                ['worker_profile_id' => $profile->id, 'dispatch_eligibility' => false, 'payout_enabled' => false],
                'Owner approved controlled pilot platform access only.'
            );

            return $profile->refresh();
        });
    }

    public function companyIdentity(): array
    {
        return [
            'name' => 'GLF BIKUBE VORONKOV',
            'org_nr' => '935 755 441',
            'address' => 'Industriveien 5, 8517 Narvik, Norway',
            'role' => 'Temporary pilot merchant/legal seller for controlled UAT only',
            'mva' => 'Not registered in Merverdiavgiftsregisteret — no MVA/VAT claim in pilot copy',
        ];
    }

    public function serviceScope(WorkerApplication $application): array
    {
        return [
            'Controlled personal-task.errand UAT',
            'Small grocery/retail pickup from Rema or Extra only',
            'Narvik / Ballangen pilot area',
            'No public customer launch; Dima may test as worker/admin/customer with separate accounts',
        ];
    }

    public function forbiddenGoods(): array
    {
        return [
            'Alcohol', 'Tobacco', 'Medicines/pharmacy items', 'Age-restricted goods', 'Passenger transport',
            'Tow/evacuation', 'Health/social care', 'Regulated electrical/plumbing', 'High-risk construction/height work',
            'Hot food/catering unless separately approved', 'Bulky/heavy moving in the first UAT order',
        ];
    }

    private function sendSignedCopyEmail(WorkerApplication $application): void
    {
        $url = route('worker.applicant.contract.download');
        Mail::raw(
            "Your BiKuBe controlled pilot partner agreement was accepted.\n\n".
            "Download your signed copy after login: {$url}\n\n".
            "This is typed acceptance recorded electronically, not BankID signature or full legal/e-sign verification.",
            fn ($message) => $message->to($application->email)->subject('Your BiKuBe Partner Agreement copy')
        );

        Log::info('Worker partner contract signed email queued_or_logged', [
            'worker_application_id' => $application->id,
            'email' => $application->email,
            'mail_mailer' => config('mail.default'),
            'external_delivery_confirmed' => false,
        ]);

        if (config('mail.default') === 'log') {
            File::append(storage_path('logs/laravel.log'), sprintf(
                "[%s] production.INFO: Worker partner contract signed email queued_or_logged {\"worker_application_id\":%d,\"email\":\"%s\",\"mail_mailer\":\"log\",\"external_delivery_confirmed\":false}\n",
                now()->format('Y-m-d H:i:s'),
                $application->id,
                addslashes($application->email)
            ));
        }
    }
}

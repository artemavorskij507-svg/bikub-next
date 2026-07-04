<?php

namespace App\Http\Controllers;

use App\Models\WorkerApplication;
use App\Models\WorkerDocument;
use App\Services\Workers\WorkerTypedAcceptanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkerApplicantPortalController extends Controller
{
    private function application(Request $request): WorkerApplication
    {
        $user = $request->user();
        return WorkerApplication::with('documents')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)->orWhereRaw('lower(email)=?', [strtolower($user->email)]);
            })
            ->latest('id')
            ->firstOrFail();
    }

    public function dashboard(Request $request)
    {
        $application = $this->application($request);
        return view('worker.applicant.dashboard', ['application' => $application]);
    }

    public function documents(Request $request)
    {
        $application = $this->application($request);
        return view('worker.applicant.documents', ['application' => $application, 'documents' => $application->documents()->orderBy('document_type')->get()]);
    }

    public function uploadDocument(Request $request, WorkerDocument $workerDocument)
    {
        $application = $this->application($request);
        abort_unless($workerDocument->worker_application_id === $application->id, 403);
        abort_unless(in_array($workerDocument->status, ['pending', 'rejected', 'submitted'], true), 403);

        $request->validate([
            'document' => ['required', 'file', 'max:10240', 'mimetypes:application/pdf,image/jpeg,image/png,image/webp'],
        ]);

        DB::transaction(function () use ($request, $application, $workerDocument) {
            $workerDocument->addMedia($request->file('document'))->toMediaCollection('worker_documents');
            $metadata = $workerDocument->metadata ?? [];
            $metadata['applicant_uploaded_at'] = now()->toIso8601String();
            $metadata['applicant_uploaded_by_user_id'] = $request->user()->id;
            $metadata['applicant_upload_scope'] = 'private_applicant_upload_no_approval_no_activation_no_dispatch_no_payout';
            $workerDocument->update(['status' => 'submitted', 'metadata' => $metadata, 'rejection_reason' => null]);
            $application->events()->create([
                'actor_type' => get_class($request->user()),
                'actor_id' => $request->user()->id,
                'event_type' => 'worker_document.uploaded_by_applicant',
                'from_status' => $application->status,
                'to_status' => $application->status,
                'payload' => ['worker_document_id' => $workerDocument->id, 'document_type' => $workerDocument->document_type, 'private_upload' => true, 'not_activation' => true],
                'note' => 'Applicant uploaded private worker document. Admin review required.',
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Document uploaded for admin review. This does not approve platform access.');
    }

    public function terms(Request $request, WorkerTypedAcceptanceService $typedAcceptance)
    {
        $application = $this->application($request);
        return view('worker.applicant.terms', ['application' => $application, 'hashes' => $typedAcceptance->documentHashes()]);
    }

    public function acceptTerms(Request $request, WorkerTypedAcceptanceService $typedAcceptance)
    {
        $application = $this->application($request);
        $data = $request->validate([
            'typed_full_name' => ['required', 'string', 'max:255'],
            'accepted_terms' => ['accepted'],
            'accepted_sop' => ['accepted'],
            'understands_not_bankid' => ['accepted'],
        ]);

        DB::transaction(function () use ($request, $application, $typedAcceptance, $data) {
            $metadata = $application->metadata ?? [];
            $metadata['typed_acceptance_recorded'] = true;
            $metadata['typed_acceptance_recorded_at'] = now()->toIso8601String();
            $metadata['typed_acceptance_recorded_by_user_id'] = $request->user()->id;
            $metadata['typed_acceptance_worker_full_name'] = $data['typed_full_name'];
            $metadata['typed_acceptance_checkbox_acknowledged'] = true;
            $metadata['typed_acceptance_label'] = WorkerTypedAcceptanceService::LABEL_RECORDED;
            $metadata['terms_version'] = WorkerTypedAcceptanceService::TERMS_VERSION;
            $metadata['sop_version'] = WorkerTypedAcceptanceService::SOP_VERSION;
            $metadata['safety_rules_version'] = WorkerTypedAcceptanceService::SAFETY_RULES_VERSION;
            $metadata['typed_acceptance_document_hashes'] = $typedAcceptance->documentHashes();
            $metadata['typed_acceptance_ip'] = $request->ip();
            $metadata['typed_acceptance_user_agent'] = substr((string) $request->userAgent(), 0, 500);
            $metadata['partner_contract_status'] = 'typed_acceptance_recorded';
            $metadata['sop_training_status'] = 'accepted';
            $metadata['owner_activation_status'] = $metadata['owner_activation_status'] ?? 'blocked';
            $application->update(['metadata' => $metadata]);
            $application->events()->create([
                'actor_type' => get_class($request->user()),
                'actor_id' => $request->user()->id,
                'event_type' => 'worker.typed_acceptance_recorded',
                'from_status' => $application->status,
                'to_status' => $application->status,
                'payload' => ['label' => WorkerTypedAcceptanceService::LABEL_RECORDED, 'typed_worker_full_name' => $data['typed_full_name'], 'document_hashes' => $metadata['typed_acceptance_document_hashes'], 'not_bankid' => true, 'not_activation' => true, 'not_dispatch_eligibility' => true, 'not_payout_approval' => true],
                'note' => 'Applicant typed acceptance recorded. Not BankID/e-sign. Admin review still required.',
                'created_at' => now(),
            ]);
        });

        return redirect()->route('worker.applicant.status')->with('status', 'Typed acceptance recorded — not BankID signature.');
    }

    public function status(Request $request)
    {
        $application = $this->application($request);
        return view('worker.applicant.status', ['application' => $application]);
    }
}

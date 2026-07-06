<?php

namespace App\Http\Controllers;

use App\Models\WorkerDocument;
use App\Services\Messaging\SmsService;
use App\Services\Workers\WorkerPartnerContractService;
use App\Services\Workers\WorkerOnboardingService;
use App\Models\WorkerApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkerApplicantPortalController extends Controller
{
    public function dashboard(Request $request, WorkerPartnerContractService $contracts)
    {
        $application = $this->application($request, $contracts, false);
        return view('worker.applicant.dashboard', compact('application'));
    }

    public function storeApplication(Request $request, WorkerOnboardingService $service)
    {
        abort_if($request->user()->workerApplications()->exists(), 409);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'worker_type' => ['required', 'in:courier,worker,driver'],
            'desired_service_area' => ['nullable', 'string', 'max:255'],
            'vehicle_type' => ['nullable', 'string', 'max:255'],
            'capabilities' => ['required', 'array', 'min:1'],
            'capabilities.*' => ['in:delivery,moving,eco,handyman,towing,errands'],
            'experience_notes' => ['nullable', 'string', 'max:5000'],
            'compliance_acknowledged' => ['accepted'],
        ]);

        $data['email'] = $request->user()->email;
        $data['metadata'] = array_merge($data['metadata'] ?? [], [
            'phone_verification_status' => session('worker_applicant_phone_verified') ? 'verified' : 'pending',
            'phone_verified_at' => session('worker_applicant_phone_verified_at'),
            'email_verification_status' => $request->user()->email_verified_at ? 'verified' : 'pending',
        ]);
        $data['compliance_notes'] = 'Applicant submitted from applicant dashboard wizard. Real SMS/e-mail verification flow enabled when providers are configured.';

        $application = $service->submitApplication($data);
        $application->update(['user_id' => $request->user()->id]);
        $this->sendEmailVerificationLink($request, $application);

        return redirect()->route('worker.applicant.dashboard')->with('status', __('bikube.worker_apply.dashboard_application_sent'));
    }

    public function sendPhoneCode(Request $request, SmsService $sms)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:32']]);
        $code = (string) random_int(1000, 9999);

        session([
            'worker_applicant_phone' => $data['phone'],
            'worker_applicant_phone_code' => $code,
            'worker_applicant_phone_code_expires_at' => now()->addMinutes(10)->timestamp,
            'worker_applicant_phone_verified' => false,
        ]);

        $sms->send($data['phone'], "BiKuBe verification code: {$code}");

        return response()->json(['ok' => true, 'message' => 'SMS code sent.']);
    }

    public function verifyPhoneCode(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'digits:4']]);
        abort_unless(session('worker_applicant_phone_code_expires_at') >= now()->timestamp, 422, 'Code expired.');
        abort_unless(hash_equals((string) session('worker_applicant_phone_code'), $data['code']), 422, 'Invalid code.');

        session([
            'worker_applicant_phone_verified' => true,
            'worker_applicant_phone_verified_at' => now()->toIso8601String(),
        ]);

        return response()->json(['ok' => true, 'message' => 'Phone verified.']);
    }

    public function verifyEmail(Request $request, int $application)
    {
        // Signature is the only credential here: this route is reached from a
        // link e-mailed to the applicant right after they submitted the public
        // form, before any session/password exists for them.
        abort_unless($request->hasValidSignature(), 403);

        $app = WorkerApplication::with('user')->findOrFail($application);
        abort_unless($app->user, 404);

        if (Auth::check() && Auth::id() !== $app->user->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $app->user->forceFill(['email_verified_at' => now()])->save();
        $app->update([
            'metadata->email_verification_status' => 'verified',
            'metadata->email_verified_at' => now()->toIso8601String(),
        ]);

        if (! Auth::check()) {
            Auth::login($app->user);
            $request->session()->regenerate();
        }

        return redirect()->route('worker.applicant.dashboard')->with('status', 'E-mail verified. Welcome to your applicant portal.');
    }

    public function documents(Request $request, WorkerPartnerContractService $contracts)
    {
        $application = $this->application($request, $contracts);
        if (! $application) {
            return redirect()->route('worker.applicant.dashboard')->with('status', __('bikube.worker_apply.no_application_body'));
        }

        $application = $application->load('documents.media');
        return view('worker.applicant.documents', compact('application'));
    }

    public function uploadDocument(Request $request, WorkerDocument $workerDocument, WorkerPartnerContractService $contracts)
    {
        $application = $this->application($request, $contracts);
        abort_unless((int) $workerDocument->worker_application_id === (int) $application->id, 403);

        $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $file = $request->file('document');
        $workerDocument->addMedia($file)->toMediaCollection('worker_documents');
        $workerDocument->update([
            'status' => 'submitted',
            'user_id' => $request->user()->id,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'rejection_reason' => null,
            'metadata' => array_merge($workerDocument->metadata ?? [], ['submitted_at' => now()->toIso8601String()]),
        ]);

        $application->events()->create([
            'actor_type' => get_class($request->user()),
            'actor_id' => $request->user()->id,
            'event_type' => 'worker_document.uploaded_by_applicant',
            'to_status' => 'submitted',
            'payload' => ['document_type' => $workerDocument->document_type, 'filename' => $file->getClientOriginalName()],
            'created_at' => now(),
        ]);

        return back()->with('status', 'Document uploaded privately for admin review.');
    }

    public function contract(Request $request, WorkerPartnerContractService $contracts)
    {
        $application = $this->application($request, $contracts);
        if (! $application) {
            return redirect()->route('worker.applicant.dashboard')->with('status', __('bikube.worker_apply.no_application_body'));
        }

        $draftHtml = $contracts->renderDraftHtml($application);
        return view('worker.applicant.contract', compact('application', 'draftHtml'));
    }

    public function signContract(Request $request, WorkerPartnerContractService $contracts)
    {
        $application = $this->application($request, $contracts);
        $data = $request->validate([
            'typed_full_name' => ['required', 'string', 'max:255'],
            'accept_partner_agreement' => ['accepted'],
            'accept_sop' => ['accepted'],
            'accept_blocked_items' => ['accepted'],
            'understands_not_bankid' => ['accepted'],
            'understands_no_employment' => ['accepted'],
            'understands_no_payout' => ['accepted'],
        ]);

        $contracts->sign($application, $request->user(), $data, $request->ip(), $request->userAgent());

        return redirect()->route('worker.applicant.contract')->with('status', 'Partner agreement signed. A download copy is available below.');
    }

    public function downloadContract(Request $request, WorkerPartnerContractService $contracts): StreamedResponse
    {
        $application = $this->application($request, $contracts);
        $path = data_get($application->metadata, 'partner_contract.html_snapshot_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'bikube-partner-agreement-'.$application->id.'.html', [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    public function status(Request $request, WorkerPartnerContractService $contracts)
    {
        $application = $this->application($request, $contracts);
        if (! $application) {
            return redirect()->route('worker.applicant.dashboard')->with('status', __('bikube.worker_apply.no_application_body'));
        }

        $application = $application->load('documents');
        return view('worker.applicant.status', compact('application'));
    }

    private function application(Request $request, WorkerPartnerContractService $contracts, bool $required = true)
    {
        $application = $request->user()->workerApplications()->latest('id')->first()
            ?? \App\Models\WorkerApplication::where('email', $request->user()->email)->latest('id')->first();

        if (! $application) {
            abort_if($required, 404);

            return null;
        }

        return $contracts->ensureApplicationAccountAndChecklist($application);
    }

    private function sendEmailVerificationLink(Request $request, $application): void
    {
        if ($request->user()->email_verified_at) {
            return;
        }

        $url = URL::temporarySignedRoute('worker.applicant.email.verify', now()->addDays(7), [
            'application' => $application->id,
        ]);

        Mail::raw("Confirm your BiKuBe worker applicant e-mail here:\n\n{$url}\n\nThis verifies only your e-mail for applicant review. It is not BankID signing, employment approval, dispatch approval, or payout approval.", function ($message) use ($request) {
            $message->to($request->user()->email)->subject('Confirm your BiKuBe worker applicant e-mail');
        });
    }
}

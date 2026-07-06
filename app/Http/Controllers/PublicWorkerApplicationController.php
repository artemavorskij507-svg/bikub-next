<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WorkerApplication;
use App\Services\Messaging\SmsService;
use App\Services\Workers\WorkerOnboardingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class PublicWorkerApplicationController extends Controller
{
    public function create(Request $request)
    {
        if (Auth::check()) {
            $existing = Auth::user()->workerApplications()->latest('id')->first();
            if ($existing && $existing->isActiveOrConcluded()) {
                return view('public.workers.status', ['application' => $existing]);
            }
        }

        return view('public.workers.apply');
    }

    // Guest-facing "check my application" lookup. Deliberately does not reveal
    // whether an e-mail exists either way -- avoids account/application
    // enumeration. If found, a signed access link is e-mailed instead.
    public function statusLookup()
    {
        return view('public.workers.status-lookup');
    }

    public function sendStatusLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);

        $application = WorkerApplication::where('email', $data['email'])->latest('id')->first();
        if ($application) {
            $this->sendAccessLink($application);
        }

        return redirect()->route('public.workers.status-lookup')
            ->with('status', 'If an application exists for this e-mail, we just sent a status link to it.');
    }

    public function sendPhoneCode(Request $request, SmsService $sms)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:32']]);
        $code = (string) random_int(1000, 9999);

        try {
            $sms->send($data['phone'], "BiKuBe verification code: {$code}");
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'message' => 'Could not send the SMS code. Check the number and try again.'], 422);
        }

        $request->session()->put([
            'worker_applicant_phone' => $data['phone'],
            'worker_applicant_phone_code' => $code,
            'worker_applicant_phone_code_expires_at' => now()->addMinutes(10)->timestamp,
            'worker_applicant_phone_verified' => false,
        ]);

        return response()->json(['ok' => true, 'message' => 'SMS code sent.']);
    }

    public function verifyPhoneCode(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'digits:4']]);
        abort_unless($request->session()->get('worker_applicant_phone_code_expires_at') >= now()->timestamp, 422, 'Code expired.');
        abort_unless(hash_equals((string) $request->session()->get('worker_applicant_phone_code'), $data['code']), 422, 'Invalid code.');

        $request->session()->put([
            'worker_applicant_phone_verified' => true,
            'worker_applicant_phone_verified_at' => now()->toIso8601String(),
        ]);

        return response()->json(['ok' => true, 'message' => 'Phone verified.']);
    }

    public function store(Request $request, WorkerOnboardingService $service)
    {
        // An authenticated applicant who already has an active/concluded
        // application must never end up with a second one from this form.
        if (Auth::check()) {
            $existing = Auth::user()->workerApplications()->latest('id')->first();
            if ($existing && $existing->isActiveOrConcluded()) {
                return redirect()->route('public.workers.apply');
            }
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['required', 'string', 'max:255'],
            'worker_type' => ['required', 'in:courier,worker,driver'],
            'desired_service_area' => ['required', 'in:narvik'],
            'vehicle_type' => ['required', 'in:foot,bike,scooter,car,van,public_transport'],
            'capabilities' => ['required', 'array', 'min:1'],
            'capabilities.*' => ['in:delivery,moving,eco,handyman,towing,errands'],
            'experience_notes' => ['nullable', 'string', 'max:5000'],
            'compliance_acknowledged' => ['accepted'],
        ]);

        abort_unless($request->session()->get('worker_applicant_phone') === $data['phone']
            && $request->session()->get('worker_applicant_phone_verified') === true, 422, 'Please verify your phone number first.');

        // Duplicate guard: an active/concluded application already tied to this
        // e-mail or phone blocks a second one, regardless of session state.
        $duplicate = WorkerApplication::where('email', $data['email'])->orWhere('phone', $data['phone'])
            ->latest('id')->get()->first(fn (WorkerApplication $a) => $a->isActiveOrConcluded());

        if ($duplicate) {
            $this->sendAccessLink($duplicate);

            return redirect()->route('public.workers.received')
                ->with('worker_application_id', $duplicate->id)
                ->with('worker_email', $duplicate->email)
                ->with('worker_duplicate_found', true);
        }

        // Determine before submitApplication() touches anything: does this e-mail
        // already belong to someone? If so we must never log this request in as
        // that account -- the phone SMS only proves the phone, not the e-mail.
        $isNewAccount = ! User::where('email', $data['email'])->exists();

        $data['name'] = trim($data['first_name'].' '.$data['last_name']);
        $data['compliance_notes'] = 'Applicant acknowledged that this is application/contract review only: no employment, no payout, no dispatch, no BankID/e-sign, and no approval to work.';
        $data['metadata'] = [
            'phone_verification_status' => 'verified',
            'phone_verified_at' => $request->session()->get('worker_applicant_phone_verified_at'),
            // Audit signals only -- never used as an identity/dedup key.
            'submitted_ip' => $request->ip(),
            'submitted_user_agent' => str($request->userAgent())->limit(500, ''),
        ];

        $app = $service->submitApplication($data);

        $request->session()->forget([
            'worker_applicant_phone', 'worker_applicant_phone_code',
            'worker_applicant_phone_code_expires_at', 'worker_applicant_phone_verified',
            'worker_applicant_phone_verified_at',
        ]);

        if ($isNewAccount && ! Auth::check() && $app->user) {
            Auth::login($app->user);
            $request->session()->regenerate();
            $this->sendWelcomeEmail($app);
        } else {
            $this->sendAccessLink($app);
        }

        return redirect()->route('public.workers.received')->with('worker_application_id', $app->id)->with('worker_email', $app->email);
    }

    public function received()
    {
        return view('public.workers.received');
    }

    private function sendWelcomeEmail($application): void
    {
        Mail::raw(
            "Thanks for applying to BiKuBe as a worker partner.\n\n".
            "You're already signed in on this device. To sign in later from any device, use:\n".
            "Email: {$application->email}\nPassword: the one you just set on the application form.\n\n".
            "Sign in here: ".route('login')."\n\n".
            "This confirms only your application was received. It is not employment approval, ".
            "BankID/e-sign, dispatch eligibility, or payout approval.",
            fn ($message) => $message->to($application->email)->subject('Your BiKuBe applicant account is ready')
        );
    }

    // Fallback path whenever we cannot safely auto-login (pre-existing account,
    // or a duplicate application lookup): a signed link proves e-mail ownership
    // and opens the applicant portal without needing the account's password.
    private function sendAccessLink($application): void
    {
        $url = URL::temporarySignedRoute('worker.applicant.email.verify', now()->addDays(7), [
            'application' => $application->id,
        ]);

        Mail::raw(
            "Hello,\n\n".
            "Open your BiKuBe applicant portal here (link valid 7 days):\n{$url}\n\n".
            "Current status: {$application->humanStatusLabel()}\n\n".
            "This link only confirms your e-mail and opens your private applicant dashboard. ".
            "It is not employment approval, BankID/e-sign, dispatch eligibility, or payout approval.",
            fn ($message) => $message->to($application->email)->subject('Your BiKuBe applicant portal access')
        );
    }
}

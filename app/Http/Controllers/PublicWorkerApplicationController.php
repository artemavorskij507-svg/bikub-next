<?php
namespace App\Http\Controllers;
use App\Services\Workers\WorkerOnboardingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
class PublicWorkerApplicationController extends Controller {
 public function create(){return view('public.workers.apply');}
 public function store(Request $request,WorkerOnboardingService $service){$data=$request->validate(['name'=>'required|string|max:255','email'=>'required|email|max:255','phone'=>'nullable|string|max:255','worker_type'=>'required|in:courier,worker,driver','desired_service_area'=>'nullable|string|max:255','vehicle_type'=>'nullable|string|max:255','capabilities'=>'required|array|min:1','capabilities.*'=>'in:delivery,moving,eco,handyman,towing,errands','experience_notes'=>'nullable|string|max:5000','compliance_acknowledged'=>'accepted']);$data['compliance_notes']='Applicant acknowledged that this is application/contract review only: no employment, no payout, no dispatch, no BankID/e-sign, and no approval to work.';$app=$service->submitApplication($data);$this->sendAccessLink($app);return redirect()->route('public.workers.received')->with('worker_application_id',$app->id)->with('worker_email',$app->email);}
 public function received(){return view('public.workers.received');}

 // The account behind this application was just created with a random,
 // unusable password (no interactive registration happened). This signed
 // link is the applicant's only way in: clicking it proves they own the
 // e-mail address and logs them into their applicant portal.
 private function sendAccessLink($application): void
 {
     $url = URL::temporarySignedRoute('worker.applicant.email.verify', now()->addDays(7), [
         'application' => $application->id,
     ]);

     Mail::raw(
         "Thanks for applying to BiKuBe as a worker partner.\n\n".
         "Open your applicant portal here (link valid 7 days):\n{$url}\n\n".
         "This link only confirms your e-mail and opens your private applicant dashboard. ".
         "It is not employment approval, BankID/e-sign, dispatch eligibility, or payout approval.",
         fn ($message) => $message->to($application->email)->subject('Open your BiKuBe applicant portal')
     );
 }
}

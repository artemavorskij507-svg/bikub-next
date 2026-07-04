<?php
namespace App\Http\Controllers;
use App\Services\Workers\WorkerOnboardingService;
use App\Services\Workers\WorkerApplicantHandoffService;
use Illuminate\Http\Request;
class PublicWorkerApplicationController extends Controller {
 public function create(){return view('public.workers.apply');}
 public function store(Request $request,WorkerOnboardingService $service,WorkerApplicantHandoffService $handoff){$data=$request->validate(['name'=>'required|string|max:255','email'=>'required|email|max:255','phone'=>'required|string|max:255','desired_service_area'=>'required|string|max:255','vehicle_type'=>'required|in:walking,bike,car,van,trailer','capabilities'=>'required|array|min:1','capabilities.*'=>'in:delivery_bulky,personal_task_errand,moving_helper_later,grocery_later','experience_notes'=>'nullable|string|max:5000','availability_note'=>'nullable|string|max:2000','w1_consent'=>'accepted']);$data['worker_type']='worker_partner';$availabilityNote=$data['availability_note']??null;unset($data['availability_note'],$data['w1_consent']);$data['metadata']=['availability_note'=>$availabilityNote,'w1_consent_acknowledged'=>true,'w1_consent_text'=>WorkerOnboardingService::W1_CONSENT_TEXT,'w1_consent_version'=>WorkerOnboardingService::W1_CONSENT_VERSION];$data['compliance_notes']='W1 applicant acknowledged this is only an application and does not approve work, documents, contract, payout, insurance, e-sign, or dispatch eligibility.';$application=$service->submitApplication($data);$result=$handoff->completeInitialHandoff($application,null,true);return redirect()->route('public.workers.received')->with(['worker_application_id'=>$result['application']->id,'worker_application_email'=>$result['application']->email,'worker_handoff_mail_transport'=>$result['mail_transport'],'worker_password_status'=>$result['password_status']]);}
 public function received(){return view('public.workers.received');}
}

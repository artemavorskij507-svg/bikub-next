<?php
namespace App\Http\Controllers;
use Illuminate\Http\JsonResponse;use Illuminate\Http\RedirectResponse;use Illuminate\Http\Request;use Illuminate\Support\Facades\Hash;use Illuminate\Support\Facades\Validator;use Illuminate\View\View;
class AccountSecurityController extends Controller{
 public function index(Request $request):View{return view('account.security.index',['user'=>$request->user()]);}
 public function updatePassword(Request $request):JsonResponse|RedirectResponse{
  $v=Validator::make($request->all(),['current_password'=>['required','current_password'],'password'=>['required','string','min:12','confirmed']]);
  if($v->fails()){if($this->isApi($request))return response()->json(['message'=>__('validation.failed'),'errors'=>$v->errors()->toArray()],422);return back()->withErrors($v)->withInput($request->except(['current_password','password','password_confirmation']));}
  $request->user()->forceFill(['password'=>Hash::make($v->validated()['password'])])->save();\App\Models\CustomerSecurityEvent::record($request->user(),'password_changed',$request);app(\App\Services\Messaging\CustomerTransactionalMessaging::class)->dispatch($request->user(),'password_changed',['url'=>'/account/security'],true,true,'password-changed:'.$request->user()->id.':'.now()->timestamp);$request->session()->regenerate();
  if($this->isApi($request))return response()->json(['data'=>['updated'=>true]]);
  return back()->with('status',__('account_utility.update_password'));
 }
 private function isApi(Request $request):bool{return $request->routeIs('account.api.security.password.update')||$request->is('account/api/security/password')||$request->expectsJson();}
}

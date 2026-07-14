<?php
namespace App\Http\Controllers;
use Illuminate\Http\JsonResponse;use Illuminate\Http\RedirectResponse;use Illuminate\Http\Request;use Illuminate\View\View;
class AccountProfileController extends Controller{
 public function index(Request $request):View{return view('account.profile.index',['user'=>$request->user()]);}
 public function update(Request $request):JsonResponse|RedirectResponse{$data=$request->validate(['name'=>['required','string','max:120']]);$request->user()->update($data);if($request->wantsJson())return response()->json(['data'=>['name'=>$request->user()->fresh()->name,'email'=>$request->user()->email,'emailVerified'=>!is_null($request->user()->email_verified_at),'phone'=>null,'phoneVerified'=>false,'locale'=>$request->session()->get('bikube_locale',app()->getLocale()),'memberSince'=>optional($request->user()->created_at)->toIso8601String(),'initial'=>mb_strtoupper(mb_substr($request->user()->name?:'B',0,1)),'editable'=>['name'=>true,'email'=>false,'phone'=>false],'unavailable'=>['avatar_upload','phone_verification','data_export','account_deletion']]]);return back()->with('status',__('account_utility.save_name'));}
}

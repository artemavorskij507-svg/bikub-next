<?php
namespace App\Http\Controllers;
use Illuminate\Http\JsonResponse;use Illuminate\Http\Request;use Illuminate\Support\Facades\Validator;
class AccountSettingsController extends Controller{
 public function index(Request $request){return view('account.settings.index',['user'=>$request->user(),'locales'=>config('bikube_locales.supported'),'currentLocale'=>$this->locale($request)]);}
 public function update(Request $request):JsonResponse{$v=Validator::make($request->all(),['locale'=>['required','in:ru,nb,en,uk']]);if($v->fails())return response()->json(['message'=>__('validation.failed'),'errors'=>$v->errors()->toArray()],422);$locale=$v->validated()['locale'];$request->user()->forceFill(['preferred_locale'=>$locale])->save();$request->session()->put('bikube_locale',$locale);app(\App\Services\Localization\LocaleManager::class)->setLocale($locale);return response()->json(['data'=>$this->payload($request)]);}
 private function locale(Request $request):string{$v=$request->user()?->preferred_locale??$request->session()->get('bikube_locale')??app()->getLocale();return in_array($v,['ru','nb','en','uk'],true)?$v:'nb';}
 private function payload(Request $request):array{return['locale'=>$this->locale($request),'locales'=>config('bikube_locales.supported'),'editable'=>['locale'=>true],'unavailable'=>['push','sms','marketing','location','appearance','sound']];}
}

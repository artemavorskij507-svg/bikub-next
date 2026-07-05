<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class AccountSettingsController extends Controller
{
    public function index(Request $request)
    {
        return view('account.settings.index', [
            'user' => $request->user(),
            'locales' => config('bikube_locales.supported'),
            'currentLocale' => $request->session()->get('bikube_locale', app()->getLocale()),
        ]);
    }
}

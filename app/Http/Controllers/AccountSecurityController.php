<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class AccountSecurityController extends Controller
{
    public function index(Request $request)
    {
        return view('account.security.index', ['user' => $request->user()]);
    }
}

<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class AccountProfileController extends Controller
{
    public function index(Request $request)
    {
        return view('account.profile.index', ['user' => $request->user()]);
    }
}

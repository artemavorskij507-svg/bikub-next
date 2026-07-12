<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountProfileController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.profile.index', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $request->user()->update($data);

        return back()->with('status', __('account_utility.save_name'));
    }
}

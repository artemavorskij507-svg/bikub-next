<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class AccountNotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->paginate(15);
        return view('account.notifications.index', ['notifications' => $notifications]);
    }

    public function markRead(Request $request, string $notification)
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();
        return back();
    }
}

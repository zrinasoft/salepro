<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\SendNotification;
use Auth;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function store(Request $request)
    {
    	$user = User::find($request->user_id);
    	$user->notify(new SendNotification($request));
    	return redirect()->back()->with('message', 'Notification send successfully');
    }

    public function markAsRead()
    {
    	Auth::user()->unreadNotifications->markAsRead();
    }
}

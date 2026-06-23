<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotificationRequest;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class NotificationsController extends Controller
{
    //
    public function getNotifications(Request $request)
    {
        $user = $request->user();
        $id = $user->id;
        $notifications = Notification::where('user_id', $id)
            ->where('is_read', false)
            ->where('title', '!=', 'auto')
            ->select('id', 'user_id', 'title')
            ->get();
        return response()->json([
            $notifications
        ], 200);
    }
    public function getNotificationById(Request $request)
    {
        $id = $request->id;
        $user = $request->user();
        $user_id = $user->id;
        $notification = Notification::where('user_id', $user_id)
            ->where('id', $id)
            ->first();
        $notification->is_read = true;
        $notification->save();
        return response()->json($notification, 200);

    }
 
    public function unread(Request $request)
    {
        $id = $request->id;
        $user = $request->user();
        $user_id = $user->id;
        $unread = Notification::where('user_id', $user_id)
            ->where('is_read', false)
            ->where('title', '!=', 'auto')
            ->count();
        return response()->json([$unread], 200);
    }
}
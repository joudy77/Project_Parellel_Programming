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
    public function getNotifications(Request $request){
        $user=$request->user();
        $id=$user->id;
        $notifications=Notification::where('user_id',$id)
                                        ->where('is_read',false)
                                        ->where('title','!=','auto')
                                        ->select('id','user_id','title')
                                            ->get();
        return response()->json([$notifications
        ],200);                                    
    }
    public function getNotificationById(Request $request){
        $id=$request->id;
        $user=$request->user();
        $user_id=$user->id;
        $notification=Notification::where('user_id',$user_id)
                                    ->where('id',$id)
                                    ->first();
        $notification->is_read=true;
        $notification->save();
        return response()->json($notification,200);

    }
    public function sendResponse(NotificationRequest $request){
    $id=$request->id;
        $user=$request->user();
        $user_id=$user->id;
        $response=$request->response;
        $date=$request->date;
        $notification=Notification::where('user_id',$user_id)
                                    ->where('id',$id)
                                    ->first();
        $notification->response=$response;
        $notification->save();
        $id1=$request->doctor_id;
        $user1=User::find($id1);
        $doctor=$user1->doctor;
        $doctor_id=$doctor->id;
        $name=$doctor->name;
        if($response=='Approved'){
            $notification1=Notification::create([
            'user_id'=>$id1,
            'is_read'=>false,
            'title'=> ' Mangars approved', 
            'content'=>'The mangar approved your vaccation'
]);
$patients=Appointment::where('date',$date)
                        ->where('doctor_id',$doctor_id)
                            ->select('patient_id')
                                ->get();
foreach($patients as $patient){
$notification2=Notification::create([
'user_id'=>$patient->user->id,
'is_read'=>false,
'title'=>"Doctor $name take a vaccation at $date
so can you select another date for the appointment?"
]);}
}
        else{
            $notification1=Notification::create([
            'user_id'=>$id1,
            'is_read'=>false,
            'title'=> ' Mangars refusal', 
            'content'=>'The mangar refused your vaccation'
            ]);
        }
        
                return response()->json(['message'=>'your response send successfully'],200);
    }
    public function unread(Request $request){
        $id=$request->id;
        $user=$request->user();
        $user_id=$user->id;
        $unread=Notification::where('user_id',$user_id)
                                ->where('is_read',false)
                                ->where('title','!=','auto')
                                        ->count();
        return response()->json([$unread],200);                                
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvitationRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Requests\UserRequest;
use App\Http\Requests\usersRequest;
use App\Http\Requests\VacationRequest;
use App\Models\Appointment;
use App\Models\Certificate;
use App\Models\DeletionLog;
use App\Models\Doctor;
use App\Models\Notification as ModelsNotification;
use App\Models\Secretary;
use App\Models\Treatment;
use App\Models\User;
use App\Notifications\SendEmployeesInvitation;
use App\Services\AppointmentService;
use App\Services\FirebaseService;
use Carbon\Carbon;
use CuyZ\Valinor\Mapper\Tree\Message\Message;
use Illuminate\Http\Request;
use Kreait\Firebase\Messaging\Notification ;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;


class DashBoardController extends Controller
{
    //
//     public function requestVacation(VacationRequest $request)
// {
//     $vacationDate = $request->vacation_date;
//     $user = $request->user(); 
//     if ($user->role !== 'doctor' || !$user->doctor) {
//             return response()->json(['error' => 'not authorized'], 403);}
//     $id=$user->id;
//     $doctor = $user->doctor;
//     $name = $doctor->name;

//     //$name =$doctor->name;
//     $vaccation_number=$doctor->vaccation_number;
    
        
//     if($vaccation_number<1){
//             return response()->json(['message'=>'you finished your vaccations. 
//             if there is an amergency thing talk to the manger'],400);
//         }

//     // تحضير نص الإشعار
//     $messageText = "Doctor $name  asks for a vacation on $vacationDate
//     do you agree with it?
//     his vaccations number is $vaccation_number";

//     // إرسال الإشعار
//     /*
//     try {
//         $factory = (new Factory)->withServiceAccount(config('services.firebase.credentials'));
//         $messaging = $factory->createMessaging();
//         $notification = Notification::create('Vacation request', $messageText);
//         $message = CloudMessage::withTarget('topic', 'admin')
//             ->withNotification($notification)
//             ->withData([
//                 'sent_at' => now()->toIso8601String(), 
//                 'type' => 'vacation_request',
//             ]);

//         $messaging->send($message);*/
//         $users=User::where('role','admin')->get();
//         foreach($users as $user){
//         $notification=ModelsNotification::create([
//             'user_id'=>$user->id,
//             'title'=>'vacation_request',
//             'content'=>$messageText,
//             'is_read'=>false,
//             'date'=>$vacationDate,
//             'doctor_id'=>$id
            
//         ]);
//     }
//         return response()->json(['message' => 'your request has been sent']);
    
// }

// public function create_employee(usersRequest $request){
//     $user = $request->user(); 
//     if ($user->role !== 'admin') {
//             return response()->json(['error' => 'not authorized'], 403);
//         }
//     if ($user->role === 'admin'){
//         $role =$request->role;
//         $user=User::create([
//             'email'=>$request->email,
//             'password'=>$request->password,
//             'email_verified_at'=> now(),
//             'role'=>$request->role,
//         ]);
//         if($role=='doctor'){
//             $shift=$request->shift;
//             $doctor = Doctor::create([
//                 'department_id'=>$request->department_id,
//                 'user_id'=>$user->id,
//                 'shift'=>$shift,
//                 //'salary'=>$request->salary,
//                 'name'=>$request->name,
//                 'birth_date'=>$request->birth_date,
//                 'number'=>$request->number
//             ]);
//             foreach ($request->certificates as $certificateData) {
//         Certificate::create([
//             'doctor_id'=> $doctor->id,
//             'name' => $certificateData['name']
//         ]);
//     }
//     $appointmentService = new AppointmentService();
//                 $appointmentService->createAppointmentsForDoctor($doctor);
// }
//     if($role=='secretary'){
//             $shift=$request->shift;
//             $secretary = Secretary::create([
//                 'user_id'=>$user->id,
//                 'shift'=>$shift,
//                 'salary'=>$request->salary,
//                 'name'=>$request->name,
//                 'birth_date'=>$request->birth_date,
//                 'number'=>$request->number
//             ]);
//             foreach ($request->certificates as $certificateData) {
//         Certificate::create([
//             'secretary_id'=> $secretary->id,
//             'name' => $certificateData['name']
//         ]);
//     }}

                
                
//                 $password=$request->password;
//                 $user->notify(new SendEmployeesInvitation($password));
        
        
//         return response()->json(['message'=>'employee created successfuly'],201);
//     }
// }
    // public function get_all_employees(Request $request){
    //     $user = $request->user();
    //     if ($user->role !== 'admin') {
    //         return response()->json(['error' => 'not authorized'], 403);
    //     }
    //     $employees = User::whereIn('role', ['doctor', 'secretary'])
    //     ->select('id','email','email_verified_at','role','updated_at')
    //     ->paginate(10);
    // return response()->json([
    //     'employees' =>$employees->items(),
    //     'current_page' => $employees->currentPage(),
    //     'last_page' => $employees->lastPage(),
    //     'per_page' => $employees->perPage(),
    //     'total_records' => $employees->total(),
    //     'next_page_url' => $employees->nextPageUrl()
    // ],200);

    // }
    // public function get_all_doctors(Request $request){
    //     $user = $request->user();
    //     if ($user->role !== 'admin') {
    //         return response()->json(['error' => 'not authorized'], 403);}
            
    //         $doctors=Doctor::paginate(10);
    //         return response()->json([
    //     'doctors' =>$doctors->items(),
    //     'current_page' => $doctors->currentPage(),
    //     'last_page' => $doctors->lastPage(),
    //     'per_page' => $doctors->perPage(),
    //     'total_records' => $doctors->total(),
    //     'next_page_url' => $doctors->nextPageUrl()
    // ],200);

    //     }
        // public function search(SearchRequest $request){
        //     $user = $request->user();
        // if ($user->role !== 'admin') {
        //     return response()->json(['error' => 'not authorized'], 403);}
        //     $search=$request->search;
        //     if(strlen($search)>25){
        //         return response()->json(['message'=>'this is too long'],500);
        //     }
        //     $doctors=Doctor::where('name','like',$search.'%')->with(['user'=>function($query){
        //         $query->select('id','email','role');
        //     }])->get();
        //     $secretaries=Secretary::where('name','like',$search.'%')->with(['user'=>function($query){
        //         $query->select('id','email','role','email_verified_at');
        //     }])->get();
        //     $results=$doctors->merge($secretaries);
        //     $results->sortBy('name')->values();
        //     if($results->isEmpty())
        //         return response()->json(['message'=>'there is not any result'],404);
        //     return response()->json($results,200);
        // }
    //     public function delete_employee(UserRequest $request){
    //         $user = $request->user();
    //     if ($user->role !== 'admin') {
    //         return response()->json(['error' => 'not authorized'], 403);}
    //     $id=$request->user_id;
    //     $user1=User::find($id);
    //     User::destroy($id);
    //     $finalCount = $user->delete_counter + 1;
    // DeletionLog::create([
    //     'user_id' => $id, 
    //     'delete_count' => $finalCount,
    //     'role'=>$user1->role
    // ]);
    //     return response()->json(['message'=>'deleted successfully'],200);
    //     }
    //     public function clinicBalance(Request $request){
    //         $user = $request->user();
    //     if ($user->role !== 'admin') {
    //         return response()->json(['error' => 'not authorized'], 403);}
    //     $clinicBalance =Treatment::selectRaw('MONTH(created_at) as month, YEAR(created_at) as year, SUM(clinic_share) as total')
    // ->groupBy('year', 'month')
    // ->orderBy('year')
    // ->orderBy('month')
    // ->get();
        
    //     if($clinicBalance->isEmpty())
    //     return response()->json(['message'=>'you did not work this year'],200);
    // return response()->json(['Balance'=>$clinicBalance],200);
    // }
//     public function totalDoctors(Request $request)
// {
//     $user = $request->user();
//     if ($user->role !== 'admin') {
//         return response()->json(['error' => 'not authorized'], 403);
//     }

//     $count = Doctor::count();
//     return response()->json(['total_doctors' => $count], 200);
// }

// public function newDoctors(Request $request)
// {
//     $user = $request->user();
//     if ($user->role !== 'admin') {
//         return response()->json(['error' => 'not authorized'], 403);
//     }

//     $doctors = Doctor::where('created_at', '>=', now()->subDays(30))->get();
//     return response()->json(['new_doctors_count' => $doctors->count()], 200);
// }

// public function totalEmployees(Request $request)
// {
//     $user = $request->user();
//     if ($user->role !== 'admin') {
//         return response()->json(['error' => 'not authorized'], 403);
//     }

//     $count = User::whereIn('role', ['doctor', 'secretary'])->count();
//     return response()->json(['total_employees' => $count], 200);
// }

// // الموظفين الجدد (آخر 30 يوم)
// public function newEmployees(Request $request)
// {
//     $user = $request->user();
//     if ($user->role !== 'admin') {
//         return response()->json(['error' => 'not authorized'], 403);
//     }

//     $employees = User::whereIn('role', ['doctor', 'secretary'])
//                     ->where('created_at', '>=', now()->subDays(30))
//                     ->get();

//     return response()->json(['new_employees_count' => $employees->count()], 200);
// }

// public function totalPatients(Request $request)
// {
//     $user = $request->user();
//     if ($user->role !== 'admin') {
//         return response()->json(['error' => 'not authorized'], 403);
//     }

//     $count = User::where('role', 'patient')->count();

//     return response()->json(['total_patients' => $count], 200);
// }
/*
public function deleteEmployees (Request $request,$id)
{
    $user = $request->user();

    if ($user->role !== 'admin') {
        return response()->json(['error' => 'not authorized'], 403);
    }

    //$id = $request->user_id;
    $employee = User::findOrFail($id);

    
    

    return response()->json(['message' => 'Employee deleted successfully'], 200);
}*/

// public function getDeletedCounts(Request $request)
// {
//     $user = $request->user();

//     if ($user->role !== 'admin') {
//         return response()->json(['error' => 'not authorized'], 403);
//     }

    /*
    $doctorIds = User::where('role', 'doctor')->pluck('id');
    $secretaryIds = User::where('role', 'secretary')->pluck('id');
    */
    
//     $deletedDoctors = DeletionLog::where('role', 'doctor')->count();
//     $deletedSecretaries = DeletionLog::where('role','secretary')->count();

//     return response()->json([
//         'deleted_doctors_count' => $deletedDoctors,
//         'deleted_secretaries_count' => $deletedSecretaries,   
//         'total_deleted_employees' => $deletedDoctors + $deletedSecretaries
//     ],200); 
// }
    
                
}



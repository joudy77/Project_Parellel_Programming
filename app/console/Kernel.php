<?php

namespace App\Console;

use App\Models\Appointment;
use App\Models\Doctor;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Http\Controllers\DashBoardController;
use App\Services\AppointmentService;

class Kernel extends ConsoleKernel
{
    public function createAppointmentsForDoctor(Doctor $doctor)
{
    $shift = $doctor->shift;
    if($shift==='morning'){
    $start = Carbon::parse('9:00:00');
    $end = Carbon::parse('1:0:0');
    }
    if($shift==='evnning'){
    $start = Carbon::parse('1:00:00');
    $end = Carbon::parse('5:0:0');
    }
    $days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday'];

    foreach ($days as $dayName) {
        $dayDate = Carbon::now()->next($dayName);

        for ($time = $start->copy(); $time < $end; $time->addMinutes(30)) {
            Appointment::create([
                'doctor_id' => $doctor->id,
                'date' => $dayDate->toDateString(),
                'time' => $time->format('H:i'),
                'is_booked' => false,
                'patient_id' => null,
            ]);
        }
    }
}
    
    protected function schedule(Schedule $schedule)
    {
        $schedule->call(function () {
        $appointmentService = new AppointmentService();

        foreach (\App\Models\Doctor::all() as $doctor) {
            $available = \App\Models\Appointment::where('doctor_id', $doctor->id)
                ->where('is_booked', false)
                ->where('appointment_date', '>=', now()->toDateString())
                ->count();

            if ($available < 3) {
                $appointmentService->createAppointmentsForDoctor($doctor);
            }
        }
    })->daily();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
    
}

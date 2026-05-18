<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\Appointment;
use Carbon\Carbon;

class AppointmentService
{
    public function createAppointmentsForDoctor(Doctor $doctor)
{
    $shift = $doctor->shift;
    if($shift==='morning'){
    $start = Carbon::parse('9:00:00');
    $end = Carbon::parse('1:0:0');
    }
    elseif($shift==='evening'){
    $start = Carbon::parse('1:00:00');
    $end = Carbon::parse('5:0:0');
    }
    else {
        throw new \Exception("Invalid shift value: $shift");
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
}

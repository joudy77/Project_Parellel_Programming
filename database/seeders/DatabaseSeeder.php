<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // === إنشاء الأطباء ===
        $doctors = collect();
        for ($i = 1; $i <= 10; $i++) {
            $user = User::create([
                'name' => "Doctor $i",
                'email' => "doctor$i@example.com",
                'password' => Hash::make('password'),
                'role' => 'doctor',
                'email_verified_at' => now(),
            ]);

            $doctor = Doctor::create([
                'id' => $user->id, // العلاقة 1-1
                'name' => $user->name,
                'certificates' => "شهادة $i",
                'birth_date' => now()->subYears(30 + $i),
                'image' => "doctor$i.jpg",
                'work_days' => json_encode(['الأحد', 'الثلاثاء']),
                'sallary' => 5000 + ($i * 1000),
            ]);

            $doctors->push($doctor);
        }

        // === إنشاء المرضى ===
        $patients = collect();
        for ($i = 1; $i <= 30; $i++) {
            $user = User::create([
                'name' => "Patient $i",
                'email' => "patient$i@example.com",
                'password' => Hash::make('password'),
                'role' => 'patient',
                'email_verified_at' => now(),
            ]);

            $patient = Patient::create([
                'id' => $user->id,
                'name' => $user->name,
                'location' => "المدينة $i",
                'gender' => $i % 2 === 0 ? 'أنثى' : 'ذكر',
                'chronic diseases' => false,
                'Tuned' => true,
                'pressure' => false,
                'diabtes' => true,
                'anemia' => false,
                'iron deficiency' => false,
                'Previously exposed to operations' => false,
                'allergy' => false,
                'important medicine' => false,
                'birth_date' => now()->subYears(20 + $i),
            ]);

            $patients->push($patient);
        }

        // === إنشاء المواعيد (لا ندخل appointment_time بل يُحسب من الموديل) ===
        foreach ($doctors as $doctor) {
            foreach ($patients as $patient) {
                Appointment::create([
                    'doctor_id' => $doctor->id,
                    'patient_id' => $patient->id,
                    'clock' => now()->addHours(rand(8, 15))->format('H:i:s'),
                    'day' => rand(1, 28),
                    'month' => rand(1, 12),
                ]);
            }
        }
    }
}

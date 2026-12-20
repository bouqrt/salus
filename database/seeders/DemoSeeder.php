<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\User;
use App\Services\Calendar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        throw_unless(config('salus.demo') && DB::getDefaultConnection() === 'demo', 'Base démo requise');
        if (User::exists()) {
            throw_unless(User::count() === 1, 'Base démo non vide');

            return;
        }
        DB::transaction(function () {
            $patient = User::create(['name' => 'Nora El Idrissi', 'email' => 'patient@example.invalid', 'password' => Str::random(45)]);
            foreach (['Lina Alami', 'Rami Bennis', 'Amal Nouri', 'Ilyas Saadi', 'Maya Kadiri', 'Karim Zahir', 'Hana Tazi', 'Anas Rahmi', 'Salma Amri'] as $i => $name) {
                $doctor = Doctor::create([
                    'name' => $name, 'specialty' => ['Médecine générale', 'Dermatologie', 'Ophtalmologie', 'Pédiatrie'][$i % 4],
                    'city' => ['Rabat', 'Safi', 'Casablanca'][$i % 3], 'years_of_experience' => 4 + $i,
                    'consultation_price' => 200 + 25 * $i,
                    'available_days' => $i % 2 ? ['Mardi', 'Jeudi'] : ['Lundi', 'Mercredi', 'Vendredi'],
                ]);
                if ($i === 0) {
                    $date = app(Calendar::class)->slots($doctor, $patient->id)[12].':00';
                    $patient->appointments()->create(['doctor_id' => $doctor->id, 'appointment_date' => $date, 'active_slot' => $date, 'status' => 'confirmed']);
                } elseif ($i < 4) {
                    $patient->appointments()->create(['doctor_id' => $doctor->id, 'appointment_date' => now()->subWeeks($i)->setTime(10, 0), 'status' => $i === 2 ? 'cancelled' : 'confirmed']);
                }
            }
            foreach (['Fatigue', 'Yeux secs', 'Nez bouché'] as $i => $name) {
                $patient->symptoms()->create(['name' => $name, 'severity' => $i === 1 ? 'moderate' : 'mild', 'date_recorded' => today()->subDays($i * 3 + 1)]);
            }
        });
    }
}

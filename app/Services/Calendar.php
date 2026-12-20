<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Support\Carbon;

class Calendar
{
    public const HOURS = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'];

    public function slots(Doctor $doctor, int $patient): array
    {
        $today = now()->startOfDay();
        $occupied = Appointment::where('status', '!=', 'cancelled')
            ->whereBetween('appointment_date', [$today, $today->copy()->addDays(21)])
            ->where(fn ($q) => $q->where('doctor_id', $doctor->id)->orWhere('user_id', $patient))
            ->pluck('appointment_date')->mapWithKeys(fn ($date) => [Carbon::parse($date)->format('Y-m-d H:i') => true]);
        $slots = [];
        for ($offset = 0; $offset < 21; $offset++) {
            $day = $today->copy()->addDays($offset);
            if (! in_array($day->locale('fr')->isoFormat('dddd'), array_map('mb_strtolower', $doctor->available_days), true)) {
                continue;
            }
            foreach (self::HOURS as $time) {
                $slot = $day->toDateString().' '.$time;
                if (! isset($occupied[$slot]) && Carbon::parse($slot)->isFuture()) {
                    $slots[] = $slot;
                }
            }
        }

        return $slots;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Services\Calendar;
use App\Traits\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        return $this->successResponse($request->user()->appointments()->with('doctor')->orderBy('appointment_date')->get());
    }

    public function available(Request $request, Doctor $doctor, Calendar $calendar)
    {
        return $this->successResponse($calendar->slots($doctor, $request->user()->id));
    }

    public function store(Request $request, Calendar $calendar)
    {
        $fields = $request->validate([
            'doctor_id' => 'required|integer|exists:doctors,id',
            'appointment_date' => 'required|date|after:now',
            'notes' => 'nullable|string|max:1000',
        ]);
        $time = now()->parse($fields['appointment_date'])->setTimezone(config('app.timezone'));
        $slots = $calendar->slots(Doctor::findOrFail($fields['doctor_id']), $request->user()->id);
        if ($time->second || ! in_array($time->format('Y-m-d H:i'), $slots, true)) {
            return $this->errorResponse('Ce créneau est indisponible.', [], 409);
        }
        try {
            $fields['appointment_date'] = $fields['active_slot'] = $time->toDateTimeString();
            $fields['status'] = 'confirmed';

            return $this->successResponse($request->user()->appointments()->create($fields), 'Rendez-vous confirmé.', 201);
        } catch (UniqueConstraintViolationException) {
            return $this->errorResponse('Créneau déjà réservé.', [], 409);
        }
    }

    public function show(Request $request, $id)
    {
        return $this->successResponse($request->user()->appointments()->with('doctor')->findOrFail($id));
    }

    public function destroy(Request $request, $id)
    {
        $appointment = $request->user()->appointments()->findOrFail($id);
        $changed = $request->user()->appointments()->whereKey($appointment)
            ->where('appointment_date', '>', now())->where('status', '!=', 'cancelled')
            ->update(['status' => 'cancelled', 'active_slot' => null]);

        return $changed ? $this->successResponse(null, 'Rendez-vous annulé.') :
            $this->errorResponse('Ce rendez-vous ne peut plus être annulé.',[],409);
    }
}

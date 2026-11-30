<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Calendar;
use Illuminate\Support\Facades\Gate;


class AppointmentController extends Controller
{
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'calendar_id' => ['required', 'exists:calendars,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date_time' => ['required', 'date'],
            'end_date_time' => ['required', 'date', 'after:start_date_time'],
            'is_highlighted' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'in:scheduled,completed,cancelled'],
        ]);
        $calendar = Calendar::find($validatedData['calendar_id']);
        Gate::authorize('create', [Appointment::class, $calendar]);
        unset($validatedData['calendar_id']);

        $appointment = $calendar->appointments()->create($validatedData);
        $appointment->refresh();
        return response()->json(['appointment' => $appointment], 201);
    }
}

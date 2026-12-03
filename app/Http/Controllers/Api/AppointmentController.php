<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Calendar;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class AppointmentController extends Controller
{
    const DEFAULT_DURATION_MINUTES = 30;
    const OVERLAP_MARGIN_MINUTES = 60;

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'calendar_id' => ['required', 'exists:calendars,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date_time' => ['required', 'date'],
            'end_date_time' => ['nullable', 'date', 'after:start_date_time'],
            'is_highlighted' => ['sometimes', 'boolean'],
            'member_ids' => ['sometimes', 'array'],
            'member_ids.*' => ['integer', Rule::exists('members', 'id')->where('calendar_id', $request->input('calendar_id'))],
        ]);
        $calendar = Calendar::find($validatedData['calendar_id']);
        $memberIds = $validatedData['member_ids'] ?? [];

        if (empty($validatedData['end_date_time'])) 
            {
                $start = Carbon::parse($validatedData['start_date_time']);
                $validatedData['end_date_time'] = $start->addMinutes(self::DEFAULT_DURATION_MINUTES);
            }

        Gate::authorize('create', [Appointment::class, $calendar]);
        
        unset($validatedData['calendar_id'], $validatedData['member_ids']);

        $appointment = $calendar->appointments()->create($validatedData);
        $appointment->members()->sync($memberIds);
        $appointment->load('members');
        return response()->json(['appointment' => $appointment], 201);
    }

    public function index(Request $request)
    {
        $validatedData = $request->validate([
            'calendar_id' => ['required', 'exists:calendars,id'],
            'member_id' => ['sometimes', 'exists:members,id'],
            'start'=> ['sometimes', 'date_format:Y-m-d'],
            'end' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:start']
        ]);
        $calendar = Calendar::find($validatedData['calendar_id']);
        Gate::authorize('view', $calendar);
        $query = $calendar->appointments()->with('members');

        if ($request->filled('member_id')) 
        {
            $query->whereHas('members', function ($subQuery) use ($request) 
            {
                $subQuery->where('members.id', $request->member_id);
            });
        }

        if ($request->filled('start'))
        {
            $start = Carbon::parse($request->start)->startOfDay();
            $query->where('start_date_time', '>=', $start);
        }

        if($request->filled('end'))
        {
            $end = Carbon::parse($request->end)->endOfDay();
            $query->where('end_date_time', '<=', $end);
        }

        return response()->json($query->orderBy('start_date_time')->get());
    }

    public function overlaps(Request $request)
    {
        $validatedData = $request->validate([
            'calendar_id' => ['required', 'exists:calendars,id'],
            'start_date_time' => ['required', 'date'],
            'end_date_time' => ['nullable', 'date', 'after:start_date_time'],
            'appointment_id' => ['sometimes', 'exists:appointments,id'],
        ]);

        $calendar = Calendar::find($validatedData['calendar_id']);
        Gate::authorize('view', $calendar);

        $start = Carbon::parse($validatedData['start_date_time']);
        if (empty($validatedData['end_date_time'])) 
        {
            $end = $start->copy()->addMinutes(self::DEFAULT_DURATION_MINUTES);
        } 
        else 
        {
            $end = Carbon::parse($validatedData['end_date_time']);
        }
    
        $appointments = $calendar->appointments()
        ->with('members')
        ->where('start_date_time', '<', $end->copy()->addMinutes(self::OVERLAP_MARGIN_MINUTES))
        ->where('end_date_time', '>', $start->copy()->subMinutes(self::OVERLAP_MARGIN_MINUTES))
        ->orderBy('start_date_time')
        ->get();
 
        return response()->json($appointments);
    }

    public function next(Request $request)
    {
        $validatedData = $request->validate([
            'calendar_id' => ['required', 'exists:calendars,id'],
        ]);
        $calendar = Calendar::find($validatedData['calendar_id']);

        Gate::authorize('view', $calendar);
        $appointment = $calendar->appointments()
            ->with('members')
            ->where('start_date_time', '>=', now())
            ->orderBy('start_date_time')
            ->first();

        return response()->json(['appointment' => $appointment]);
    }

    public function show(Appointment $appointment)
    {
        Gate::authorize('view', $appointment);
        return response()->json($appointment->load('members'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        Gate::authorize('update', $appointment);
        $validatedData = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date_time' => ['required', 'date'],
            'end_date_time' => ['required', 'date', 'after:start_date_time'],
            'is_highlighted' => ['sometimes', 'boolean'],
            'member_ids' => ['sometimes', 'array'],
            'member_ids.*' => ['integer', Rule::exists('members', 'id')->where('calendar_id', $appointment->calendar_id),
            ],
        ]);

        if (isset($validatedData['member_ids'])) 
        {
            $appointment->members()->sync($validatedData['member_ids']);
        }

        unset($validatedData['member_ids']);

        $appointment->update($validatedData);
        $appointment->load('members');

        return response()->json(['appointment' => $appointment]);
    }

    public function destroy(Appointment $appointment)
    {
        Gate::authorize('delete', $appointment);
        $appointment->delete();
        return response()->noContent();
    }
}

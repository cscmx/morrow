<?php

use App\Models\Appointment;
use App\Models\Calendar;
use App\Models\User;
use Laravel\Passport\Passport;

it('returns 401 when checking overlaps without a token', function () 
{
    $calendar = Calendar::factory()->create();
    $query = http_build_query([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
    ]);
    $this->getJson('/api/appointments/overlaps?'.$query)->assertStatus(401);
});

it('returns 403 when a user tries to check the overlaps in the calendar of another user', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create();
    Passport::actingAs($user);

    $query = http_build_query([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
    ]);

    $this->getJson('/api/appointments/overlaps?'.$query)->assertStatus(403);
});

it('returns the appointments that overlap with the proposed dates for a new appointment', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $existingAppointment = Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ]);
    Passport::actingAs($user);

    $newAppointmentQuery = http_build_query([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:30:00',
        'end_date_time' => '2026-12-01 11:30:00',
    ]);

    $this->getJson('/api/appointments/overlaps?'.$newAppointmentQuery)
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $existingAppointment->id);
});

it('returns 422 when the data is missing', function () 
{
    $user = User::factory()->create();
    Passport::actingAs($user);

    $this->getJson('/api/appointments/overlaps')
        ->assertStatus(422)->assertJsonValidationErrors(['calendar_id', 'start_date_time']);
});

it('returns the appointments that are less than one hour apart from the new appointment proposed', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $existingAppointment = Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ]);
    Passport::actingAs($user);

    $newAppointmentQuery = http_build_query([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 11:30:00',
        'end_date_time' => '2026-12-01 12:00:00',
    ]);

    $this->getJson('/api/appointments/overlaps?'.$newAppointmentQuery)
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $existingAppointment->id);
});

it('does not return an appointment that is exactly one hour apart', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ]);
    Passport::actingAs($user);

    $oneHourApartQuery = http_build_query([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 12:00:00',
        'end_date_time' => '2026-12-01 12:30:00',
    ]);

    $this->getJson('/api/appointments/overlaps?'.$oneHourApartQuery)
        ->assertStatus(200)
        ->assertJsonCount(0);
});

it('does not return the appointments of another calendar', function () 
{
    $user = User::factory()->create();
    $myCalendar = Calendar::factory()->create(['user_id' => $user->id]);
    $otherCalendar = Calendar::factory()->create(['user_id' => $user->id]);
    Appointment::factory()->create([
        'calendar_id' => $otherCalendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ]);
    Passport::actingAs($user);

    $myCalendarQuery = http_build_query([
        'calendar_id' => $myCalendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ]);

    $this->getJson('/api/appointments/overlaps?'.$myCalendarQuery)
        ->assertStatus(200)
        ->assertJsonCount(0);
});
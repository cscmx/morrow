<?php

use App\Models\Appointment;
use App\Models\Calendar;
use App\Models\Member;
use App\Models\User;
use Laravel\Passport\Passport;

it('returns 401 when listing appointments without a token', function () 
{
    $calendar = Calendar::factory()->create();
    $this->getJson('/api/appointments?calendar_id='.$calendar->id)->assertStatus(401);
});

it('returns 403 when a user pretends to lists the appointments of the calendar of another user', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create();
    Passport::actingAs($user);

    $this->getJson('/api/appointments?calendar_id='.$calendar->id)->assertStatus(403);
});

it('returns only the appointments of the requested calendar', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $otherCalendar = Calendar::factory()->create(['user_id' => $user->id]);
    Appointment::factory()->count(2)->create(['calendar_id' => $calendar->id]);
    Appointment::factory()->create(['calendar_id' => $otherCalendar->id]);

    Passport::actingAs($user);

    $this->getJson('/api/appointments?calendar_id='.$calendar->id)
        ->assertStatus(200)
        ->assertJsonCount(2);
});

it('returns 422 when the calendar id is missing', function () 
{
    $user = User::factory()->create();
    Passport::actingAs($user);

    $this->getJson('/api/appointments')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['calendar_id']);
});

it('returns the appointments ordered by start date', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $laterAppointment = Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-20 10:00:00',
        'end_date_time' => '2026-12-20 11:00:00',
    ]);
    $earlierAppointment = Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ]);
    Passport::actingAs($user);

    $this->getJson('/api/appointments?calendar_id='.$calendar->id)
        ->assertStatus(200)
        ->assertJsonPath('0.id', $earlierAppointment->id)
        ->assertJsonPath('1.id', $laterAppointment->id);
});

it('filters the appointments by member', function () {
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $member = Member::factory()->create(['calendar_id' => $calendar->id]);
    $appointmentWithMember = Appointment::factory()->create(['calendar_id' => $calendar->id]);
    $appointmentWithMember->members()->attach($member->id);

    Appointment::factory()->create(['calendar_id' => $calendar->id]);
    Passport::actingAs($user);
    $query = http_build_query(['calendar_id' => $calendar->id, 'member_id' => $member->id]);

    $this->getJson('/api/appointments?'.$query)
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $appointmentWithMember->id);
});

it('filters the appointments by date range', function ()
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ]);
    $appointmentWithinRange = Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-10 10:00:00',
        'end_date_time' => '2026-12-10 11:00:00',
    ]);
    Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-20 10:00:00',
        'end_date_time' => '2026-12-20 11:00:00',
    ]);

    Passport::actingAs($user);

    $query = http_build_query([
        'calendar_id' => $calendar->id,
        'start' => '2026-12-05',
        'end' => '2026-12-15',
    ]);

    $this->getJson('/api/appointments?' . $query)
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $appointmentWithinRange->id);
});

it('includes the appointments of the last day of the range', function ()
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $lastDayAppointment = Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-15 23:00:00',
        'end_date_time' => '2026-12-15 23:30:00',
    ]);
    Passport::actingAs($user);

    $query = http_build_query([
        'calendar_id' => $calendar->id,
        'start' => '2026-12-15',
        'end' => '2026-12-15',
    ]);

    $this->getJson('/api/appointments?' . $query)
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $lastDayAppointment->id);
});
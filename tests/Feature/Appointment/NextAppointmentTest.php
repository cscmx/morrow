<?php

use App\Models\Appointment;
use App\Models\Calendar;
use App\Models\User;
use Carbon\Carbon;
use Laravel\Passport\Passport;

it('returns 401 when asking for the next appointment without a token', function () 
{
    $calendar = Calendar::factory()->create();

    $this->getJson('/api/appointments/next?calendar_id='.$calendar->id)
        ->assertStatus(401);
});

it('returns 403 when a user try to ask for the next appointment of the calendar of another user', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create();
    Passport::actingAs($user);

    $this->getJson('/api/appointments/next?calendar_id='.$calendar->id)
        ->assertStatus(403);
});

it('returns the next appointment and ignores the past ones', function () 
{
    $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);

    Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-11-30 10:00:00',
        'end_date_time' => '2026-11-30 11:00:00',
    ]);

    $next = Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 15:00:00',
        'end_date_time' => '2026-12-01 16:00:00',
    ]);

    Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-02 09:00:00',
        'end_date_time' => '2026-12-02 10:00:00',
    ]);

    Passport::actingAs($user);

    $this->getJson('/api/appointments/next?calendar_id='.$calendar->id)
        ->assertStatus(200)
        ->assertJsonPath('appointment.id', $next->id);

    $this->travelBack();
});

it('returns null when there are no upcoming appointments', function () 
{
    $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);

    Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-11-30 10:00:00',
        'end_date_time' => '2026-11-30 11:00:00',
    ]);
    Passport::actingAs($user);

    $this->getJson('/api/appointments/next?calendar_id='.$calendar->id)
        ->assertStatus(200)
        ->assertJsonPath('appointment', null);

    $this->travelBack();
});
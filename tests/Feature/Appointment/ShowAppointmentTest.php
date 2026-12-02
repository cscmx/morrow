<?php

use App\Models\Appointment;
use App\Models\Calendar;
use App\Models\Member;
use App\Models\User;
use Laravel\Passport\Passport;

it('returns 401 when showing an appointment without a token', function () 
{
    $appointment = Appointment::factory()->create();

    $this->getJson('/api/appointments/'.$appointment->id)->assertStatus(401);
});

it('returns 403 when a user shows an appointment of the calendar of another user', function () 
{
    $user = User::factory()->create();
    $appointment = Appointment::factory()->create();
    Passport::actingAs($user);

    $this->getJson('/api/appointments/'.$appointment->id)->assertStatus(403);
});

it('returns 200 when the owner shows an appointment with its members', function () 
{
    $owner = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $owner->id]);
    $member = Member::factory()->create(['calendar_id' => $calendar->id]);
    $appointment = Appointment::factory()->create(['calendar_id' => $calendar->id]);
    $appointment->members()->attach($member->id);
    Passport::actingAs($owner);

    $this->getJson('/api/appointments/'.$appointment->id)
        ->assertStatus(200)
        ->assertJsonPath('id', $appointment->id)
        ->assertJsonCount(1, 'members');
});

it('returns 404 when the appointment does not exist', function () 
{
    $user = User::factory()->create();
    Passport::actingAs($user);

    $this->getJson('/api/appointments/9999')->assertStatus(404);
});
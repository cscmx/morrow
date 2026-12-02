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
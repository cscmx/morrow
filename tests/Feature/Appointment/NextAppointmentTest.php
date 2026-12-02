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

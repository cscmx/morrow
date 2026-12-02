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

it('returns 403 when a user pretends to lists the appointments of the calendar of another user', function () {
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create();
    Passport::actingAs($user);

    $this->getJson('/api/appointments?calendar_id='.$calendar->id)->assertStatus(403);
});

it('returns only the appointments of the requested calendar', function () {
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

it('returns 422 when the calendar id is missing', function () {
    $user = User::factory()->create();
    Passport::actingAs($user);

    $this->getJson('/api/appointments')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['calendar_id']);
});
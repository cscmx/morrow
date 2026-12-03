<?php

use App\Models\Appointment;
use App\Models\Calendar;
use App\Models\User;
use Laravel\Passport\Passport;

it('returns 401 when deleting an appointment without a token', function () 
{
    $appointment = Appointment::factory()->create();
    $this->deleteJson('/api/appointments/'.$appointment->id)->assertStatus(401);
});

it('returns 403 when a user intents to delete an appointment of the calendar of another user', function () 
{
    $user = User::factory()->create();
    $appointment = Appointment::factory()->create();
    Passport::actingAs($user);

    $this->deleteJson('/api/appointments/'.$appointment->id)->assertStatus(403);
});

it('returns 204 when the owner deletes an appointment', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $appointment = Appointment::factory()->create(['calendar_id' => $calendar->id]);
    Passport::actingAs($user);

    $this->deleteJson('/api/appointments/'.$appointment->id)->assertStatus(204);
    $this->assertDatabaseMissing('appointments', ['id' => $appointment->id]);
});

it('returns 404 when deleting an appointment that does not exist', function () 
{
    $user = User::factory()->create();
    Passport::actingAs($user);

    $this->deleteJson('/api/appointments/9999')->assertStatus(404);
});
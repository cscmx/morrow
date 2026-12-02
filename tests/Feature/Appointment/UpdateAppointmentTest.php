<?php

use App\Models\Appointment;
use App\Models\Calendar;
use App\Models\Member;
use App\Models\User;
use Laravel\Passport\Passport;

it('returns 401 when updating an appointment without a token', function () 
{
    $appointment = Appointment::factory()->create();

    $this->putJson('/api/appointments/' . $appointment->id, [
        'title' => 'New title',
        'start_date_time' => '2026-12-02 09:00:00',
        'end_date_time' => '2026-12-02 10:00:00',
    ])->assertStatus(401);
});

it('returns 403 when a user updates an appointment in a calendar where is not authorized', function () 
{
    $user = User::factory()->create();
    $appointment = Appointment::factory()->create();
    Passport::actingAs($user);

    $this->putJson('/api/appointments/'.$appointment->id, [
        'title' => 'New title',
        'start_date_time' => '2026-12-02 09:00:00',
        'end_date_time' => '2026-12-02 10:00:00',
    ])->assertStatus(403);
});
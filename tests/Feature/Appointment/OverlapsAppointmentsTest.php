<?php

use App\Models\Appointment;
use App\Models\Calendar;
use App\Models\User;
use Laravel\Passport\Passport;

it('returns 401 when checking overlaps without a token', function () {
    $calendar = Calendar::factory()->create();
    $query = http_build_query([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
    ]);
    $this->getJson('/api/appointments/overlaps?'.$query)->assertStatus(401);
});

it('returns 403 when a user tries to check the overlaps in the calendar of another user', function () {
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create();
    Passport::actingAs($user);

    $query = http_build_query([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
    ]);

    $this->getJson('/api/appointments/overlaps?'.$query)->assertStatus(403);
});
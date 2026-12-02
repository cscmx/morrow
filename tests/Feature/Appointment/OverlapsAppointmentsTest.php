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

it('returns the appointments that overlap the proposed time', function () {
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $existing = Appointment::factory()->create([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ]);
    Passport::actingAs($user);
    
    $query = http_build_query([
        'calendar_id' => $calendar->id,
        'start_date_time' => '2026-12-01 10:30:00',
        'end_date_time' => '2026-12-01 11:30:00',
    ]);

    $this->getJson('/api/appointments/overlaps?' . $query)
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $existing->id);
});
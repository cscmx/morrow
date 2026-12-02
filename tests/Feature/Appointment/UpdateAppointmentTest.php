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

it('returns 200 when the owner updates an appointment', function () 
{
    $owner = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $owner->id]);
    $appointment = Appointment::factory()->create(['calendar_id' => $calendar->id]);
    Passport::actingAs($owner);

    $this->putJson('/api/appointments/'.$appointment->id, [
        'title' => 'New title',
        'start_date_time' => '2026-12-02 09:00:00',
        'end_date_time' => '2026-12-02 10:00:00',
        'is_highlighted' => true,
    ])->assertStatus(200);

    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'title' => 'New title',
        'start_date_time' => '2026-12-02 09:00:00',
        'is_highlighted' => true,
    ]);
});

it('returns 422 when updating an appointment with the end before the start', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $appointment = Appointment::factory()->create(['calendar_id' => $calendar->id]);
    Passport::actingAs($user);

    $this->putJson('/api/appointments/'.$appointment->id, [
        'title' => 'New title',
        'start_date_time' => '2026-12-02 10:00:00',
        'end_date_time' => '2026-12-02 09:00:00',
    ])->assertStatus(422)
    ->assertJsonValidationErrors(['end_date_time']);
});

it('replaces the members of the appointment', function () 
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $oldMember = Member::factory()->create(['calendar_id' => $calendar->id]);
    $newMember = Member::factory()->create(['calendar_id' => $calendar->id]);
    $appointment = Appointment::factory()->create(['calendar_id' => $calendar->id]);
    $appointment->members()->attach($oldMember->id);

    Passport::actingAs($user);

    $this->putJson('/api/appointments/'.$appointment->id, [
        'title' => 'New title',
        'start_date_time' => '2026-12-02 09:00:00',
        'end_date_time' => '2026-12-02 10:00:00',
        'member_ids' => [$newMember->id],
    ])->assertStatus(200);

    $this->assertDatabaseHas('appointment_member', [
        'appointment_id' => $appointment->id,
        'member_id' => $newMember->id,
    ]);
    $this->assertDatabaseMissing('appointment_member', [
        'appointment_id' => $appointment->id,
        'member_id' => $oldMember->id,
    ]);
});

it('returns 404 when updating an appointment that does not exist', function () 
{
    $user = User::factory()->create();
    Passport::actingAs($user);

    $this->putJson('/api/appointments/9999', [
        'title' => 'New title',
        'start_date_time' => '2026-12-02 09:00:00',
        'end_date_time' => '2026-12-02 10:00:00',
    ])->assertStatus(404);
});
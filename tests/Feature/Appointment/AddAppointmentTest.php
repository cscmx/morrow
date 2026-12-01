<?php

use App\Models\Calendar;
use App\Models\Member;
use App\Models\User;
use Laravel\Passport\Passport;

it('returns 401 when adding an appointment without a token', function() 
{
    $calendar = Calendar::factory()->create();
    $this->postJson('api/appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'School meeting',
        'start_date_time' => '2026-12-01 10:00',
        'end_date_time' => '2026-12-01 12:00'
    ])->assertStatus(401);
});

it('returns 403 when an intruder creates an appointment in a non-invited calendar', function()
{
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $calendar = Calendar::factory()->for($owner)->create();
    Passport::actingAs($intruder);

    $this->postJson('/api/appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'School meeting',
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ])->assertStatus(403);
    $this->assertDatabaseMissing('appointments', ['title' => 'School meeting']);
});

it('returns 201 when the owner creates an appointment', function () 
{
    $owner = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $owner->id]);
    Passport::actingAs($owner);

    $this->postJson('/api/appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'Doctor',
        'description' => 'Annual check-up',
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
        'is_highlighted' => true
    ])->assertStatus(201);

    $this->assertDatabaseHas('appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'Doctor',
        'start_date_time' => '2026-12-01 10:00:00',
        'is_highlighted' => true
    ]);
});

it('returns 422 when creating an appointment without data', function () {
    $owner = User::factory()->create();
    Passport::actingAs($owner);

    $this->postJson('/api/appointments', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['calendar_id', 'title', 'start_date_time']);
});

it('returns 422 when the end is before the start', function () {
    $owner = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $owner->id]);
    Passport::actingAs($owner);

    $this->postJson('/api/appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'Doctor',
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 09:00:00',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['end_date_time']);
});

it('uses the default value of highlight when is not chosen by user', function () {
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    Passport::actingAs($user);

    $this->postJson('/api/appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'Dentist',
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
    ])->assertStatus(201);

    $this->assertDatabaseHas('appointments', [
        'title' => 'Dentist',
        'is_highlighted' => false,
    ]);
});

it('assigns a member to a calendar', function()
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $member1 = Member::factory()->create(['calendar_id' => $calendar->id]);
    $member2 = Member::factory()->create(['calendar_id' => $calendar->id]);
    Passport::actingAs($user);

    $this->postJson('/api/appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'School meeting',
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
        'member_ids' => [$member1->id, $member2->id],
    ])->assertStatus(201)
    ->assertJsonCount(2, 'appointment.members');

    $this->assertDatabaseHas('appointment_member', ['member_id' => $member1->id]);
    $this->assertDatabaseHas('appointment_member', ['member_id' => $member2->id]);

});

it('returns 422 when a member belongs to another calendar', function () {
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    $foreignMember = Member::factory()->create();

    Passport::actingAs($user);

    $this->postJson('/api/appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'Doctor',
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => '2026-12-01 11:00:00',
        'member_ids' => [$foreignMember->id],
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['member_ids.0']);
});

it('sets default time of 30min for appointments without end_date_time', function()
{
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    Passport::actingAs($user);

    $this->postJson('/api/appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'Videocall with Julio and Lidia',
        'start_date_time' => '2026-12-01 10:00:00',
    ])->assertStatus(201);

    $this->assertDatabaseHas('appointments', [
        'title' => 'Videocall with Julio and Lidia',
        'end_date_time' => '2026-12-01 10:30:00',
    ]);
});

it('sets the default end when the end is null', function () {
    $user = User::factory()->create();
    $calendar = Calendar::factory()->create(['user_id' => $user->id]);
    Passport::actingAs($user);

    $this->postJson('/api/appointments', [
        'calendar_id' => $calendar->id,
        'title' => 'Call with Ana',
        'start_date_time' => '2026-12-01 10:00:00',
        'end_date_time' => null,
    ])->assertStatus(201);

    $this->assertDatabaseHas('appointments', [
        'title' => 'Call with Ana',
        'end_date_time' => '2026-12-01 10:30:00',
    ]);
});
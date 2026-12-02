<?php

use App\Models\Appointment;
use App\Models\Calendar;
use App\Models\User;
use Carbon\Carbon;
use Laravel\Passport\Passport;

it('returns 401 when asking for the next appointment without a token', function () 
{
    $calendar = Calendar::factory()->create();

    $this->getJson('/api/appointments/next?calendar_id=' . $calendar->id)
        ->assertStatus(401);
});
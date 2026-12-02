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


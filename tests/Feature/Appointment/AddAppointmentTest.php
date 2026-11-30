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
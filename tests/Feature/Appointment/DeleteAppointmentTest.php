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

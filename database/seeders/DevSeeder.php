<?php

namespace Database\Seeders;

use App\Models\Calendar;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Appointment;

class DevSeeder extends Seeder
{
    public function run(): void
    {
        $ana = User::firstOrCreate(
            ['email' => 'ana@example.com'],
            ['name' => 'Ana', 'password' => Hash::make('password123')]
        );
        $ana->assignRole('user');

        $mateo = User::firstOrCreate(
            ['email' => 'mateo@example.com'],
            ['name' => 'Mateo', 'password' => Hash::make('password123')]
        );
        $mateo->assignRole('user');

        $calendar = Calendar::firstOrCreate(
            ['user_id' => $ana->id, 'name' => 'Family'],
            ['color' => '#ecfccb']
        );

        $lidia = Member::firstOrCreate(
            ['calendar_id' => $calendar->id, 'name' => 'Lidia'],
            [
                'date_of_birth' => '1990-05-12',
                'category' => 'person',
                'color' => '#a5b4fc',
            ]
        );

        $julio = Member::firstOrCreate(
            ['calendar_id' => $calendar->id, 'name' => 'Julio'],
            [
                'date_of_birth' => '1988-11-03',
                'category' => 'person',
                'color' => '#fda4af',
            ]
        );

        $dentist = Appointment::firstOrCreate([
            "calendar_id" => $calendar->id,
            "title" => "Dentist",
            "start_date_time" => "2026-12-18 12:00:00",
        ],
        [
            "description" => "Annual check-up",
            "end_date_time" => "2026-12-18 13:00:00",
            "is_highlighted" => false,
        ]);
        $dentist->members()->sync([$lidia->id]);

        $schoolMeeting = Appointment::firstOrCreate([
            "calendar_id" => $calendar->id,
            "title" => "School meeting",
            "start_date_time" => "2026-12-18 11:30:00",
        ],
        [
            "description" => "School meeting with Julio's teacher",  
            "end_date_time" => "2026-12-18 12:30:00",
            "is_highlighted" => true,
        ]);
        $schoolMeeting->members()->sync([$julio->id]);

        $birthdayParty = Appointment::firstOrCreate([
            "calendar_id" => $calendar->id,
            "title" => "Birthday Party",
            "start_date_time" => "2027-01-12 10:00:00",
        ],
        [
            "description" => "Grandma's birthday party",  
            "end_date_time" => "2027-01-12 14:00:00",
            "is_highlighted" => true,
        ]);
        $birthdayParty->members()->sync([$lidia->id, $julio->id]);

    }
}
<?php

namespace Database\Seeders;

use App\Models\Calendar;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DevSeeder extends Seeder
{
    public function run(): void
    {
        $ana = User::firstOrCreate(
            ['email' => 'ana@example.com'],
            ['name' => 'Ana', 'password' => Hash::make('password123')]
        );

        User::firstOrCreate(
            ['email' => 'mateo@example.com'],
            ['name' => 'Mateo', 'password' => Hash::make('password123')]
        );

        $calendar = Calendar::firstOrCreate(
            ['user_id' => $ana->id, 'name' => 'Family'],
            ['color' => '#ecfccb']
        );

        Member::firstOrCreate(
            ['calendar_id' => $calendar->id, 'name' => 'Lidia'],
            [
                'date_of_birth' => '1990-05-12',
                'category' => 'person',
                'color' => '#a5b4fc',
            ]
        );

        Member::firstOrCreate(
            ['calendar_id' => $calendar->id, 'name' => 'Julio'],
            [
                'date_of_birth' => '1988-11-03',
                'category' => 'person',
                'color' => '#fda4af',
            ]
        );
    }
}
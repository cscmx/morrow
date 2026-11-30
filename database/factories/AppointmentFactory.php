<?php

namespace Database\Factories;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Calendar;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('now', '+1 month');

        return [
            'calendar_id' => Calendar::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'start_date_time' => $start,
            'end_date_time' => (clone $start)->modify('+1 hour'),
            'is_highlighted' => false,
            'status' => 'scheduled',
        ];
    }
}

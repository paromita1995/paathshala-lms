<?php

namespace Database\Factories;

use App\Enums\LiveClassStatus;
use App\Models\Course;
use App\Models\LiveClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LiveClass> */
class LiveClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'instructor_id' => fn (array $attributes) => Course::find($attributes['course_id'])->instructor_id,
            'title' => fake()->sentence(3),
            'provider' => 'mock',
            'provider_room_id' => 'mock_'.fake()->unique()->uuid(),
            'status' => LiveClassStatus::Scheduled,
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
        ];
    }

    /** A one-hour class that started now. */
    public function live(): static
    {
        return $this->state([
            'status' => LiveClassStatus::Live,
            'starts_at' => now(),
            'ends_at' => now()->addHour(),
            'actual_started_at' => now(),
        ]);
    }
}

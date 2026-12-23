<?php

namespace Database\Factories;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('CRS-####'),
            'title' => fake()->sentence(3),
            'status' => CourseStatus::Active,
            'instructor_id' => User::factory()->instructor(),
        ];
    }
}

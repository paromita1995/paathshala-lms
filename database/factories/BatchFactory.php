<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Batch> */
class BatchFactory extends Factory
{
    public function definition(): array
    {
        return ['course_id' => Course::factory(), 'name' => fake()->unique()->bothify('Batch ??##')];
    }
}

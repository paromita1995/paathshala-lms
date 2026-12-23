<?php

namespace Database\Factories;

use App\Enums\EnrolmentStatus;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Enrolment> */
class EnrolmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => User::factory(),
            'course_id' => Course::factory(),
            'batch_id' => null,
            'status' => EnrolmentStatus::Active,
            'enrolled_at' => now(),
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\CourseStatus;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('courses')->ignore($this->route('course'))],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(CourseStatus::class)],
            'instructor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', Role::Instructor->value)->where('is_active', true)],
        ];
    }

    public function attributes(): array
    {
        return ['instructor_id' => 'instructor'];
    }
}

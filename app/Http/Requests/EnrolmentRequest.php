<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrolmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', Role::Student->value)],
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')],
            'batch_id' => ['nullable', 'integer', Rule::exists('batches', 'id')->where('course_id', $this->integer('course_id'))],
        ];
    }

    public function messages(): array
    {
        return ['batch_id.exists' => 'Choose a batch that belongs to the selected course.'];
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $batch = $this->route('batch');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('batches')
                ->where('course_id', $batch?->course_id ?? $this->route('course')->id)->ignore($batch)],
            'instructor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', Role::Instructor->value)->where('is_active', true)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['instructor_id' => 'instructor', 'starts_on' => 'start date', 'ends_on' => 'end date'];
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AttendanceOverrideRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manage', $this->route('attendance')->liveClass);
    }

    public function rules(): array
    {
        return [
            // Empty removes the correction and shows the measured status again.
            'status' => ['nullable', Rule::enum(AttendanceStatus::class)->except(AttendanceStatus::Unverified)],
            'note' => ['nullable', 'string', 'max:255', 'required_with:status'],
        ];
    }

    public function messages(): array
    {
        return ['note.required_with' => 'Give a reason for the correction.'];
    }
}

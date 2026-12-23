<?php

namespace App\Http\Requests;

use App\Enums\EnrolmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrolmentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(EnrolmentStatus::class)],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}

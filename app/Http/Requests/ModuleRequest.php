<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageContent', $this->route('course') ?? $this->route('module')->course);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'integer', 'min:1', 'max:999'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RecordingRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manage', $this->route('liveClass'));
    }

    public function rules(): array
    {
        return ['recording_url' => ['nullable', 'url:http,https', 'max:2048']];
    }
}

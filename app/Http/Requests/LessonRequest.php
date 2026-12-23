<?php

namespace App\Http\Requests;

use App\Enums\LessonType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $module = $this->route('module') ?? $this->route('lesson')->module;

        return $this->user()->can('manageContent', $module->course);
    }

    public function rules(): array
    {
        $hasFile = (bool) $this->route('lesson')?->file_path;

        return [
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(LessonType::class)],
            'body' => ['nullable', 'string', 'max:50000', 'required_if:type,text'],
            // Only http(s): a javascript: link would run in the student's browser.
            'external_url' => ['nullable', 'required_if:type,video', 'url:http,https', 'max:2048'],
            'file' => [
                'nullable', Rule::requiredIf($this->input('type') === LessonType::File->value && ! $hasFile), 'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,zip,png,jpg,jpeg', 'max:'.config('lms.max_upload_kb'),
            ],
            'position' => ['nullable', 'integer', 'min:1', 'max:999'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required_if' => 'Write the text of the lesson.',
            'external_url.required_if' => 'Add the link to the video or resource.',
            'file.required' => 'Choose a file for students to download.',
        ];
    }
}

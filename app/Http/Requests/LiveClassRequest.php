<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Live\ProviderRegistry;
use App\Models\Course;
use App\Support\Time;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LiveClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('scheduleClass', $this->course());
    }

    public function course(): Course
    {
        return $this->route('course') ?? $this->route('liveClass')->course;
    }

    protected function prepareForValidation(): void
    {
        // Instructors schedule their own classes; only an administrator picks someone else.
        if ($this->user()->isInstructor() && ! $this->course()->isLedBy($this->user())) {
            $this->merge(['instructor_id' => $this->user()->id]);
        } elseif ($this->user()->isInstructor() && ! $this->filled('instructor_id')) {
            $this->merge(['instructor_id' => $this->user()->id]);
        }
        if (! $this->route('liveClass') && ! $this->filled('provider')) {
            $this->merge(['provider' => config('lms.live.default_provider')]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'batch_id' => ['nullable', 'integer', Rule::exists('batches', 'id')->where('course_id', $this->course()->id)],
            'instructor_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', Role::Instructor->value)->where('is_active', true)],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            // The room already exists at the vendor, so the provider cannot be changed later.
            'provider' => $this->route('liveClass') ? ['prohibited'] : ['required', Rule::in(app(ProviderRegistry::class)->keys())],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['starts_at', 'ends_at'])) {
                return;
            }
            $start = Time::parse($this->input('starts_at'));
            $end = Time::parse($this->input('ends_at'));

            if ($start->isPast()) {
                $validator->errors()->add('starts_at', 'The class must start in the future.');
            }
            if ($end->lte($start)) {
                $validator->errors()->add('ends_at', 'The class must end after it starts.');
            } elseif ($start->diffInHours($end) > 8) {
                $validator->errors()->add('ends_at', 'A class can be at most 8 hours long.');
            }
        }];
    }

    /** @return array<string, mixed> validated input with both times in UTC */
    public function classData(): array
    {
        return [
            ...$this->validated(),
            'batch_id' => $this->validated('batch_id'),
            'starts_at' => Time::parse($this->validated('starts_at')),
            'ends_at' => Time::parse($this->validated('ends_at')),
        ];
    }

    public function attributes(): array
    {
        return ['instructor_id' => 'instructor', 'batch_id' => 'batch', 'starts_at' => 'start time', 'ends_at' => 'end time'];
    }
}

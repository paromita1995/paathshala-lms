<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $account = $this->route('user');
        $isSelf = $account?->is($this->user());

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($account)],
            // The role is fixed after creation: enrolments and assignments depend on it.
            'role' => $account ? ['prohibited'] : ['required', Rule::enum(Role::class)],
            'timezone' => ['required', 'timezone:all'],
            'password' => [$account ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['sometimes', 'boolean', ...($isSelf ? ['accepted'] : [])],
        ];
    }

    public function messages(): array
    {
        return ['is_active.accepted' => 'You cannot deactivate your own account.'];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /** One message for every failure, so the form does not reveal which accounts exist. */
    public function authenticatedUser(): User
    {
        $user = User::firstWhere('email', $this->validated('email'));

        // Checking a dummy hash keeps the response time similar for unknown addresses.
        $hash = $user?->password ?? '$2y$12$'.str_repeat('a', 53);
        $matches = password_verify($this->validated('password'), $hash);

        if (! $user || ! $matches || ! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        if (Hash::needsRehash($user->password)) {
            $user->update(['password' => $this->validated('password')]);
        }

        return $user;
    }
}

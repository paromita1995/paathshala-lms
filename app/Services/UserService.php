<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserService
{
    /** @param array{q?: string|null, role?: string|null} $filters */
    public function search(array $filters): LengthAwarePaginator
    {
        return User::query()
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereAny(['name', 'email'], 'like', "%$term%"))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->orderBy('name')->paginate(15)->withQueryString();
    }

    /** @param array<string, mixed> $data validated input */
    public function save(array $data, ?User $user = null): User
    {
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user ??= new User;
        $user->fill($data)->save();

        // Whoever used the account before must not stay signed in through an old token.
        if ($user->wasChanged(['password']) || ! ($user->is_active ?? true)) {
            $user->tokens()->delete();
        }

        return $user;
    }
}

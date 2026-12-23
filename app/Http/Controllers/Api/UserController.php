<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(Request $request, UserService $users): AnonymousResourceCollection
    {
        return UserResource::collection($users->search(
            $request->validate(['q' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', 'string']])
        ));
    }

    public function store(UserRequest $request, UserService $users): UserResource
    {
        return new UserResource($users->save($request->validated())->refresh());
    }

    public function update(UserRequest $request, User $user, UserService $users): UserResource
    {
        return new UserResource($users->save($request->validated(), $user));
    }
}

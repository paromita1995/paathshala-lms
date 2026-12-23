<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): View
    {
        return view('users.index', ['users' => $this->users->search($request->only('q', 'role'))]);
    }

    public function create(): View
    {
        return view('users.form', ['account' => new User(['timezone' => config('lms.default_timezone'), 'is_active' => true])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->users->save($request->validated());

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user): View
    {
        return view('users.form', ['account' => $user]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->users->save($request->validated(), $user);

        return redirect()->route('users.index')->with('success', 'User saved.');
    }
}

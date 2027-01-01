<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\AccountRequest;
use App\Http\Requests\EditAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Users', [
            'users' => User::orderBy('name')->get()->map(fn (User $user) => [
                ...$user->only(['id', 'name', 'email', 'steam_id', 'role']),
                'has_password' => $user->password !== null,
            ]),
        ]);
    }

    public function store(AccountRequest $request): RedirectResponse
    {
        User::create([...$request->validated(), 'role' => Role::Admin]);

        return to_route('users.index');
    }

    /** A new password also logs the person out everywhere. */
    public function update(EditAccountRequest $request, User $user): RedirectResponse
    {
        $user->update($request->changes());

        return to_route('users.index');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        // Nobody can lock everyone out of the panel.
        abort_if($user->role === Role::Owner || $user->is($request->user()), 403);
        $user->delete();

        return to_route('users.index');
    }
}

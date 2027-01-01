<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\AccountRequest;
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
            'users' => User::orderBy('name')->get(['id', 'name', 'email', 'steam_id', 'role']),
        ]);
    }

    public function store(AccountRequest $request): RedirectResponse
    {
        User::create([...$request->validated(), 'role' => Role::Admin]);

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

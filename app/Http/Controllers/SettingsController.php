<?php

namespace App\Http\Controllers;

use App\Models\CheatEvent;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Each administrator has their own. */
class SettingsController extends Controller
{
    public function edit(#[CurrentUser] User $user): Response
    {
        return Inertia::render('Settings', [
            'received' => CheatEvent::toBase()->groupBy('cheat')->orderBy('cheat')
                ->selectRaw('cheat, count(*) as times')->pluck('times', 'cheat'),
            'hidden' => $user->hidden_cheats ?? [],
        ]);
    }

    public function update(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        // Any code is fine: a newer plugin can send cheats that this panel does not know.
        $user->update($request->validate([
            'hidden_cheats' => ['present', 'array', 'list', 'max:50'],
            'hidden_cheats.*' => ['string', 'max:40', 'distinct', 'encoding:UTF-8'],
        ]));

        return to_route('settings.edit');
    }
}

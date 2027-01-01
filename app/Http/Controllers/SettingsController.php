<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\CheatEvent;
use App\Models\PanelSettings;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The ones of each administrator. Those of the whole panel are in PanelSettingsController. */
class SettingsController extends Controller
{
    public function edit(#[CurrentUser] User $user): Response
    {
        return Inertia::render('Settings', [
            'received' => CheatEvent::toBase()->groupBy('cheat')->orderBy('cheat')
                ->selectRaw('cheat, count(*) as times')->pluck('times', 'cheat'),
            'hidden' => $user->hidden_cheats ?? [],
            'review' => $user->only(['review_days', 'review_min']),
            'panel' => $user->role === Role::Owner ? $this->panel() : null,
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

    public function review(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->update($request->validate([
            'review_days' => ['required', 'integer', Rule::in([3, 7, 14, 30, 90])],
            'review_min' => ['required', 'integer', Rule::in([1, 2, 3, 5, 10])],
        ]));

        return to_route('settings.edit');
    }

    /**
     * @return array<string, mixed>
     */
    private function panel(): array
    {
        $settings = PanelSettings::current();

        return [
            'discord_style' => $settings->discord_style ?? PanelSettings::DISCORD_STYLE,
            'demo_url' => $settings->demo_url,
            'keep_ip_days' => $settings->keep_ip_days,
            'keep_event_days' => $settings->keep_event_days,
        ];
    }
}

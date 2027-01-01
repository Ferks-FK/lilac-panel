<?php

namespace App\Http\Controllers;

use App\Models\PanelSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** What changes the panel for everyone. Only the owner gets here. */
class PanelSettingsController extends Controller
{
    public function demos(Request $request): RedirectResponse
    {
        return $this->save($request->validate([
            // {match} comes after the site, or a game server could choose which site opens.
            'demo_url' => ['nullable', 'string', 'max:255', 'regex:~\Ahttps?://[^/?#{}\s]+/\S*\{match\}\S*\z~i'],
        ], [
            'demo_url.regex' => __('Write the whole address, with {match} where the MatchID goes.'),
        ]));
    }

    public function discord(Request $request): RedirectResponse
    {
        $color = ['required', 'string', 'regex:/\A#[0-9a-f]{6}\z/i'];

        return $this->save(['discord_style' => $request->validate([
            'banned' => $color,
            'kicked' => $color,
            'detected' => $color,
            'hide' => ['present', 'array', 'list'],
            'hide.*' => ['string', 'distinct', Rule::in(['steamid', 'evidence', 'context', 'punishment', 'map', 'address', 'match_id'])],
        ])]);
    }

    public function keep(Request $request): RedirectResponse
    {
        $days = ['present', 'nullable', 'integer', Rule::in([30, 90, 180, 365, 730])];
        $answer = $this->save($request->validate(['keep_ip_days' => $days, 'keep_event_days' => $days]));
        PanelSettings::current()->clean();

        return $answer;
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function save(array $changes): RedirectResponse
    {
        PanelSettings::current()->fill($changes)->save();

        return to_route('settings.edit');
    }
}

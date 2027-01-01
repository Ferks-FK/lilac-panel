<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheatEvent;
use App\Models\PanelSettings;
use App\Models\Player;
use App\Models\Server;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Receives what Lilac finds. The format is in docs/panel-api.md of Lilac. */
class EventController extends Controller
{
    private const MAX_BYTES = 16384;

    public function ping(Server $server): JsonResponse
    {
        return response()->json(['server' => $server->name, 'discord' => PanelSettings::current()->discord_style]);
    }

    public function store(Request $request, Server $server): JsonResponse
    {
        abort_if(strlen($request->getContent()) > self::MAX_BYTES, 422, 'The event is too big.');

        // Unknown actions, cheats and evidence are fine: the plugin can be newer than the panel.
        $data = $request->validate([
            'id' => ['required', 'string', 'max:64'],
            'time' => ['required', 'integer', 'between:0,4102444800'],
            'action' => ['required', 'string', 'max:20'],
            'cheat' => ['required', 'string', 'max:40'],
            'detection' => ['nullable', 'integer', 'between:0,4294967295'],
            'ban_minutes' => ['nullable', 'integer', 'between:0,4294967295'],
            'player' => ['required', 'array'],
            'player.steamid' => ['nullable', 'string', 'regex:/^76561\d{12}\z/'],
            'player.name' => ['nullable', 'string', 'max:128'],
            'player.ip' => ['nullable', 'ip'],
            'connection' => ['nullable', 'array'],
            'game' => ['nullable', 'string', 'max:32'],
            'map' => ['nullable', 'string', 'max:128'],
            'match_id' => ['nullable', 'string', 'max:64'],
            'demo_tick' => ['nullable', 'integer', 'between:0,4294967295'],
            'lilac' => ['nullable', 'string', 'max:32'],
            'evidence' => ['nullable', 'array'],
        ]);

        $event = CheatEvent::firstOrCreate(
            ['server_id' => $server->id, 'event_id' => $data['id']],
            fn () => [
                'player_id' => $this->player($data['player'])?->id,
                'player_name' => $data['player']['name'] ?? null,
                'ip' => $data['player']['ip'] ?? null,
                'occurred_at' => Carbon::createFromTimestampUTC($data['time']),
                ...array_intersect_key($data, array_flip([
                    'action', 'cheat', 'detection', 'ban_minutes', 'connection',
                    'game', 'map', 'match_id', 'demo_tick', 'lilac', 'evidence',
                ])),
            ],
        );

        defer(PanelSettings::cleanOncePerDay(...));

        return response()->json(['id' => $event->event_id], $event->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * @param  array{steamid?: string|null, name?: string|null}  $player
     */
    private function player(array $player): ?Player
    {
        if (! isset($player['steamid'])) {
            return null;
        }

        return Player::updateOrCreate(
            ['steam_id' => $player['steamid']],
            isset($player['name']) ? ['name' => $player['name']] : [],
        );
    }
}

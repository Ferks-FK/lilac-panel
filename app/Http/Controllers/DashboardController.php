<?php

namespace App\Http\Controllers;

use App\Models\CheatEvent;
use App\Models\Player;
use App\Models\Server;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $servers = Server::orderBy('name')
            ->withCount(['events' => fn (Builder $events) => $events->where('occurred_at', '>=', now()->subDay())])
            ->get();

        return Inertia::render('Dashboard', [
            'summary' => $this->summary(),
            'latest' => $this->latest(),
            'review' => $this->review(),
            'servers' => $servers->map(fn (Server $server) => [
                'id' => $server->id,
                'name' => $server->name,
                'has_token' => $server->token_hash !== null,
                'last_seen_at' => $server->last_seen_at?->toIso8601String(),
                'today' => $server->events_count,
            ]),
        ]);
    }

    /**
     * @return array<string, array{total: int, today: int}>
     */
    private function summary(): array
    {
        $day = now()->subDay();
        $actions = CheatEvent::toBase()->groupBy('action')
            ->selectRaw('action, count(*) as total, sum(occurred_at >= ?) as today', [$day])
            ->get()->keyBy('action');
        $count = fn (string $action) => [
            'total' => (int) ($actions[$action]->total ?? 0),
            'today' => (int) ($actions[$action]->today ?? 0),
        ];

        return [
            'detections' => $count('detected'),
            'bans' => $count('banned'),
            'players' => ['total' => Player::count(), 'today' => Player::where('created_at', '>=', $day)->count()],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function latest(): array
    {
        return CheatEvent::with('server:id,name', 'player:id,steam_id')
            ->latest('occurred_at')->latest('id')->limit(10)->get()
            ->map(fn (CheatEvent $event) => [
                'id' => $event->id,
                'player' => $event->player_name ?? $event->player?->steam_id,
                'action' => $event->action,
                'cheat' => $event->cheat,
                'server' => $event->server->name,
                'map' => $event->map,
                'occurred_at' => $event->occurred_at->toIso8601String(),
            ])->all();
    }

    /**
     * Players with something suspicious this week and no ban after it.
     *
     * @return array<int, array<string, mixed>>
     */
    private function review(): array
    {
        $rows = CheatEvent::toBase()
            ->join('players', 'players.id', '=', 'cheat_events.player_id')
            ->whereIn('action', ['detected', 'signs'])
            ->where('occurred_at', '>=', now()->subWeek())
            ->whereNotExists(fn ($bans) => $bans->from('cheat_events as bans')
                ->whereColumn('bans.player_id', 'cheat_events.player_id')
                ->whereColumn('bans.occurred_at', '>=', 'cheat_events.occurred_at')
                ->where('bans.action', 'banned'))
            ->groupBy('players.id', 'players.name', 'players.steam_id')
            ->selectRaw('players.id, players.name, players.steam_id, count(*) as times, max(occurred_at) as last_at, group_concat(distinct cheat) as cheats')
            ->orderByDesc('times')->orderByDesc('last_at')->limit(5)->get();

        return $rows->map(fn (object $row) => [
            'id' => $row->id,
            'player' => $row->name ?? $row->steam_id,
            'cheats' => explode(',', $row->cheats),
            'times' => $row->times,
            'last_at' => Carbon::parse($row->last_at, 'UTC')->toIso8601String(),
        ])->all();
    }
}

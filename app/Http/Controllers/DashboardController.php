<?php

namespace App\Http\Controllers;

use App\Models\CheatEvent;
use App\Models\PanelSettings;
use App\Models\Player;
use App\Models\Server;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(#[CurrentUser] User $user): Response
    {
        defer(PanelSettings::cleanOncePerDay(...));

        $today = CheatEvent::visibleTo($user)->where('occurred_at', '>=', now()->subDay())->toBase()
            ->groupBy('server_id')->selectRaw('server_id, count(*) as times')->pluck('times', 'server_id');

        return Inertia::render('Dashboard', [
            'summary' => $this->summary($user),
            'latest' => $this->latest($user),
            'review' => $this->review($user),
            'review_rule' => ['days' => $user->review_days, 'min' => $user->review_min],
            'hidden' => $user->hidden_cheats ?? [],
            'servers' => Server::orderBy('name')->get()->map(fn (Server $server) => [
                'id' => $server->id,
                'name' => $server->name,
                'has_token' => $server->token_hash !== null,
                'last_seen_at' => $server->last_seen_at?->toIso8601String(),
                'today' => (int) ($today[$server->id] ?? 0),
            ]),
        ]);
    }

    /**
     * @return array<string, array{total: int, today: int}>
     */
    private function summary(User $user): array
    {
        $day = now()->subDay();
        $actions = CheatEvent::visibleTo($user)->toBase()->groupBy('action')
            ->selectRaw('action, count(*) as total, sum(occurred_at >= ?) as today', [$day])
            ->get()->keyBy('action');
        $players = Player::whereHas('events', fn (Builder $events) => $events->visibleTo($user));
        $count = fn (string $action) => [
            'total' => (int) ($actions[$action]->total ?? 0),
            'today' => (int) ($actions[$action]->today ?? 0),
        ];

        return [
            'detections' => $count('detected'),
            'bans' => $count('banned'),
            'players' => ['total' => $players->count(), 'today' => $players->where('players.created_at', '>=', $day)->count()],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function latest(User $user): array
    {
        return CheatEvent::visibleTo($user)->with('server:id,name', 'player:id,steam_id')
            ->latest('occurred_at')->latest('id')->limit(10)->get()
            ->map(fn (CheatEvent $event) => $event->details())->all();
    }

    /**
     * Players with something suspicious lately, and no ban or conclusion after it.
     *
     * @return array<int, array<string, mixed>>
     */
    private function review(User $user): array
    {
        $rows = CheatEvent::visibleTo($user)->toBase()
            ->join('players', 'players.id', '=', 'cheat_events.player_id')
            ->whereIn('action', ['detected', 'signs'])
            ->where('occurred_at', '>=', now()->subDays($user->review_days))
            ->whereNotExists(fn ($bans) => $bans->from('cheat_events as bans')
                ->whereColumn('bans.player_id', 'cheat_events.player_id')
                ->whereColumn('bans.occurred_at', '>=', 'cheat_events.occurred_at')
                ->where('bans.action', 'banned'))
            // Not by time: one can arrive while the demo is watched, and a server that was offline sends old ones.
            ->where(fn ($events) => $events->whereNull('players.verdict_event_id')
                ->orWhereColumn('cheat_events.id', '>', 'players.verdict_event_id'))
            ->groupBy('players.id', 'players.name', 'players.steam_id')
            ->selectRaw('players.id, players.name, players.steam_id, count(*) as times, max(occurred_at) as last_at, group_concat(distinct cheat) as cheats')
            ->having('times', '>=', $user->review_min)
            ->orderByDesc('times')->orderByDesc('last_at')->limit(5)->get();

        return $rows->map(fn (object $row) => [
            'id' => $row->id,
            'player' => $row->name,
            'steam_id' => $row->steam_id,
            'cheats' => explode(',', $row->cheats),
            'times' => $row->times,
            'last_at' => Carbon::parse($row->last_at, 'UTC')->toIso8601String(),
        ])->all();
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\Verdict;
use App\Models\CheatEvent;
use App\Models\Player;
use App\Models\Server;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DetectionController extends Controller
{
    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        return $this->page($request, $user);
    }

    public function server(Request $request, #[CurrentUser] User $user, Server $server): Response
    {
        return $this->page($request, $user, $server);
    }

    /** What one player did in all servers. */
    public function player(Request $request, #[CurrentUser] User $user, Player $player): Response
    {
        return $this->page($request, $user, player: $player);
    }

    /** What an administrator concluded about this player. Without a verdict it is taken back. */
    public function conclude(Request $request, #[CurrentUser] User $user, Player $player): RedirectResponse
    {
        $data = $request->validate([
            'verdict' => ['nullable', 'required_with:note', Rule::enum(Verdict::class)],
            'note' => ['nullable', 'string', 'max:500', 'encoding:UTF-8'],
            'last_event_id' => ['required', 'integer', 'min:0'],
        ], ['verdict.required_with' => __('Choose a conclusion for this note.')]);
        $verdict = $data['verdict'] ?? null;

        $player->update([
            'verdict' => $verdict,
            'verdict_note' => $data['note'] ?? null,
            'verdict_by' => $verdict ? $user->name : null,
            'verdict_at' => $verdict ? now() : null,
            'verdict_event_id' => $verdict ? $data['last_event_id'] : null,
        ]);

        return back();
    }

    private function page(Request $request, User $user, ?Server $server = null, ?Player $player = null): Response
    {
        $filters = [
            'search' => $player ? '' : $this->text($request, 'search'),
            'server' => $server ? '' : $this->text($request, 'server'),
            'cheat' => $this->text($request, 'cheat'),
            'action' => $this->text($request, 'action'),
        ];

        // Before the list: one that arrives between them is not in it, so nobody saw it.
        $last = (int) $player?->events()->max('id');

        $events = CheatEvent::with('server:id,name', 'player:id,steam_id')
            ->when($player, fn (Builder $events, Player $player) => $events->whereBelongsTo($player))
            ->when($server->id ?? $filters['server'], fn (Builder $events, int|string $id) => $events->where('server_id', $id))
            // Who asks for one cheat wants to see it, also when it is off in the settings.
            ->when($filters['cheat'], fn (Builder $events, string $cheat) => $events->where('cheat', $cheat), fn (Builder $events) => $events->visibleTo($user))
            ->when($filters['action'], fn (Builder $events, string $action) => $events->where('action', $action))
            ->when($filters['search'], $this->search(...))
            ->latest('occurred_at')->latest('id')
            // Without the limit a huge number in the address is an error.
            ->paginate(25, page: min(Paginator::resolveCurrentPage(), 1_000_000))->appends(array_filter($filters));

        return Inertia::render('Detections', [
            'server' => $server ? [
                'id' => $server->id,
                'name' => $server->name,
                'last_seen_at' => $server->last_seen_at?->toIso8601String(),
            ] : null,
            'player' => $player ? [
                ...$player->only(['name', 'steam_id']),
                'last_event_id' => $last,
                'conclusion' => $player->conclusion(),
                'ips' => $player->ips(),
            ] : null,
            'filters' => $filters,
            'hidden' => $filters['cheat'] ? [] : $user->hidden_cheats ?? [],
            'options' => [
                'servers' => $server ? [] : Server::orderBy('name')->get(['id', 'name']),
                // What was sent so far, a newer plugin can have more.
                'cheats' => CheatEvent::distinct()->orderBy('cheat')->pluck('cheat'),
                'actions' => CheatEvent::distinct()->orderBy('action')->pluck('action'),
            ],
            'events' => [
                'rows' => collect($events->items())->map(fn (CheatEvent $event) => $event->details()),
                'total' => $events->total(),
                'page' => $events->currentPage(),
                'pages' => $events->lastPage(),
                'previous' => $events->previousPageUrl(),
                'next' => $events->nextPageUrl(),
            ],
        ]);
    }

    /** The address can have anything, also lists and broken text. */
    private function text(Request $request, string $name): string
    {
        $value = $request->query($name);

        return is_string($value) ? mb_substr(mb_scrub($value), 0, 128) : '';
    }

    /**
     * By name, SteamID64 or the STEAM_1:0:123 of the server logs.
     *
     * @param  Builder<CheatEvent>  $events
     */
    private function search(Builder $events, string $search): void
    {
        if (preg_match('/\ASTEAM_[01]:([01]):(\d{1,10})\z/i', $search, $id)) {
            $search = (string) (76561197960265728 + 2 * (int) $id[2] + (int) $id[1]);
        }

        if (preg_match('/\A76561\d{12}\z/', $search)) {
            $events->whereRelation('player', 'steam_id', $search);
        } else {
            // % and _ mean "anything" to LIKE, here they are only part of a name.
            $events->whereRaw('player_name like ? escape \'!\'', ['%'.preg_replace('/[!%_]/', '!$0', $search).'%']);
        }
    }
}

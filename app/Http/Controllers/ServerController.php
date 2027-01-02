<?php

namespace App\Http\Controllers;

use App\Models\CheatEvent;
use App\Models\Server;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServerController extends Controller
{
    public function index(): Response
    {
        // The ping does not send the version.
        $lilac = CheatEvent::select('lilac')->whereColumn('server_id', 'servers.id')
            ->whereNotNull('lilac')->latest('occurred_at')->latest('id')->limit(1);

        return Inertia::render('Servers', [
            'servers' => Server::withCount('events')->addSelect(['lilac' => $lilac])->orderBy('name')->get()->map(fn (Server $server) => [
                'id' => $server->id,
                'name' => $server->name,
                'has_token' => $server->token_hash !== null,
                'last_seen_at' => $server->last_seen_at?->toIso8601String(),
                'events_count' => $server->events_count,
                'lilac' => $server->getAttribute('lilac'),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $server = Server::create($request->validate(['name' => ['required', 'string', 'max:100']]));

        return $this->showToken($server);
    }

    public function renewToken(Server $server): RedirectResponse
    {
        return $this->showToken($server);
    }

    public function revokeToken(Server $server): RedirectResponse
    {
        $server->forceFill(['token_hash' => null])->save();

        return to_route('servers.index');
    }

    public function destroy(Server $server): RedirectResponse
    {
        // The events are evidence, a server that sent any stays.
        abort_if($server->events()->exists(), 409);
        $server->delete();

        return to_route('servers.index');
    }

    private function showToken(Server $server): RedirectResponse
    {
        Inertia::flash('token', ['server' => $server->name, 'value' => $server->newToken()]);

        return to_route('servers.index');
    }
}

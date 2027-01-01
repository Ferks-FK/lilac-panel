<?php

namespace App\Http\Middleware;

use App\Models\Server;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Finds the game server by its token. The controllers get it as a Server argument. */
class AuthenticateServer
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $server = $token ? Server::findByToken($token) : null;

        abort_if($server === null, 401);

        $server->forceFill(['last_seen_at' => now()])->save();
        app()->instance(Server::class, $server);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Services\Installer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A new panel only has its installer, and an installed one never has it. */
class EnsureInstalled
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $installer = $request->is('install', 'install/*');

        if (Installer::done()) {
            abort_if($installer, 404);

            return $next($request);
        }

        Installer::prepare();
        // There is no database yet, and a stranger must not see the details of an error.
        config([
            'app.debug' => false,
            'app.url' => $request->root(),
            'cache.default' => 'file',
            'session.driver' => 'file',
        ]);

        if ($installer || $request->is('locale/*', 'up')) {
            return $next($request);
        }

        // The plugin keeps its events and tries again later.
        return $request->is('api/*')
            ? response()->json(['message' => 'The panel is not installed yet.'], 503)
            : redirect('/install');
    }
}

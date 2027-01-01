<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** Language chosen in the panel, or the one of the browser. */
class SetLocale
{
    public const LOCALES = ['en', 'pt_BR'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $chosen = $request->cookie('locale');

        App::setLocale(in_array($chosen, self::LOCALES, true)
            ? $chosen
            : $request->getPreferredLanguage(self::LOCALES) ?? self::LOCALES[0]);

        return $next($request);
    }
}

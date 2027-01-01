<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SteamLogin;
use App\Services\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\IpUtils;

class LoginController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Login');
    }

    public function password(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = Str::lower($credentials['email']);

        // One home has millions of IPv6 addresses, all with the same start.
        // shortcut: behind a proxy everyone shares one count, set the trusted proxies in bootstrap/app.php then.
        $address = IpUtils::anonymize((string) $request->ip(), 0);
        // By id, because MySQL finds the same email written in many ways.
        $user = User::firstWhere('email', $credentials['email']);
        $account = $user->id ?? sha1($credentials['email']);
        $limits = [
            "login:minute:{$address}" => [5, 60],
            "login:hour:{$address}" => [20, 3600],
            "login:account:{$account}" => [50, 3600],
        ];

        $this->limit($limits, 'email');

        // The password first: an email without an account has to take the same time.
        if (! Auth::validate($credentials) || ! $user) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        array_map(RateLimiter::clear(...), array_keys($limits));

        return $this->enter($request, $user);
    }

    public function showCode(Request $request): Response|RedirectResponse
    {
        return $this->waiting($request) ? Inertia::render('LoginCode') : to_route('login');
    }

    /** The second step. Only who passed the first one gets here. */
    public function code(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);

        if (! $user = $this->waiting($request)) {
            return to_route('login');
        }

        // With 30 tries a day it takes years to guess one of a million codes.
        $limits = ["code:minute:{$user->id}" => [5, 60], "code:day:{$user->id}" => [30, 86400]];
        $this->limit($limits, 'code');

        if (! TwoFactor::check($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => __('Wrong code. Use the one that the app shows now.')]);
        }

        array_map(RateLimiter::clear(...), array_keys($limits));
        $request->session()->forget('login_code');

        return $this->open($request, $user);
    }

    public function redirect(Request $request, SteamLogin $steam): RedirectResponse
    {
        // Ties the answer of Steam to this browser.
        $state = Str::random(40);
        $request->session()->put('steam_state', $state);

        return redirect()->away($steam->url(route('login.callback', ['state' => $state])));
    }

    public function callback(Request $request, SteamLogin $steam): RedirectResponse
    {
        $state = $request->session()->pull('steam_state');
        $steamId = is_string($state)
            ? $steam->verify($request->query(), route('login.callback', ['state' => $state]))
            : null;

        if ($steamId === null) {
            return to_route('login')->withErrors(['steam' => __('Steam did not confirm the login. Try again.')]);
        }

        $user = User::firstWhere('steam_id', $steamId);

        if (! $user) {
            return to_route('login')->withErrors([
                'steam' => __('This Steam account has no access to the panel (:id).', ['id' => $steamId]),
            ]);
        }

        return $this->enter($request, $user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    /** Who logs in right passes here, with a password or with Steam. */
    private function enter(Request $request, User $user): RedirectResponse
    {
        if (! $user->hasTwoFactor()) {
            return $this->open($request, $user);
        }

        $request->session()->regenerate();
        $request->session()->put('login_code', ['user' => $user->id, 'until' => now()->addMinutes(10)->getTimestamp()]);

        return to_route('login.code');
    }

    private function open(Request $request, User $user): RedirectResponse
    {
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** The account that still has to give the code. */
    private function waiting(Request $request): ?User
    {
        $waiting = $request->session()->get('login_code');

        return $waiting && $waiting['until'] > now()->getTimestamp() ? User::firstWhere('id', $waiting['user']) : null;
    }

    /**
     * @param  array<string, array{int, int}>  $limits  Tries and seconds of each counter
     */
    private function limit(array $limits, string $field): void
    {
        foreach ($limits as $tries => [$max, $seconds]) {
            if (RateLimiter::hit($tries, $seconds) > $max) {
                throw ValidationException::withMessages([
                    $field => __('Too many tries. Try again in :minutes min.', [
                        'minutes' => ceil(RateLimiter::availableIn($tries) / 60),
                    ]),
                ]);
            }
        }
    }
}

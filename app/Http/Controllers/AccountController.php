<?php

namespace App\Http\Controllers;

use App\Http\Requests\OwnAccountRequest;
use App\Models\User;
use App\Services\TwoFactor;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The account of who is logged in. There is no id in the address, so nobody reaches another one. */
class AccountController extends Controller
{
    public function edit(Request $request, #[CurrentUser] User $user): Response
    {
        $secret = $user->hasTwoFactor() ? null : $request->session()->get('two_factor_secret');

        return Inertia::render('Account', [
            'account' => $user->only(['name', 'email', 'steam_id']),
            'has_password' => $user->password !== null,
            'two_factor' => $user->hasTwoFactor(),
            'codes_left' => count($user->two_factor_codes ?? []),
            'setup' => $secret ? ['secret' => $secret, 'picture' => TwoFactor::picture($user, $secret)] : null,
        ]);
    }

    public function update(OwnAccountRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->update($request->changes());

        if ($request->filled('password')) {
            // Every other browser has to log in again, this one stays.
            Auth::login($user, remember: true);
        }

        return to_route('account.edit');
    }

    /** Nothing is saved in the account before the app shows a right code. */
    public function startTwoFactor(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        abort_if($user->hasTwoFactor(), 409);
        $request->session()->put('two_factor_secret', TwoFactor::secret());

        return to_route('account.edit');
    }

    public function confirmTwoFactor(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $secret = $request->session()->get('two_factor_secret');
        abort_if($user->hasTwoFactor() || ! is_string($secret), 409);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'current_password' => $user->password !== null ? ['required', 'string', 'current_password'] : [],
        ]);
        $step = TwoFactor::step($secret, (string) preg_replace('/\s/', '', $data['code']));

        if ($step === null) {
            throw $this->wrongCode();
        }

        $request->session()->forget('two_factor_secret');
        Inertia::flash('codes', TwoFactor::turnOn($user, $secret, $step));

        return to_route('account.edit');
    }

    public function cancelTwoFactor(Request $request): RedirectResponse
    {
        $request->session()->forget('two_factor_secret');

        return to_route('account.edit');
    }

    public function stopTwoFactor(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);

        if (! TwoFactor::check($user, $data['code'])) {
            throw $this->wrongCode();
        }

        $user->forceFill(['two_factor_secret' => null, 'two_factor_codes' => null])->save();

        return to_route('account.edit');
    }

    private function wrongCode(): ValidationException
    {
        return ValidationException::withMessages(['code' => __('Wrong code. Use the one that the app shows now.')]);
    }
}

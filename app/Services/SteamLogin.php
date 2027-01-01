<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/** Login with Steam (OpenID 2.0). It needs no API key. */
class SteamLogin
{
    private const ENDPOINT = 'https://steamcommunity.com/openid/login';

    private const IDENTIFIER_SELECT = 'http://specs.openid.net/auth/2.0/identifier_select';

    /** Page of Steam where the user logs in. Steam sends them back to $returnTo. */
    public function url(string $returnTo): string
    {
        return self::ENDPOINT.'?'.http_build_query([
            'openid.ns' => 'http://specs.openid.net/auth/2.0',
            'openid.mode' => 'checkid_setup',
            'openid.return_to' => $returnTo,
            'openid.realm' => url('/'),
            'openid.identity' => self::IDENTIFIER_SELECT,
            'openid.claimed_id' => self::IDENTIFIER_SELECT,
        ]);
    }

    /**
     * SteamID64 of who logged in, or null when the answer is not valid.
     *
     * @param  array<array-key, mixed>  $query  PHP turns "openid.mode" into "openid_mode".
     */
    public function verify(array $query, string $returnTo): ?string
    {
        $answer = [];

        foreach ($query as $key => $value) {
            if (str_starts_with((string) $key, 'openid_') && is_string($value)) {
                $answer['openid.'.substr((string) $key, strlen('openid_'))] = $value;
            }
        }

        if (($answer['openid.mode'] ?? '') !== 'id_res'
            || ($answer['openid.return_to'] ?? '') !== $returnTo
            // Steam only vouches for the fields in this list.
            || array_diff(['claimed_id', 'return_to'], explode(',', $answer['openid.signed'] ?? ''))
            || ! preg_match('~^https?://steamcommunity\.com/openid/id/(76561\d{12})\z~', $answer['openid.claimed_id'] ?? '', $match)) {
            return null;
        }

        // Anyone can write this address by hand, only Steam knows if it signed it.
        $answer['openid.mode'] = 'check_authentication';
        $body = rescue(fn () => Http::asForm()->timeout(10)->post(self::ENDPOINT, $answer)->body(), '', report: false);

        return preg_match('/^is_valid:true$/m', $body) ? $match[1] : null;
    }

    /** Name on the public profile, or null when Steam does not answer. */
    public function name(string $steamId): ?string
    {
        return rescue(function () use ($steamId): ?string {
            $xml = simplexml_load_string(
                Http::timeout(5)->get("https://steamcommunity.com/profiles/{$steamId}", ['xml' => 1])->throw()->body(),
                options: LIBXML_NOCDATA | LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
            );

            return $xml ? (trim((string) $xml->steamID) ?: null) : null;
        }, report: false);
    }
}

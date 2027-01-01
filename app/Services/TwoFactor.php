<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The codes of 6 numbers that apps like Google Authenticator show (RFC 6238). */
class TwoFactor
{
    private const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const SECONDS = 30;

    public static function secret(): string
    {
        return implode('', array_map(fn () => self::LETTERS[random_int(0, 31)], range(1, 32)));
    }

    /** Which 30 seconds the code belongs to. The clock of the phone can be one step early or late. */
    public static function step(string $secret, string $code): ?int
    {
        $now = intdiv(now()->getTimestamp(), self::SECONDS);

        foreach ([$now, $now - 1, $now + 1] as $step) {
            if (hash_equals(self::code($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    public static function code(string $secret, int $step): string
    {
        $bits = implode('', array_map(fn (string $letter) => sprintf('%05b', strpos(self::LETTERS, $letter)), str_split($secret)));
        $key = pack('C*', ...array_map(bindec(...), str_split($bits, 8)));
        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $number = (int) hexdec(bin2hex(substr($hash, ord($hash[19]) & 15, 4))) & 0x7FFFFFFF;

        return str_pad((string) ($number % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /** For the codes of the app and the reserve ones. Each code works once. */
    public static function check(User $user, string $code): bool
    {
        $code = Str::lower((string) preg_replace('/[\s-]/', '', $code));

        return DB::transaction(function () use ($user, $code) {
            // Two tries at the same time wait for each other here.
            $user = User::lockForUpdate()->find($user->id);

            if ($user?->two_factor_secret === null) {
                return false;
            }

            $step = self::step($user->two_factor_secret, $code);

            if ($step !== null && $step > $user->two_factor_step) {
                return $user->forceFill(['two_factor_step' => $step])->save();
            }

            $codes = $user->two_factor_codes ?? [];
            $left = array_values(array_diff($codes, [hash('sha256', $code)]));

            return count($left) < count($codes) && $user->forceFill(['two_factor_codes' => $left])->save();
        });
    }

    /**
     * Turns it on and gives the reserve codes. Only the hashes are saved, so this is the only chance to see them.
     *
     * @return list<string>
     */
    public static function turnOn(User $user, string $secret, int $step): array
    {
        $codes = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_step' => $step,
            'two_factor_codes' => array_map(fn (string $code) => hash('sha256', str_replace('-', '', $code)), $codes),
        ])->save();

        return $codes;
    }

    /**
     * The QR code as the path of an SVG, for the app to read the secret.
     *
     * @return array{size: int, path: string}
     */
    public static function picture(User $user, string $secret): array
    {
        $name = rawurlencode((string) config('app.name'));
        $account = rawurlencode($user->email ?? $user->name);
        $matrix = Encoder::encode("otpauth://totp/{$name}:{$account}?secret={$secret}&issuer={$name}", ErrorCorrectionLevel::M())->getMatrix();
        $path = '';

        foreach ($matrix->getArray() as $y => $row) {
            foreach ($row as $x => $dark) {
                $path .= $dark ? "M{$x} {$y}h1v1h-1z" : '';
            }
        }

        return ['size' => $matrix->getWidth(), 'path' => $path];
    }
}

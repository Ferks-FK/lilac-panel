<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * The choices of the owner for the whole panel. Only one row, made by the first save.
 *
 * @property string|null $demo_url With {match} in the place of the MatchID
 * @property array{banned: string, kicked: string, detected: string, hide: list<string>}|null $discord_style The servers ask for it, they send the messages
 * @property int|null $keep_ip_days Null keeps them forever
 * @property int|null $keep_event_days Null keeps them forever
 */
#[Unguarded]
class PanelSettings extends Model
{
    /** How the plugin writes the messages by itself. */
    public const DISCORD_STYLE = ['banned' => '#ed4245', 'kicked' => '#e67e22', 'detected' => '#fee75c', 'hide' => []];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['discord_style' => 'array'];
    }

    public static function current(): self
    {
        return self::firstOrNew(['id' => 1]);
    }

    public function demo(?string $match): ?string
    {
        return $match && $this->demo_url ? str_replace('{match}', rawurlencode($match), $this->demo_url) : null;
    }

    /** Pages and game servers call this, so nobody has to set up a cron job. */
    public static function cleanOncePerDay(): void
    {
        if (Cache::add('cleaned', true, now()->addDay())) {
            self::current()->clean();
        }
    }

    /** Deletes what is older than the owner wants to keep. A ban stays, it is the reason why the player is out. */
    public function clean(): void
    {
        if ($this->keep_ip_days) {
            CheatEvent::where('occurred_at', '<', now()->subDays($this->keep_ip_days))->whereNotNull('ip')->update(['ip' => null]);
        }

        if ($this->keep_event_days) {
            CheatEvent::where('occurred_at', '<', now()->subDays($this->keep_event_days))->where('action', '!=', 'banned')->delete();
            // Not the ones of today, an event of them can be on its way. A conclusion stays, somebody wrote it.
            Player::doesntHave('events')->whereNull('verdict')->where('updated_at', '<', now()->subDay())->delete();
        }
    }
}

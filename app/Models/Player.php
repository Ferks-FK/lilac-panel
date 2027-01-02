<?php

namespace App\Models;

use App\Enums\Verdict;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $steam_id
 * @property string|null $name
 * @property Verdict|null $verdict What an administrator concluded. It changes nothing in the game.
 * @property string|null $verdict_note
 * @property string|null $verdict_by
 * @property Carbon|null $verdict_at
 * @property int|null $verdict_event_id The newest event that was seen, what comes after it is to review
 */
#[Fillable(['steam_id', 'name', 'verdict', 'verdict_note', 'verdict_by', 'verdict_at', 'verdict_event_id'])]
class Player extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['verdict' => Verdict::class, 'verdict_at' => 'datetime'];
    }

    /**
     * @return HasMany<CheatEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(CheatEvent::class);
    }

    /**
     * shortcut: only the last conclusion, keep the old ones when somebody needs to see who changed it.
     *
     * @return array<string, string|null>|null
     */
    public function conclusion(): ?array
    {
        return $this->verdict ? [
            'verdict' => $this->verdict->value,
            'note' => $this->verdict_note,
            'by' => $this->verdict_by,
            'at' => $this->verdict_at?->toIso8601String(),
        ] : null;
    }

    /**
     * The IPs of this player, and the other accounts with the same one. Only who Lilac reported is known here.
     *
     * shortcut: the last 20 IPs and 50 accounts, make pages when somebody has more.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ips(): array
    {
        $ips = $this->events()->whereNotNull('ip')->toBase()
            ->groupBy('ip')->selectRaw('ip, max(occurred_at) as last_at')->orderByDesc('last_at')->limit(20)->get();
        $same = fn (Builder|HasMany $events) => $events->whereIn('ip', $ips->pluck('ip'));

        $others = self::whereKeyNot($this->id)->whereHas('events', $same)
            ->with(['events' => fn (HasMany $events) => $same($events)->select('player_id', 'ip')->distinct()])
            ->withExists(['events as banned' => fn (Builder $events) => $events->where('action', 'banned')])
            ->orderByDesc('banned')->orderBy('name')->limit(50)->get();

        return $ips->map(fn (object $row) => [
            'ip' => $row->ip,
            'last_at' => Carbon::parse($row->last_at, 'UTC')->toIso8601String(),
            'others' => $others->filter(fn (self $other) => $other->events->contains('ip', $row->ip))
                ->map(fn (self $other) => $other->only(['name', 'steam_id', 'banned']))->values()->all(),
        ])->all();
    }
}

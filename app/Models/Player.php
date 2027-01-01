<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $steam_id
 * @property string|null $name
 */
#[Fillable(['steam_id', 'name'])]
class Player extends Model
{
    /**
     * @return HasMany<CheatEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(CheatEvent::class);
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

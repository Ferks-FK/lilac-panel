<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $server_id
 * @property int|null $player_id
 * @property string $event_id
 * @property Carbon $occurred_at
 * @property string $action
 * @property string $cheat
 * @property int|null $detection
 * @property int|null $ban_minutes
 * @property string|null $player_name
 * @property string|null $ip
 * @property string|null $game
 * @property string|null $map
 * @property string|null $match_id
 * @property int|null $demo_tick
 * @property string|null $lilac
 * @property array<string, mixed>|null $connection
 * @property array<string, mixed>|null $evidence
 */
#[Unguarded]
class CheatEvent extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'connection' => 'array',
            'evidence' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /**
     * Without the cheats that this account turned off in the settings.
     *
     * @param  Builder<CheatEvent>  $events
     */
    #[Scope]
    protected function visibleTo(Builder $events, User $user): void
    {
        $events->whereNotIn('cheat_events.cheat', $user->hidden_cheats ?? []);
    }

    /**
     * What the pages show. Without the IP.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [
            ...$this->only([
                'id', 'action', 'cheat', 'detection', 'ban_minutes', 'game', 'map',
                'match_id', 'demo_tick', 'lilac', 'connection', 'evidence',
            ]),
            'player' => $this->player_name,
            'steam_id' => $this->player?->steam_id,
            'server' => $this->server->only(['id', 'name']),
            'occurred_at' => $this->occurred_at->toIso8601String(),
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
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
 * @property string|null $player_name
 * @property string|null $ip
 * @property string|null $map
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
}

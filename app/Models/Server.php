<?php

namespace App\Models;

use Database\Factories\ServerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string|null $token_hash
 * @property Carbon|null $last_seen_at
 */
#[Fillable(['name'])]
class Server extends Model
{
    /** @use HasFactory<ServerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    /** Replaces the token. Only the hash is saved, so the answer is the only chance to see it. */
    public function newToken(): string
    {
        $token = 'lilac_'.Str::random(40);
        $this->forceFill(['token_hash' => hash('sha256', $token)])->save();

        return $token;
    }

    public static function findByToken(string $token): ?self
    {
        return self::firstWhere('token_hash', hash('sha256', $token));
    }

    /**
     * @return HasMany<CheatEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(CheatEvent::class);
    }
}

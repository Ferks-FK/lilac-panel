<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property int $id
 * @property string $name
 * @property ?string $email
 * @property ?string $password Null when the account only logs in with Steam
 * @property ?string $steam_id
 * @property Role $role
 * @property list<string>|null $hidden_cheats Cheats that this account does not want to see
 * @property int $review_days How far back the list "To review" looks
 * @property int $review_min Detections that a player needs to be in it
 * @property string|null $two_factor_secret Null without the login in two steps
 * @property list<string>|null $two_factor_codes Hashes of the reserve codes that were not used
 * @property int $two_factor_step The last code used, it does not work again
 */
#[Fillable(['name', 'email', 'password', 'steam_id', 'role', 'hidden_cheats', 'review_days', 'review_min'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** Same as in the database, for an account that was just made. */
    protected $attributes = ['review_days' => 7, 'review_min' => 1, 'two_factor_step' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'hidden_cheats' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_codes' => 'array',
        ];
    }

    /** True also when a new APP_KEY made the secret unreadable. */
    public function hasTwoFactor(): bool
    {
        return $this->getRawOriginal('two_factor_secret') !== null;
    }

    /** Laravel only keeps the browser logged in when this is a string. An empty one never logs in. */
    public function getAuthPassword(): string
    {
        return $this->password ?? '';
    }
}
